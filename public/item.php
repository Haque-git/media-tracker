<?php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/layout.php';

const STATUSES = ['wishlist' => 'Wishlist', 'in_progress' => 'In progress',
                  'finished' => 'Finished', 'abandoned' => 'Abandoned'];

$itemId = (int)($_GET['id'] ?? 0);
$uid    = current_user_id() ?? 0;

// An item is visible if it is public or the viewer created it.
$stmt = db()->prepare(
    'SELECT item_id, title, description, media_type, release_date
     FROM media_item
     WHERE item_id = :id AND (is_public = 1 OR created_by = :uid)'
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

// Save the viewer's status for this item.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $uid) {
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
    header('Location: item.php?id=' . $itemId);
    exit;
}

$current = null;
if ($uid) {
    $cur = db()->prepare('SELECT status FROM user_tracking WHERE user_id = :u AND item_id = :i');
    $cur->execute(['u' => $uid, 'i' => $itemId]);
    $current = $cur->fetchColumn() ?: null;
}

page_header($item['title']);
?>
<div class="card item-hero type-<?= h($item['media_type']) ?>">
  <div class="banner"><?= type_icon($item['media_type']) ?></div>
  <div class="content">
    <span class="badge"><?= h($item['media_type']) ?></span>
    <h1><?= h($item['title']) ?></h1>
    <p class="muted"><?= $item['release_date'] ? 'Released ' . h($item['release_date']) : '' ?></p>
    <p><?= h($item['description']) ?></p>
    <hr>
    <?php if ($uid): ?>
      <form method="post">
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
<p class="footer-link"><a href="index.php">&larr; Back to browse</a></p>
<?php page_footer(); ?>
