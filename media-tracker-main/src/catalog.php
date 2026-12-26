<?php
// Media Catalog feature: shared lists and helper functions.
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/layout.php';

const MEDIA_TYPES = ['FILM' => 'Film', 'GAME' => 'Game', 'BOOK' => 'Book', 'SONG' => 'Song'];

// Which genre names are offered for each type.
const GENRES_BY_TYPE = [
    'FILM' => ['Action', 'Adventure', 'Animation', 'Classic', 'Comedy', 'Crime', 'Drama', 'Dystopian', 'Sci-Fi', 'Thriller'],
    'GAME' => ['Action', 'Adventure', 'Fantasy', 'Indie', 'Puzzle', 'RPG', 'Sci-Fi', 'Simulation'],
    'BOOK' => ['Adventure', 'Classic', 'Comedy', 'Drama', 'Dystopian', 'Fantasy', 'Sci-Fi'],
    'SONG' => ['Hip-Hop', 'Indie', 'Pop', 'Rock'],
];

// The credit types offered. Every type is listed; the usual ones for the media type come first.
const CREATOR_TYPES = [
    'FILM' => ['Director', 'Writer', 'Studio', 'Author', 'Developer', 'Performer', 'Artist', 'Band'],
    'GAME' => ['Developer', 'Writer', 'Studio', 'Director', 'Author', 'Performer', 'Artist', 'Band'],
    'BOOK' => ['Author', 'Writer', 'Studio', 'Director', 'Developer', 'Performer', 'Artist', 'Band'],
    'SONG' => ['Artist', 'Performer', 'Band', 'Writer', 'Studio', 'Director', 'Author', 'Developer'],
];

// The columns every item card needs. Pages add their own WHERE and ORDER BY.
const CARD_SQL = "SELECT m.item_id, m.title, m.media_type, m.release_date, r.avg_rating,
        (SELECT GROUP_CONCAT(g.name ORDER BY g.name SEPARATOR ', ')
           FROM media_genre mg JOIN genre g ON g.genre_id = mg.genre_id
          WHERE mg.item_id = m.item_id) AS genres,
        (SELECT p.file_path FROM media_photo p
          WHERE p.item_id = m.item_id AND p.is_cover = 1
          ORDER BY p.photo_id LIMIT 1) AS cover
    FROM media_item m
    LEFT JOIN v_item_ratings r ON r.item_id = m.item_id";

// Read one text value from $_GET or $_POST safely.
function input_text(array $source, string $key): string {
    $value = $source[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

// Empty box -> NULL. Otherwise it must be a whole number from 1 to $max.
function optional_number(string $text, string $label, int $max): ?int {
    if ($text === '') {
        return null;
    }
    $number = filter_var($text, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => $max]]);
    if ($number === false) {
        throw new InvalidArgumentException("$label must be a whole number from 1 to $max.");
    }
    return $number;
}

// Turn a stored photo path into something an <img> tag can load.
function photo_src(string $path): string {
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        return $path;          // a web link
    }
    return '../' . $path;      // a file in uploads/, one folder above public/
}

// Is there really a picture to show? (The sample data names files that do not exist.)
function photo_exists(string $path): bool {
    return str_starts_with($path, 'http') || is_file(__DIR__ . '/../' . $path);
}

// Return the id of the creator with this name, adding the creator if new.
function find_or_create_creator(string $name, string $creatorType, string $country): int {
    $find = db()->prepare('SELECT creator_id FROM creator WHERE name = :n LIMIT 1');
    $find->execute(['n' => $name]);
    $id = $find->fetchColumn();
    if ($id !== false) {
        return (int)$id;
    }
    $add = db()->prepare('INSERT INTO creator (name, creator_type, country) VALUES (:n, :t, :c)');
    $add->execute(['n' => $name, 't' => $creatorType, 'c' => $country ?: null]);
    return (int)db()->lastInsertId();
}

// Same idea for studios.
function find_or_create_studio(string $name, string $country): int {
    $find = db()->prepare('SELECT studio_id FROM studio WHERE name = :n LIMIT 1');
    $find->execute(['n' => $name]);
    $id = $find->fetchColumn();
    if ($id !== false) {
        return (int)$id;
    }
    $add = db()->prepare('INSERT INTO studio (name, country) VALUES (:n, :c)');
    $add->execute(['n' => $name, 'c' => $country ?: null]);
    return (int)db()->lastInsertId();
}

// Print a grid of clickable item cards.
function render_media_grid(array $items): void {
    if (!$items) {
        echo '<div class="empty">No items found.</div>';
        return;
    }
    echo '<div class="grid">';
    foreach ($items as $item) { ?>
        <a class="media-card type-<?= h($item['media_type']) ?>" href="item.php?id=<?= (int)$item['item_id'] ?>">
          <div class="banner">
            <?php if ($item['cover'] && photo_exists($item['cover'])): ?>
              <img class="card-cover" src="<?= h(photo_src($item['cover'])) ?>" alt="">
            <?php else: ?>
              <?= type_icon($item['media_type']) ?>
            <?php endif; ?>
          </div>
          <div class="media-body">
            <span class="badge"><?= h($item['media_type']) ?></span>
            <span class="media-title"><?= h($item['title']) ?></span>
            <span class="media-meta">
              <?= $item['release_date'] ? h(substr($item['release_date'], 0, 4)) : '' ?>
              <?= $item['genres'] ? '&middot; ' . h($item['genres']) : '' ?>
              <?= $item['avg_rating'] !== null ? '&middot; &#9733; ' . h($item['avg_rating']) : '' ?>
            </span>
          </div>
        </a>
    <?php }
    echo '</div>';
}

// Extra information shown on item.php. The caller has already checked visibility.
function show_item_catalog_details(int $itemId, string $type): void {
    // Each type has its own table and its own columns.
    $details = [
        'FILM' => ['SELECT runtime, age_rating FROM film WHERE item_id = :i',
                   ['runtime' => 'Runtime (min)', 'age_rating' => 'Age rating']],
        'GAME' => ['SELECT platforms, game_mode FROM game WHERE item_id = :i',
                   ['platforms' => 'Platforms', 'game_mode' => 'Game mode']],
        'BOOK' => ['SELECT isbn, publisher, page_count FROM book WHERE item_id = :i',
                   ['isbn' => 'ISBN', 'publisher' => 'Publisher', 'page_count' => 'Pages']],
        'SONG' => ['SELECT album, duration_sec FROM song WHERE item_id = :i',
                   ['album' => 'Album', 'duration_sec' => 'Duration (sec)']],
    ];
    [$sql, $labels] = $details[$type];
    $stmt = db()->prepare($sql);
    $stmt->execute(['i' => $itemId]);
    $row = $stmt->fetch() ?: [];

    $genres = db()->prepare(
        'SELECT g.genre_id, g.name FROM media_genre mg
         JOIN genre g ON g.genre_id = mg.genre_id
         WHERE mg.item_id = :i ORDER BY g.name');
    $genres->execute(['i' => $itemId]);

    $creators = db()->prepare(
        'SELECT c.creator_id, c.name, mc.role FROM media_creator mc
         JOIN creator c ON c.creator_id = mc.creator_id
         WHERE mc.item_id = :i ORDER BY c.name');
    $creators->execute(['i' => $itemId]);

    $studios = db()->prepare(
        'SELECT s.studio_id, s.name FROM media_studio ms
         JOIN studio s ON s.studio_id = ms.studio_id
         WHERE ms.item_id = :i ORDER BY s.name');
    $studios->execute(['i' => $itemId]);

    $photos = db()->prepare(
        'SELECT file_path FROM media_photo WHERE item_id = :i AND is_cover = 0 ORDER BY photo_id');
    $photos->execute(['i' => $itemId]);

    echo '<div class="catalog-details">';
    foreach ($creators->fetchAll() as $c) {
        echo '<p><strong>' . h($c['role']) . ':</strong> <a href="creators.php?id=' . (int)$c['creator_id'] . '">' . h($c['name']) . '</a></p>';
    }
    foreach ($studios->fetchAll() as $s) {
        echo '<p><strong>Studio:</strong> <a href="studios.php?id=' . (int)$s['studio_id'] . '">' . h($s['name']) . '</a></p>';
    }
    foreach ($labels as $column => $label) {
        if (!empty($row[$column])) {
            echo '<p><strong>' . h($label) . ':</strong> ' . h($row[$column]) . '</p>';
        }
    }
    foreach ($genres->fetchAll() as $g) {
        echo '<a class="pill" href="index.php?genre=' . (int)$g['genre_id'] . '">' . h($g['name']) . '</a> ';
    }
    echo '<div class="photo-strip">';
    foreach ($photos->fetchAll() as $p) {
        if (photo_exists($p['file_path'])) {
            echo '<img src="' . h(photo_src($p['file_path'])) . '" alt="">';
        }
    }
    echo '</div></div>';
}
