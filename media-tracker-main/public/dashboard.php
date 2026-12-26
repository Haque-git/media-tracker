<?php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/layout.php';
require_once __DIR__ . '/../src/recommendations.php';

require_login();
$uid = (int)current_user_id();

$statusLabels = [
    'finished' => 'Finished',
    'in_progress' => 'In progress',
    'wishlist' => 'Wishlist',
    'abandoned' => 'Abandoned',
];
$statusCounts = array_fill_keys(array_keys($statusLabels), 0);
$countsStmt = db()->prepare(
    'SELECT status, COUNT(*) AS item_count
     FROM user_tracking
     WHERE user_id = :u
     GROUP BY status'
);
$countsStmt->execute(['u' => $uid]);
foreach ($countsStmt->fetchAll() as $row) {
    $statusCounts[$row['status']] = (int)$row['item_count'];
}

$libraryStmt = db()->prepare(
    'SELECT m.item_id, m.title, m.media_type, t.updated_at
     FROM user_tracking t
     JOIN media_item m ON m.item_id = t.item_id
     WHERE t.user_id = :u AND t.status = :s
     ORDER BY t.updated_at DESC
     LIMIT 5'
);
$library = [];
foreach ($statusLabels as $status => $label) {
    $libraryStmt->execute(['u' => $uid, 's' => $status]);
    $library[$status] = $libraryStmt->fetchAll();
}

$reviewStmt = db()->prepare(
    'SELECT r.item_id, m.title, r.rating, r.comment, r.created_at
     FROM review r
     JOIN media_item m ON m.item_id = r.item_id
     WHERE r.user_id = :u
     ORDER BY r.created_at DESC
     LIMIT 5'
);
$reviewStmt->execute(['u' => $uid]);
$recentReviews = $reviewStmt->fetchAll();

$activityStmt = db()->prepare(
    'SELECT a.followed_user_id, a.username, a.item_id, a.title,
            a.rating, a.comment, a.created_at
     FROM v_followed_activity a
     JOIN media_item m ON m.item_id = a.item_id
     WHERE a.follower_id = :follower
       AND (m.is_public = 1 OR m.created_by = :viewer)
     ORDER BY a.created_at DESC
     LIMIT 8'
);
$activityStmt->execute(['follower' => $uid, 'viewer' => $uid]);
$followedActivity = $activityStmt->fetchAll();

$recommendations = generate_recommendations($uid);

page_header('Dashboard');
?>
<h1>Your dashboard</h1>
<p class="page-sub">Your library, latest reviews, followed activity, and picks tailored to your taste.</p>

<div class="dashboard-stats">
  <?php foreach ($statusLabels as $status => $label): ?>
    <a class="card stat dashboard-stat-link" href="library.php?status=<?= h($status) ?>">
      <b><?= $statusCounts[$status] ?></b>
      <span><?= h($label) ?></span>
    </a>
  <?php endforeach; ?>
</div>

<section class="dashboard-section">
  <div class="section-title">
    <h2>Recommended for you</h2>
    <a href="index.php">Browse all media</a>
  </div>
  <p class="muted">Recommendations match genres from your library and reviews; ratings help tune the match.</p>
  <?php if ($recommendations): ?>
    <div class="dashboard-recommendations">
      <?php foreach ($recommendations as $item): ?>
        <a class="dashboard-pick type-<?= h($item['media_type']) ?>" href="item.php?id=<?= (int)$item['item_id'] ?>">
          <span class="badge"><?= h($item['media_type']) ?></span>
          <strong><?= h($item['title']) ?></strong>
          <span class="muted">
            <?= $item['avg_rating'] === null ? 'Not rated yet' : '&#9733; ' . h(number_format($item['avg_rating'], 1)) . ' / 10' ?>
          </span>
        </a>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="empty">No new public items to recommend right now.</div>
  <?php endif; ?>
</section>

<section class="dashboard-section">
  <h2>Your library</h2>
  <div class="dashboard-library">
    <?php foreach ($statusLabels as $status => $label): ?>
      <a class="card dashboard-panel dashboard-category" href="library.php?status=<?= h($status) ?>">
        <div class="dashboard-panel-heading">
          <h3><?= h($label) ?></h3>
          <span class="pill"><?= $statusCounts[$status] ?></span>
        </div>
        <?php if ($library[$status]): ?>
          <ul class="dashboard-category-preview">
            <?php foreach (array_slice($library[$status], 0, 5) as $item): ?>
              <li>
                <span><?= h($item['title']) ?></span>
                <span class="badge type-<?= h($item['media_type']) ?>"><?= h($item['media_type']) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <p class="muted">No items here yet.</p>
        <?php endif; ?>
        <span class="dashboard-category-cta">View collection <span aria-hidden="true">&rarr;</span></span>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<div class="dashboard-columns">
  <section class="dashboard-section">
    <h2>Recent reviews</h2>
    <?php if ($recentReviews): ?>
      <ul class="review-list">
        <?php foreach ($recentReviews as $review): ?>
          <li class="review">
            <div class="review-head">
              <a href="item.php?id=<?= (int)$review['item_id'] ?>"><strong><?= h($review['title']) ?></strong></a>
              <span class="pill public">&#9733; <?= (int)$review['rating'] ?>/10</span>
              <span class="muted review-date"><?= h(substr($review['created_at'], 0, 10)) ?></span>
            </div>
            <?php if ($review['comment'] !== null && $review['comment'] !== ''): ?>
              <p class="review-body"><?= nl2br(h($review['comment'])) ?></p>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <div class="empty">Your ratings and comments will show up here.</div>
    <?php endif; ?>
  </section>

  <section class="dashboard-section">
    <h2>People you follow</h2>
    <?php if ($followedActivity): ?>
      <ul class="review-list">
        <?php foreach ($followedActivity as $activity): ?>
          <li class="review">
            <div class="review-head">
              <strong><?= h($activity['username']) ?></strong>
              <span class="muted">reviewed</span>
              <a href="item.php?id=<?= (int)$activity['item_id'] ?>"><strong><?= h($activity['title']) ?></strong></a>
              <span class="pill public">&#9733; <?= (int)$activity['rating'] ?>/10</span>
            </div>
            <?php if ($activity['comment'] !== null && $activity['comment'] !== ''): ?>
              <p class="review-body"><?= nl2br(h($activity['comment'])) ?></p>
            <?php endif; ?>
            <span class="muted review-date"><?= h(substr($activity['created_at'], 0, 10)) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <div class="empty">Reviews from people you follow will appear here.</div>
    <?php endif; ?>
  </section>
</div>
<script>
(function () {
  var scrollKey = 'mediaTracker.dashboardScrollY';

  document.querySelectorAll('.dashboard-stat-link, .dashboard-category').forEach(function (link) {
    link.addEventListener('click', function (event) {
      if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      try {
        sessionStorage.setItem(scrollKey, String(window.scrollY));
      } catch (error) {
        console.warn('Could not save dashboard scroll position.', error);
      }
    });
  });

  window.addEventListener('pageshow', function (event) {
    var savedPosition;
    try {
      savedPosition = sessionStorage.getItem(scrollKey);
      if (savedPosition !== null) sessionStorage.removeItem(scrollKey);
    } catch (error) {
      console.warn('Could not restore dashboard scroll position.', error);
      return;
    }
    if (savedPosition === null) return;

    var navigationEntries = window.performance && performance.getEntriesByType
      ? performance.getEntriesByType('navigation')
      : [];
    var returnedThroughHistory = event.persisted ||
      (navigationEntries[0] && navigationEntries[0].type === 'back_forward');
    var returnedFromCategory = document.referrer.indexOf('library.php') !== -1;
    if (!returnedThroughHistory && !returnedFromCategory) return;

    var position = Number(savedPosition);
    if (Number.isFinite(position) && position >= 0 && !event.persisted) {
      window.scrollTo(0, position);
    }
  }, { once: true });
})();
</script>
<?php page_footer(); ?>
