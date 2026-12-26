<?php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/layout.php';
$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT studio_id, name, founder_year, city, headquarters, country FROM studio WHERE studio_id = :id');
$stmt->execute(['id' => $id]);
$studio = $stmt->fetch();
if (!$studio) { http_response_code(404); page_header('Studio not found'); echo '<div class="empty">Studio not found.</div>'; page_footer(); exit; }
$itemsStmt = db()->prepare(
    'SELECT m.item_id, m.title, m.media_type, m.release_date
     FROM media_studio ms JOIN media_item m ON m.item_id = ms.item_id
     WHERE ms.studio_id = :id AND m.is_public = 1 ORDER BY m.title'
);
$itemsStmt->execute(['id' => $id]);
$items = $itemsStmt->fetchAll();
page_header($studio['name']);
?>
<section class="hero"><span class="eyebrow">Studio</span><h1><?= h($studio['name']) ?></h1><p class="lead"><?= h(implode(', ', array_filter([$studio['city'], $studio['country']]))) ?><?= $studio['founder_year'] ? ' · Founded ' . (int)$studio['founder_year'] : '' ?></p><?php if ($studio['headquarters']): ?><p><?= h($studio['headquarters']) ?></p><?php endif; ?></section>
<h2>Associated catalog items</h2>
<?php if ($items): ?><div class="grid"><?php foreach ($items as $item): ?><a class="media-card type-<?= h($item['media_type']) ?>" href="item.php?id=<?= (int)$item['item_id'] ?>"><div class="banner"><?= type_icon($item['media_type']) ?></div><div class="media-body"><span class="badge"><?= h($item['media_type']) ?></span><span class="media-title"><?= h($item['title']) ?></span><span class="media-meta"><?= $item['release_date'] ? h(substr($item['release_date'], 0, 4)) : '' ?></span></div></a><?php endforeach; ?></div><?php else: ?><div class="empty">No public catalog items are linked to this studio yet.</div><?php endif; ?>
<p class="footer-link"><a href="studios.php">&larr; All studios</a></p>
<?php page_footer(); ?>
