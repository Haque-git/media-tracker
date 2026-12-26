<?php
require_once __DIR__ . '/../src/catalog.php';

// Sort choices: URL word => [text shown, SQL used]. Only these can reach ORDER BY.
const SORT_OPTIONS = [
    'title'  => ['Title A-Z', 'm.title ASC'],
    'title_desc' => ['Title Z-A', 'm.title DESC'],
    'newest' => ['Newest release', 'm.release_date DESC, m.title'],
    'oldest' => ['Oldest release', 'm.release_date IS NULL, m.release_date ASC, m.title'],
    'rating' => ['Highest rated', 'r.avg_rating DESC, r.review_count DESC, m.title'],
    'added'  => ['Recently added', 'm.created_at DESC, m.item_id DESC'],
];

// The search form uses GET, so the choices are in the URL.
$search    = input_text($_GET, 'q');
$type      = input_text($_GET, 'type');
$genreIds  = array_values(array_unique(array_filter(array_map('intval', (array)($_GET['genre'] ?? [])))));
$yearFrom  = (int)input_text($_GET, 'from');
$yearTo    = (int)input_text($_GET, 'to');
$minRating = (int)input_text($_GET, 'rating');
$sort      = input_text($_GET, 'sort');
if (!isset(SORT_OPTIONS[$sort])) {
    $sort = 'title';
}

// Build the WHERE clause: one condition for each filter the user actually used.
$where  = ['m.is_public = 1'];
$params = [];

if ($search !== '') {
    // Match the title, a creator's name or a studio's name.
    $where[] = '(m.title LIKE :q1
        OR EXISTS (SELECT 1 FROM media_creator mc JOIN creator c ON c.creator_id = mc.creator_id
                    WHERE mc.item_id = m.item_id AND c.name LIKE :q2)
        OR EXISTS (SELECT 1 FROM media_studio ms JOIN studio s ON s.studio_id = ms.studio_id
                    WHERE ms.item_id = m.item_id AND s.name LIKE :q3))';
    $like = '%' . addcslashes($search, '%_\\') . '%';   // % and _ are searched literally
    $params['q1'] = $params['q2'] = $params['q3'] = $like;
}
if (isset(MEDIA_TYPES[$type])) {
    $where[] = 'm.media_type = :type';
    $params['type'] = $type;
}
// Every chosen genre must match, so each extra genre narrows the results.
foreach ($genreIds as $n => $genreId) {
    $where[] = "EXISTS (SELECT 1 FROM media_genre fg WHERE fg.item_id = m.item_id AND fg.genre_id = :g$n)";
    $params["g$n"] = $genreId;
}
if ($yearFrom > 0) {
    $where[] = 'YEAR(m.release_date) >= :yfrom';
    $params['yfrom'] = $yearFrom;
}
if ($yearTo > 0) {
    $where[] = 'YEAR(m.release_date) <= :yto';
    $params['yto'] = $yearTo;
}
if ($minRating > 0) {
    $where[] = 'r.avg_rating >= :rating';
    $params['rating'] = $minRating;
}

$sql = CARD_SQL . ' WHERE ' . implode(' AND ', $where)
     . ' ORDER BY ' . SORT_OPTIONS[$sort][1] . ' LIMIT 100';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();
$filtered = $where !== ['m.is_public = 1'];

$genres = db()->query('SELECT genre_id, name FROM genre ORDER BY name')->fetchAll();

// Genre choices for each media type ('' means all types).
$genreChoices = ['' => $genres];
foreach (GENRES_BY_TYPE as $key => $names) {
    $genreChoices[$key] = array_values(array_filter($genres, fn($g) => in_array($g['name'], $names, true)));
}

$stats = db()->query(
    "SELECT (SELECT COUNT(*) FROM media_item WHERE is_public = 1) AS items,
            (SELECT COUNT(*) FROM user) AS users,
            (SELECT COUNT(*) FROM tier_list WHERE is_public = 1) AS lists"
)->fetch();

page_header('Browse');
?>
<style>
.filters { justify-content: flex-start; max-width: 620px; }
#genreFilters { display: contents; }
</style>
<section class="hero">
  <span class="eyebrow">Your personal media library</span>
  <h1>Track everything you <em>watch, play, read &amp; hear</em></h1>
  <p class="lead">Keep one library for films, games, books and songs. Rate them, review them and rank your favourites in tier lists.</p>

  <form method="get" action="index.php">
    <div class="search">
      <input type="text" name="q" placeholder="Search title, creator or studio..." value="<?= h($search) ?>">
      <button type="submit">Search</button>
    </div>
    <div class="filters">
      <select name="type" id="typeFilter">
        <option value="">All types</option>
        <?php foreach (MEDIA_TYPES as $value => $label): ?>
          <option value="<?= $value ?>" <?= $type === $value ? 'selected' : '' ?>><?= $label ?></option>
        <?php endforeach; ?>
      </select>
      <span id="genreFilters"></span>
      <button type="button" class="ghost sm" id="addGenre">+ Add genre</button>
      <input type="number" name="from" placeholder="From year" value="<?= $yearFrom ?: '' ?>">
      <input type="number" name="to" placeholder="To year" value="<?= $yearTo ?: '' ?>">
      <select name="rating">
        <option value="">Any rating</option>
        <?php for ($n = 9; $n >= 1; $n--): ?>
          <option value="<?= $n ?>" <?= $minRating === $n ? 'selected' : '' ?>><?= $n ?>+ stars</option>
        <?php endfor; ?>
      </select>
      <select name="sort">
        <?php foreach (SORT_OPTIONS as $value => $option): ?>
          <option value="<?= $value ?>" <?= $sort === $value ? 'selected' : '' ?>><?= $option[0] ?></option>
        <?php endforeach; ?>
      </select>
      <a href="index.php">Reset</a>
    </div>
  </form>

  <div class="stats">
    <div class="stat"><b><?= (int)$stats['items'] ?></b><span>Media items</span></div>
    <div class="stat"><b><?= (int)$stats['users'] ?></b><span>Members</span></div>
    <div class="stat"><b><?= (int)$stats['lists'] ?></b><span>Public tier lists</span></div>
  </div>
</section>

<div class="section-title">
  <h2><?= $filtered ? 'Results' : 'All media' ?></h2>
  <span class="muted"><?= count($items) ?> shown</span>
</div>

<?php render_media_grid($items); ?>
<script>
var genreChoices = <?= json_encode($genreChoices) ?>;
var box = document.getElementById('genreFilters');
var typeFilter = document.getElementById('typeFilter');
var addButton = document.getElementById('addGenre');
function selects() { return Array.from(box.querySelectorAll('select')); }

// Draw one dropdown per chosen genre, offering only genres of the selected type.
function draw(values) {
    var choices = genreChoices[typeFilter.value];
    var allowed = choices.map(function (g) { return String(g.genre_id); });
    values = values.filter(function (v) { return v === '' || allowed.includes(v); });
    if (!values.length) values = [''];
    box.replaceChildren(...values.map(function (value, i) {
        var select = document.createElement('select');
        select.name = 'genre[]';
        select.setAttribute('aria-label', 'Genre');
        select.add(new Option(i ? 'Choose genre' : 'All genres', ''));
        choices.forEach(function (g) {
            var id = String(g.genre_id);
            if (id === value || !values.includes(id)) select.add(new Option(g.name, id));
        });
        select.value = value;
        return select;
    }));
    addButton.hidden = values.includes('') || values.length >= choices.length;
}
function current() { return selects().map(function (s) { return s.value; }); }
box.addEventListener('change', function () { draw(current().filter(Boolean)); });
typeFilter.addEventListener('change', function () { draw(current().filter(Boolean)); });
addButton.addEventListener('click', function () { draw(current().concat('')); });
draw(<?= json_encode(array_map('strval', $genreIds)) ?>);
</script>
<?php page_footer(); ?>
