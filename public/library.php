<?php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/layout.php';

require_login();
$uid = (int)current_user_id();

$statusLabels = [
    'finished' => 'Finished',
    'in_progress' => 'In progress',
    'wishlist' => 'Wishlist',
    'abandoned' => 'Abandoned',
];
$status = $_GET['status'] ?? '';

if (!is_string($status) || !isset($statusLabels[$status])) {
    http_response_code(404);
    page_header('Not found');
    echo '<h1>Library category not found</h1><p><a href="dashboard.php">&larr; Dashboard</a></p>';
    page_footer();
    exit;
}

$stmt = db()->prepare(
    'SELECT m.item_id, m.title, m.media_type, m.release_date, t.updated_at
     FROM user_tracking t
     JOIN media_item m ON m.item_id = t.item_id
     WHERE t.user_id = :u AND t.status = :s
     ORDER BY t.updated_at DESC, m.title'
);
$stmt->execute(['u' => $uid, 's' => $status]);
$items = $stmt->fetchAll();

page_header($statusLabels[$status]);
?>
<div class="library-page-heading">
  <div>
    <p class="eyebrow">Your library</p>
    <h1><?= h($statusLabels[$status]) ?></h1>
    <p class="page-sub"><?= count($items) ?> item<?= count($items) === 1 ? '' : 's' ?></p>
  </div>
  <a class="library-back-link" href="dashboard.php">&larr; Dashboard</a>
</div>

<?php if ($items): ?>
  <div class="library-items">
    <?php foreach ($items as $item): ?>
      <a class="library-item type-<?= h($item['media_type']) ?>" href="item.php?id=<?= (int)$item['item_id'] ?>">
        <span class="badge"><?= h($item['media_type']) ?></span>
        <strong><?= h($item['title']) ?></strong>
        <span class="library-item-meta">
          <?= $item['release_date'] ? h(substr($item['release_date'], 0, 4)) : 'Release date unknown' ?>
        </span>
      </a>
    <?php endforeach; ?>
  </div>
<?php else: ?>
  <div class="empty">No items in this category yet. <a href="index.php">Browse media</a> to get started.</div>
<?php endif; ?>
<?php page_footer(); ?>
