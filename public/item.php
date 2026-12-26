<?php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/layout.php';
require_once __DIR__ . '/../src/catalog.php';   // Media Catalog feature

const STATUSES = ['wishlist' => 'Wishlist', 'in_progress' => 'In progress',
                  'finished' => 'Finished', 'abandoned' => 'Abandoned'];

$itemId = (int)($_GET['id'] ?? 0);
$uid    = current_user_id() ?? 0;

// An item is visible if it is public or the viewer created it.
$stmt = db()->prepare(
    'SELECT m.item_id, m.title, m.description, m.media_type, m.release_date, m.created_by, u.username AS added_by
     FROM media_item m
     LEFT JOIN user u ON u.user_id = m.created_by
     WHERE m.item_id = :id AND (m.is_public = 1 OR m.created_by = :uid)'
);
$stmt->execute(['id' => $itemId, 'uid' => $uid]);
$item = $stmt->fetch();

if (!$item) {
    http_response_code(404);
    page_header('Not found');
    echo '<h1>Item not found</h1>';
    page_footer();
    exit;
}

// Handle form posts (status, review, delete review). Only logged-in users may post.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $uid) {
    $action = $_POST['action'] ?? 'status';

    // Only the user who added the item may delete it (checked here, not just by hiding the button).
    if ($action === 'delete_item') {
        if ((int)$item['created_by'] !== $uid) {
            http_response_code(403);
            exit('You cannot delete this item.');
        }
        db()->prepare('DELETE FROM media_item WHERE item_id = :i AND created_by = :u')
            ->execute(['i' => $itemId, 'u' => $uid]);
        flash('Item deleted.');
        header('Location: index.php');
        exit;
    }

    if ($action === 'status') {
        $status = $_POST['status'] ?? '';
        if (isset(STATUSES[$status])) {
            $save = db()->prepare(
                'INSERT INTO user_tracking (user_id, item_id, status)
                 VALUES (:u, :i, :s)
                 ON DUPLICATE KEY UPDATE status = VALUES(status)'
            );
            $save->execute(['u' => $uid, 'i' => $itemId, 's' => $status]);
            flash('Status saved.');
        }
    } elseif ($action === 'review') {
        $rating  = filter_var($_POST['rating'] ?? '', FILTER_VALIDATE_INT);
        $comment = trim($_POST['comment'] ?? '');
        if ($rating === false || $rating < 1 || $rating > 10) {
            flash('Pick a rating from 1 to 10.');
        } elseif (mb_strlen($comment) > 2000) {
            flash('Your comment is too long (max 2000 characters).');
        } else {
            // One review per user per item: saving again edits the old one.
            $save = db()->prepare(
                'INSERT INTO review (user_id, item_id, rating, comment)
                 VALUES (:u, :i, :r, :c)
                 ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment), created_at = NOW()'
            );
            $save->execute(['u' => $uid, 'i' => $itemId, 'r' => $rating, 'c' => $comment === '' ? null : $comment]);
            flash('Review saved.');
        }
    } elseif ($action === 'delete_review') {
        db()->prepare('DELETE FROM review WHERE user_id = :u AND item_id = :i')
            ->execute(['u' => $uid, 'i' => $itemId]);
        flash('Review deleted.');
    }

    header('Location: item.php?id=' . $itemId);
    exit;
}

$current = null;
if ($uid) {
    $cur = db()->prepare('SELECT status FROM user_tracking WHERE user_id = :u AND item_id = :i');
    $cur->execute(['u' => $uid, 'i' => $itemId]);
    $current = $cur->fetchColumn() ?: null;
}

// ---- Ratings and reviews ----
$ratingStmt = db()->prepare('SELECT avg_rating, review_count FROM v_item_ratings WHERE item_id = :i');
$ratingStmt->execute(['i' => $itemId]);
$ratingInfo = $ratingStmt->fetch() ?: ['avg_rating' => null, 'review_count' => 0];

$revStmt = db()->prepare(
    'SELECT r.user_id, u.username, r.rating, r.comment, r.created_at
     FROM review r
     JOIN user u ON u.user_id = r.user_id
     WHERE r.item_id = :i
     ORDER BY r.created_at DESC
     LIMIT 50'
);
$revStmt->execute(['i' => $itemId]);
$reviews = $revStmt->fetchAll();

$myReview = null;
if ($uid) {
    $mine = db()->prepare('SELECT rating, comment FROM review WHERE user_id = :u AND item_id = :i');
    $mine->execute(['u' => $uid, 'i' => $itemId]);
    $myReview = $mine->fetch() ?: null;
}

page_header($item['title']);
?>
<style>
.item-hero .banner.cover-banner { position: relative; overflow: hidden; height: 380px; padding: 0; }
.cover-banner img { position: absolute; inset: 0; width: 100%; height: 100%; }
.cover-blur { object-fit: cover; filter: blur(24px) brightness(.7); transform: scale(1.15); }
.cover-full { object-fit: contain; padding: 14px; }
</style>
<div class="card item-hero type-<?= h($item['media_type']) ?>">
  <?php
    $pic = db()->prepare('SELECT file_path FROM media_photo WHERE item_id = :i AND is_cover = 1 ORDER BY photo_id LIMIT 1');
    $pic->execute(['i' => $itemId]);
    $cover = $pic->fetchColumn();
  ?>
  <?php if ($cover && photo_exists($cover)): ?>
    <!-- The whole picture is shown; a blurred copy fills the space around it. -->
    <div class="banner cover-banner">
      <img class="cover-blur" src="<?= h(photo_src($cover)) ?>" alt="">
      <img class="cover-full" src="<?= h(photo_src($cover)) ?>" alt="<?= h($item['title']) ?>">
    </div>
  <?php else: ?>
    <div class="banner"><?= type_icon($item['media_type']) ?></div>
  <?php endif; ?>
  <div class="content">
    <span class="badge"><?= h($item['media_type']) ?></span>
    <h1><?= h($item['title']) ?></h1>
    <p class="muted"><?= $item['release_date'] ? 'Released ' . h($item['release_date']) : '' ?></p>
    <p class="muted">Added by <?= h($item['added_by'] ?? 'a removed user') ?></p>
    <p><?= h($item['description']) ?></p>
    <?php show_item_catalog_details($itemId, $item['media_type']); ?>
    <p class="rating-summary">
      <?php if ((int)$ratingInfo['review_count'] > 0): ?>
        <span class="rating-big">&#9733; <?= h($ratingInfo['avg_rating']) ?></span>
        <span class="muted">/ 10 &middot; <?= (int)$ratingInfo['review_count'] ?> review<?= (int)$ratingInfo['review_count'] === 1 ? '' : 's' ?></span>
      <?php else: ?>
        <span class="muted">No ratings yet</span>
      <?php endif; ?>
    </p>
    <hr>
    <?php if ($uid): ?>
      <form method="post">
        <input type="hidden" name="action" value="status">
        <label><span>My status</span>
          <span class="row">
            <select name="status">
              <?php foreach (STATUSES as $value => $label): ?>
                <option value="<?= h($value) ?>" <?= $current === $value ? 'selected' : '' ?>><?= h($label) ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit">Save</button>
          </span>
        </label>
      </form>
      <p class="muted">Only items marked "Finished" can be added to your tier lists.</p>
    <?php else: ?>
      <p><a href="login.php">Log in</a> to track this item.</p>
    <?php endif; ?>
  </div>
</div>

<?php if ($uid && (int)$item['created_by'] === $uid): ?>
  <form method="post" onsubmit="return confirm('Delete this item for everyone? Its reviews, tracking and tier list entries will be removed too.');">
    <input type="hidden" name="action" value="delete_item">
    <button type="submit" class="danger sm">Delete this item</button>
  </form>
<?php endif; ?>

<h2>Reviews</h2>
<?php if ($uid): ?>
  <div class="card review-form">
    <form method="post">
      <input type="hidden" name="action" value="review">
      <label><span><?= $myReview ? 'Edit your review' : 'Write a review' ?></span>
        <select name="rating" required>
          <option value="">Rating (1-10)</option>
          <?php for ($n = 10; $n >= 1; $n--): ?>
            <option value="<?= $n ?>" <?= $myReview && (int)$myReview['rating'] === $n ? 'selected' : '' ?>><?= $n ?> / 10</option>
          <?php endfor; ?>
        </select>
      </label>
      <label><span>Comment (optional)</span>
        <textarea name="comment" rows="4" maxlength="2000" placeholder="What did you think?"><?= h($myReview['comment'] ?? '') ?></textarea>
      </label>
      <div class="row">
        <button type="submit"><?= $myReview ? 'Update review' : 'Post review' ?></button>
      </div>
    </form>
    <?php if ($myReview): ?>
      <form method="post" onsubmit="return confirm('Delete your review?');" style="margin-top:.6rem">
        <input type="hidden" name="action" value="delete_review">
        <button type="submit" class="danger sm">Delete my review</button>
      </form>
    <?php endif; ?>
  </div>
<?php else: ?>
  <p class="muted"><a href="login.php">Log in</a> to rate and review this item.</p>
<?php endif; ?>

<?php if ($reviews): ?>
  <ul class="review-list">
    <?php foreach ($reviews as $rev): ?>
      <li class="review">
        <div class="review-head">
          <span class="avatar"><?= h(mb_substr($rev['username'], 0, 1)) ?></span>
          <strong><?= h($rev['username']) ?><?= (int)$rev['user_id'] === $uid ? ' (you)' : '' ?></strong>
          <span class="pill public">&#9733; <?= (int)$rev['rating'] ?>/10</span>
          <span class="muted review-date"><?= h(substr($rev['created_at'], 0, 10)) ?></span>
        </div>
        <?php if ($rev['comment'] !== null && $rev['comment'] !== ''): ?>
          <p class="review-body"><?= nl2br(h($rev['comment'])) ?></p>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
<?php else: ?>
  <div class="empty">No reviews yet. Be the first!</div>
<?php endif; ?>

<p class="footer-link"><a href="index.php">&larr; Back to browse</a></p>
<?php page_footer(); ?>