<?php
require_once __DIR__ . '/../src/catalog.php';

require_login();                         // guests are sent to login.php
$uid = current_user_id();
$error = '';

// Data needed to build the form.
$genreIds = db()->query('SELECT name, genre_id FROM genre')->fetchAll(PDO::FETCH_KEY_PAIR);
// Saved names grouped by credit type, so each type only offers its own people.
$savedNames = [];
$rowsByType = db()->query(
    "SELECT name, creator_type AS credit FROM creator
     UNION SELECT c.name, mc.role FROM creator c JOIN media_creator mc ON mc.creator_id = c.creator_id
     UNION SELECT name, 'Studio' FROM studio
     ORDER BY name");
foreach ($rowsByType as $r) {
    $savedNames[$r['credit']][] = $r['name'];
}

// The credit rows: each has a type and a name.
$rows = [];
$names = (array)($_POST['cr_name'] ?? []);
foreach ($names as $i => $unused) {
    $rows[] = ['type'    => input_text((array)($_POST['cr_type'] ?? []), $i),
               'name'    => input_text($names, $i)];
}
$rows = $rows ?: [['type' => '', 'name' => '']];

// This block runs only when the form has been submitted.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = input_text($_POST, 'title');
    $type        = input_text($_POST, 'media_type');
    $releaseDate = input_text($_POST, 'release_date');
    $description = input_text($_POST, 'description');
    $posterUrl   = input_text($_POST, 'poster_url');

    try {
        // ---- 1. Check everything first ----
        if ($title === '' || mb_strlen($title) > 255 || !isset(MEDIA_TYPES[$type])) {
            throw new InvalidArgumentException('A title (max 255 characters) and a media type are required.');
        }
        if ($posterUrl !== '' && (!preg_match('#^https?://#i', $posterUrl) || mb_strlen($posterUrl) > 500)) {
                throw new InvalidArgumentException('The thumbnail link must start with http:// or https:// (max 500 characters).');
        }
        foreach ($rows as $row) {
            if (mb_strlen($row['name']) > 150) {
                throw new InvalidArgumentException('A credit name is too long.');
            }
            if ($row['name'] !== '' && !in_array($row['type'], CREATOR_TYPES[$type], true)) {
                throw new InvalidArgumentException('Pick a valid type for each credit.');
            }
        }
        $duration = optional_number(input_text($_POST, 'duration_sec'), 'Duration', 100000);
        $pages    = optional_number(input_text($_POST, 'page_count'), 'Page count', 100000);

        // ---- 2. Save everything as ONE transaction (all or nothing) ----
        db()->beginTransaction();

        // 2a. The common row, shared by all four types.
        $stmt = db()->prepare(
            'INSERT INTO media_item (title, description, media_type, release_date, created_by, is_public)
             VALUES (:t, :d, :m, :r, :u, 1)');
        $stmt->execute(['t' => $title, 'd' => $description, 'm' => $type,
                        'r' => $releaseDate ?: null, 'u' => $uid]);
        $itemId = (int)db()->lastInsertId();   // the new AUTO_INCREMENT id

        // 2b. The row in the table for this type.
        if ($type === 'FILM') {
            db()->prepare('INSERT INTO film (item_id, runtime, age_rating) VALUES (:i, :a, :b)')
                ->execute(['i' => $itemId, 'a' => null, 'b' => input_text($_POST, 'age_rating') ?: null]);
        } elseif ($type === 'GAME') {
            db()->prepare('INSERT INTO game (item_id, platforms, game_mode) VALUES (:i, :a, :b)')
                ->execute(['i' => $itemId, 'a' => input_text($_POST, 'platforms') ?: null,
                           'b' => input_text($_POST, 'game_mode') ?: null]);
        } elseif ($type === 'BOOK') {
            db()->prepare('INSERT INTO book (item_id, isbn, publisher, page_count) VALUES (:i, :a, :b, :c)')
                ->execute(['i' => $itemId, 'a' => input_text($_POST, 'isbn') ?: null,
                           'b' => input_text($_POST, 'publisher') ?: null, 'c' => $pages]);
        } else {
            db()->prepare('INSERT INTO song (item_id, album, duration_sec) VALUES (:i, :a, :b)')
                ->execute(['i' => $itemId, 'a' => input_text($_POST, 'album') ?: null, 'b' => $duration]);
        }

        // 2c. Genres (many-to-many). Accept only genres that belong to this type.
        $allowedIds = [];
        foreach (GENRES_BY_TYPE[$type] as $name) {
            if (isset($genreIds[$name])) {
                $allowedIds[] = (int)$genreIds[$name];
            }
        }
        $chosenIds = array_map('intval', (array)($_POST['genre_ids'] ?? []));
        $addGenre  = db()->prepare('INSERT INTO media_genre (item_id, genre_id) VALUES (:i, :g)');
        foreach (array_intersect($allowedIds, $chosenIds) as $genreId) {
            $addGenre->execute(['i' => $itemId, 'g' => $genreId]);
        }

        // 2d. Creators and studios. Studios have their own table.
        $addCreator = db()->prepare('INSERT IGNORE INTO media_creator (item_id, creator_id, role) VALUES (:i, :c, :r)');
        $addStudio  = db()->prepare('INSERT IGNORE INTO media_studio (item_id, studio_id) VALUES (:i, :s)');
        foreach ($rows as $row) {
            if ($row['name'] === '') {
                continue;
            }
            if ($row['type'] === 'Studio') {
                $addStudio->execute(['i' => $itemId, 's' => find_or_create_studio($row['name'], '')]);
            } else {
                $addCreator->execute(['i' => $itemId, 'r' => $row['type'],
                    'c' => find_or_create_creator($row['name'], $row['type'], '')]);
            }
        }

        // 2e. The thumbnail is a web link only.
        $addPhoto = db()->prepare(
            'INSERT INTO media_photo (item_id, file_path, is_cover, uploaded_by) VALUES (:i, :f, :c, :u)');
        if ($posterUrl !== '') {
            $addPhoto->execute(['i' => $itemId, 'f' => $posterUrl, 'c' => 1, 'u' => $uid]);
        }

        db()->commit();                  // make all the inserts permanent
        flash('Item added.');
        header('Location: item.php?id=' . $itemId);
        exit;

    } catch (Exception $e) {
        if (db()->inTransaction()) {
            db()->rollBack();            // undo every insert made above
        }
        if ($e instanceof InvalidArgumentException) {
            $error = $e->getMessage();   // our own message, safe to show
        } elseif ($e instanceof PDOException && ($e->errorInfo[1] ?? 0) === 1062) {
            $error = 'That ISBN already exists in the catalog.';
        } else {
            error_log($e->getMessage()); // details go to the server log only
            $error = 'Could not save the item. Please check your input.';
        }
    }
}

// Value the user typed before, so an error does not empty the form.
function old(string $key): string {
    return h(input_text($_POST, $key));
}

$chosenType = input_text($_POST, 'media_type') ?: 'FILM';
$chosenGenres = (array)($_POST['genre_ids'] ?? []);

page_header('Add New Media Item');
?>
<style>
.creator-row { display: grid; gap: .4rem; margin-bottom: 1rem; }
.auth-card #addCreator { width: auto; margin-bottom: 1rem; }
.auth-card .creator-row .remove { width: auto; justify-self: end; }
</style>
<div class="card auth-card catalog-form">
  <h1>Add New Media Item</h1>
  <p class="page-sub">Add a film, game, book, or song to the catalog.</p>

  <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>

  <form method="post" action="add_item.php">
    <label><span>Title</span><input type="text" name="title" maxlength="255" value="<?= old('title') ?>" required></label>

    <label><span>Media Type</span>
      <select name="media_type" id="media_type">
        <?php foreach (MEDIA_TYPES as $value => $label): ?>
          <option value="<?= $value ?>" <?= $chosenType === $value ? 'selected' : '' ?>><?= $label ?></option>
        <?php endforeach; ?>
      </select>
    </label>

    <label><span>Genres (click to select several)</span></label>
    <div class="genre-container">
      <?php foreach (GENRES_BY_TYPE as $type => $names): ?>
        <?php foreach ($names as $name): if (!isset($genreIds[$name])) continue; ?>
          <label class="genre-tag" data-types="<?= $type ?>">
            <input type="checkbox" name="genre_ids[]" value="<?= (int)$genreIds[$name] ?>"
              <?= $type === $chosenType && in_array((string)$genreIds[$name], $chosenGenres, true) ? 'checked' : '' ?>>
            <?= h($name) ?>
          </label>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </div>

    <!-- Each block below is shown only for the types listed in data-types -->
    <div data-types="FILM">
      <label><span>Age rating</span><input type="text" name="age_rating" maxlength="10" placeholder="PG-13" value="<?= old('age_rating') ?>"></label>
    </div>
    <div data-types="GAME">
      <label><span>Platforms</span><input type="text" name="platforms" maxlength="255" placeholder="PC, PS5" value="<?= old('platforms') ?>"></label>
      <label><span>Game mode</span><input type="text" name="game_mode" maxlength="100" placeholder="Single-player" value="<?= old('game_mode') ?>"></label>
    </div>
    <div data-types="BOOK">
      <label><span>ISBN</span><input type="text" name="isbn" maxlength="20" value="<?= old('isbn') ?>"></label>
      <label><span>Publisher</span><input type="text" name="publisher" maxlength="150" value="<?= old('publisher') ?>"></label>
      <label><span>Page count</span><input type="number" name="page_count" min="1" value="<?= old('page_count') ?>"></label>
    </div>
    <div data-types="SONG">
      <label><span>Album</span><input type="text" name="album" maxlength="255" value="<?= old('album') ?>"></label>
      <label><span>Duration (seconds)</span><input type="number" name="duration_sec" min="1" value="<?= old('duration_sec') ?>"></label>
    </div>

    <label><span>Credits</span></label>
    <div id="creators">
      <?php foreach ($rows as $i => $row): ?>
        <div class="creator-row">
          <select name="cr_type[]" aria-label="Credit type" data-value="<?= h($row['type']) ?>"></select>
          <select class="pick" aria-label="Existing name"></select>
          <input type="text" name="cr_name[]" maxlength="150" placeholder="Type the new name" aria-label="New name" value="<?= h($row['name']) ?>">
          <button type="button" class="ghost sm remove" <?= $i === 0 ? 'hidden' : '' ?>>Remove</button>
        </div>
      <?php endforeach; ?>
    </div>
    <button type="button" class="ghost sm" id="addCreator">+ Add another credit</button>
    <label><span>Release date</span><input type="date" name="release_date" value="<?= old('release_date') ?>"></label>
    <label><span>Description</span><input type="text" name="description" placeholder="What is it about?" value="<?= old('description') ?>"></label>
    <label><span>Thumbnail link (optional)</span><input type="text" name="poster_url" maxlength="500" placeholder="https://..." value="<?= old('poster_url') ?>"></label>

    <button type="submit">Add Item</button>
  </form>
</div>

<script>
// Show only the fields that belong to the selected media type.
function showFieldsForType() {
    var type = document.getElementById('media_type').value;
    document.querySelectorAll('.catalog-form [data-types]').forEach(function (block) {
        var show = block.getAttribute('data-types').split(' ').includes(type);
        block.hidden = !show;
        // Switch hidden inputs off so the browser does not send them.
        block.querySelectorAll('input, select').forEach(function (field) {
            field.disabled = !show;
        });
    });
}
var savedNames = <?= json_encode($savedNames) ?>;
var creatorTypes = <?= json_encode(CREATOR_TYPES) ?>;
var list = document.getElementById('creators');
// Fill a row's type choices for the media type, and pick the matching name suggestions.
function setupRow(row) {
    var select = row.querySelector('select');
    var keep = select.value || select.dataset.value;
    var types = creatorTypes[document.getElementById('media_type').value];
    select.replaceChildren(...types.map(function (t) { return new Option(t, t); }));
    select.value = types.includes(keep) ? keep : types[0];
    fillNames(row);
}
// List the saved names; the text box appears only for a new one.
function fillNames(row) {
    var pick = row.querySelector('.pick'), input = row.querySelector('input');
    var names = savedNames[row.querySelector('select').value] || [];
    // A saved name picked under another type does not carry over.
    if (pick.value && pick.value !== '__new' && !names.includes(input.value)) input.value = '';
    pick.replaceChildren(new Option('Choose a name', ''),
        ...names.map(function (n) { return new Option(n, n); }), new Option('+ New name', '__new'));
    pick.value = names.includes(input.value) ? input.value : (input.value ? '__new' : '');
    input.hidden = pick.value !== '__new';
}
list.addEventListener('change', function (e) {
    var row = e.target.parentNode;
    if (e.target.matches('.pick')) {
        var input = row.querySelector('input');
        input.value = e.target.value === '__new' ? '' : e.target.value;
        input.hidden = e.target.value !== '__new';
    } else if (e.target.matches('select')) setupRow(row);
});
list.addEventListener('click', function (e) {
    if (e.target.matches('.remove')) e.target.parentNode.remove();
});
document.getElementById('addCreator').addEventListener('click', function () {
    var row = list.firstElementChild.cloneNode(true);
    row.querySelectorAll('input').forEach(function (i) { i.value = ''; });
    row.querySelector('.pick').replaceChildren();
    row.querySelector('.remove').hidden = false;
    list.appendChild(row);
    setupRow(row);
});
document.getElementById('media_type').addEventListener('change', function () { list.querySelectorAll('.creator-row').forEach(setupRow); });
list.querySelectorAll('.creator-row').forEach(setupRow);
document.getElementById('media_type').addEventListener('change', showFieldsForType);
showFieldsForType();
</script>
<?php page_footer(); ?>
