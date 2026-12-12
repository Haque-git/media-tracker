<?php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/layout.php';

$search = trim($_GET['q'] ?? '');
$stmt = db()->prepare(
    "SELECT m.item_id, m.title, m.media_type, m.release_date,
            GROUP_CONCAT(g.name ORDER BY g.name SEPARATOR ', ') AS genres
     FROM media_item m
     LEFT JOIN media_genre mg ON mg.item_id = m.item_id
     LEFT JOIN genre g ON g.genre_id = mg.genre_id
     WHERE m.is_public = 1 AND m.title LIKE :q
     GROUP BY m.item_id
     ORDER BY m.title
     LIMIT 50"
);
$stmt->execute(['q' => "%$search%"]);
$items = $stmt->fetchAll();

$stats = db()->query(
    "SELECT (SELECT COUNT(*) FROM media_item WHERE is_public = 1) AS items,
            (SELECT COUNT(*) FROM user) AS users,
            (SELECT COUNT(*) FROM tier_list WHERE is_public = 1) AS lists"
)->fetch();

page_header('Browse');
?>
<section class="hero">
  <span class="eyebrow">Your personal media library</span>
  <h1>Track everything you <em>watch, play, read &amp; hear</em></h1>
  <p class="lead">Keep one library for films, games, books and songs. Rate them, review them and rank your favourites in tier lists.</p>

  <form method="get" class="search">
    <input type="text" name="q" placeholder="Search by title..." value="<?= h($search) ?>">
    <button type="submit">Search</button>
  </form>

  <div class="stats">
    <div class="stat"><b><?= (int)$stats['items'] ?></b><span>Media items</span></div>
    <div class="stat"><b><?= (int)$stats['users'] ?></b><span>Members</span></div>
    <div class="stat"><b><?= (int)$stats['lists'] ?></b><span>Public tier lists</span></div>
  </div>
</section>

<div class="section-title">
  <h2><?= $search !== '' ? 'Results for "' . h($search) . '"' : 'All media' ?></h2>
  <span class="muted"><?= count($items) ?> shown</span>
</div>

<?php if ($items): ?>
  <div class="grid">
    <?php foreach ($items as $item): ?>
      <a class="media-card type-<?= h($item['media_type']) ?>" href="item.php?id=<?= (int)$item['item_id'] ?>">
        <div class="banner"><?= type_icon($item['media_type']) ?></div>
        <div class="media-body">
          <span class="badge"><?= h($item['media_type']) ?></span>
          <span class="media-title"><?= h($item['title']) ?></span>
          <span class="media-meta">
            <?= $item['release_date'] ? h(substr($item['release_date'], 0, 4)) : '' ?>
            <?= $item['genres'] ? '&middot; ' . h($item['genres']) : '' ?>
          </span>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
<?php else: ?>
  <div class="empty">No items found<?= $search !== '' ? ' for "' . h($search) . '"' : '' ?>.</div>
<?php endif; ?>
<?php page_footer(); ?>
