<?php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/layout.php';
$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT creator_id, name, creator_type, country FROM creator WHERE creator_id = :id');
$stmt->execute(['id' => $id]);
$creator = $stmt->fetch();
if (!$creator) { http_response_code(404); page_header('Creator not found'); echo '<div class="empty">Creator not found.</div>'; page_footer(); exit; }
$itemsStmt = db()->prepare(
    'SELECT m.item_id, m.title, m.media_type, m.release_date, mc.role
     FROM media_creator mc JOIN media_item m ON m.item_id = mc.item_id
     WHERE mc.creator_id = :id AND m.is_public = 1 ORDER BY m.title'
);
$itemsStmt->execute(['id' => $id]);
$items = $itemsStmt->fetchAll();
page_header($creator['name']);
?>
<section class="hero"><span class="eyebrow">Creator</span><h1><?= h($creator['name']) ?></h1><p class="lead"><?= h($creator['creator_type']) ?><?= $creator['country'] ? ' · ' . h($creator['country']) : '' ?></p></section>
<h2>Associated catalog items</h2>
<?php if ($items): ?><div class="grid"><?php foreach ($items as $item): ?><a class="media-card type-<?= h($item['media_type']) ?>" href="item.php?id=<?= (int)$item['item_id'] ?>"><div class="banner"><?= type_icon($item['media_type']) ?></div><div class="media-body"><span class="badge"><?= h($item['media_type']) ?></span><span class="media-title"><?= h($item['title']) ?></span><span class="media-meta"><?= h($item['role']) ?><?= $item['release_date'] ? ' · ' . h(substr($item['release_date'], 0, 4)) : '' ?></span></div></a><?php endforeach; ?></div><?php else: ?><div class="empty">No public catalog items are linked to this creator yet.</div><?php endif; ?>
<p class="footer-link"><a href="creators.php">&larr; All creators</a></p>
<?php page_footer(); ?>
