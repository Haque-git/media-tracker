<?php
require __DIR__ . '/../src/db.php';

$search = trim($_GET['q'] ?? '');
$stmt = db()->prepare(
    "SELECT item_id, title, media_type, release_date
     FROM media_item
     WHERE is_public = 1 AND title LIKE :q
     ORDER BY title
     LIMIT 50"
);
$stmt->execute(['q' => "%$search%"]);
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Media Tracker</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <h1>Media Tracker</h1>
  <form method="get">
    <input type="text" name="q" placeholder="Search..." value="<?= htmlspecialchars($search) ?>">
    <button type="submit">Search</button>
  </form>
  <ul>
    <?php foreach ($items as $item): ?>
      <li>
        <a href="item.php?id=<?= (int)$item['item_id'] ?>"><?= htmlspecialchars($item['title']) ?></a>
        (<?= htmlspecialchars($item['media_type']) ?>)
      </li>
    <?php endforeach; ?>
    <?php if (!$items): ?><li>No items found.</li><?php endif; ?>
  </ul>
  <script src="js/app.js"></script>
</body>
</html>