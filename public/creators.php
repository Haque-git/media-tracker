<?php
require_once __DIR__ . '/../src/catalog.php';

$id = (int)($_GET['id'] ?? 0);

// ---- One creator: creators.php?id=5 ----
if ($id > 0) {
    $stmt = db()->prepare('SELECT name, creator_type, country FROM creator WHERE creator_id = :id');
    $stmt->execute(['id' => $id]);
    $creator = $stmt->fetch();

    if (!$creator) {
        http_response_code(404);
        page_header('Not found');
        echo '<h1>Creator not found</h1>';
        page_footer();
        exit;
    }

    $stmt = db()->prepare(CARD_SQL . ' WHERE m.is_public = 1
        AND EXISTS (SELECT 1 FROM media_creator mc WHERE mc.item_id = m.item_id AND mc.creator_id = :id)
        ORDER BY m.release_date');
    $stmt->execute(['id' => $id]);
    $items = $stmt->fetchAll();

    page_header($creator['name']);
    echo '<h1>' . h($creator['name']) . '</h1>';
    echo '<p class="page-sub">' . h($creator['creator_type']) . ($creator['country'] ? ' &middot; ' . h($creator['country']) : '') . '</p>';
    render_media_grid($items);
    echo '<p class="footer-link"><a href="creators.php">&larr; All creators</a></p>';
    page_footer();
    exit;
}

// ---- Categories: creator types, roles on items, and studios ----
$rows = db()->query(
    "SELECT x.id, x.name, x.category, x.page,
            CASE WHEN x.page = 'studios.php'
                 THEN (SELECT COUNT(*) FROM media_studio ms JOIN media_item m ON m.item_id = ms.item_id
                        WHERE ms.studio_id = x.id AND m.is_public = 1)
                 ELSE (SELECT COUNT(DISTINCT mc.item_id) FROM media_creator mc JOIN media_item m ON m.item_id = mc.item_id
                        WHERE mc.creator_id = x.id AND m.is_public = 1)
            END AS item_count
     FROM (SELECT creator_id AS id, name, creator_type AS category, 'creators.php' AS page FROM creator
           UNION
           SELECT c.creator_id, c.name, mc.role, 'creators.php' FROM creator c
             JOIN media_creator mc ON mc.creator_id = c.creator_id
           UNION
           SELECT studio_id, name, 'Studio', 'studios.php' FROM studio) x
     ORDER BY x.name")->fetchAll();
$categories = array_unique(array_column($rows, 'category'));
sort($categories);
$chosen = input_text($_GET, 'cat');

$icons = ['Director' => '🎬', 'Writer' => '📝', 'Author' => '✍️', 'Developer' => '💻',
          'Performer' => '🎭', 'Artist' => '🎤', 'Band' => '🎸', 'Studio' => '🏢'];

page_header('Creators');
?>
<style>
.categories { display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 1rem; margin: 1.5rem 0; }
.categories button { padding: 2.2rem 1rem; font-size: 1.35rem; }
.categories small { display: block; font-size: .85rem; font-weight: 500; }
</style>
<h1>Creators</h1>
<div class="search"><input type="text" id="find" placeholder="Search names..." aria-label="Search names"></div>
<div class="categories">
  <?php foreach ($categories as $cat): ?>
    <button type="button" class="ghost" data-cat="<?= h($cat) ?>"><span aria-hidden="true"><?= $icons[$cat] ?? '👤' ?></span> <?= h($cat) ?>
      <small><?= count(array_keys(array_column($rows, 'category'), $cat)) ?> names</small></button>
  <?php endforeach; ?>
</div>
<p class="muted" id="hint"></p>
<ul class="list-links">
  <?php foreach ($rows as $r): ?>
    <li data-cat="<?= h($r['category']) ?>" data-key="<?= h($r['page'] . $r['id']) ?>" hidden>
      <span><a href="<?= $r['page'] ?>?id=<?= (int)$r['id'] ?>"><?= h($r['name']) ?></a>
        <span class="muted"> <?= h($r['category']) ?></span></span>
      <span class="pill"><?= (int)$r['item_count'] ?> items</span>
    </li>
  <?php endforeach; ?>
</ul>
<script>
var chosen = <?= json_encode($chosen) ?>;
var find = document.getElementById('find');
// Show the chosen category; searching without a category looks through everyone.
function update() {
    var text = find.value.trim().toLowerCase(), seen = new Set();
    document.querySelectorAll('.list-links li').forEach(function (li) {
        var show = (chosen ? li.dataset.cat === chosen : text !== '' && !seen.has(li.dataset.key))
            && li.querySelector('a').textContent.toLowerCase().includes(text);
        li.hidden = !show;
        if (show) seen.add(li.dataset.key);
    });
    document.querySelectorAll('.categories button').forEach(function (b) {
        b.classList.toggle('ghost', b.dataset.cat !== chosen);
    });
    document.getElementById('hint').textContent =
        !chosen && !text ? 'Choose a category or search for a name.' : (seen.size ? '' : 'No matching names.');
}
document.querySelectorAll('.categories button').forEach(function (b) {
    b.addEventListener('click', function () {
        chosen = chosen === b.dataset.cat ? '' : b.dataset.cat;
        update();
    });
});
find.addEventListener('input', update);
update();
</script>
<?php page_footer(); ?>
