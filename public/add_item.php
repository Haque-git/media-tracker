<?php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/layout.php';

require_login();
$uid = current_user_id();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $media_type = $_POST['media_type'] ?? '';
    $release_date = $_POST['release_date'] ?? null;
    $description = trim($_POST['description'] ?? '');
    $cover_url = trim($_POST['cover_url'] ?? '');
    
    $genre_ids = $_POST['genre_ids'] ?? []; 

    if ($title === '' || !in_array($media_type, ['FILM', 'GAME', 'BOOK', 'SONG'])) {
        $error = 'Title and a valid media type are required.';
    } else {
        try {
            $stmt = db()->prepare(
                'INSERT INTO media_item (title, description, media_type, release_date, created_by, is_public)
                 VALUES (:t, :d, :m, :r, :u, 1)'
            );
            $stmt->execute([
                't' => $title,
                'd' => $description,
                'm' => $media_type,
                'r' => $release_date ?: null,
                'u' => $uid
            ]);
            
            $newItemId = db()->lastInsertId();

            if ($cover_url !== '') {
                $imgStmt = db()->prepare(
                    'INSERT INTO media_photo (item_id, file_path, is_cover, uploaded_by)
                     VALUES (:i, :f, 1, :u)'
                );
                $imgStmt->execute(['i' => $newItemId, 'f' => $cover_url, 'u' => $uid]);
            }

            if (!empty($genre_ids)) {
                $genreStmt = db()->prepare(
                    'INSERT INTO media_genre (item_id, genre_id) VALUES (:i, :g)'
                );
                foreach ($genre_ids as $g_id) {
                    $genreStmt->execute(['i' => $newItemId, 'g' => $g_id]);
                }
            }

            header('Location: item.php?id=' . $newItemId);
            exit;

        } catch (Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

page_header('Add New Media Item');
?>

<style>
    .genre-container { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px; }
    .genre-tag {
        display: inline-block;
        padding: 8px 16px; border-radius: 20px; background: var(--surface-2);
        border: 1px solid var(--border); color: var(--text-muted, #aaa);
        cursor: pointer; user-select: none; font-size: 14px; transition: all 0.2s ease;
        margin: 0;
    }
    .genre-tag:hover { border-color: #555; }
    .genre-tag input[type="checkbox"] { display: none; }
    .genre-tag:has(input:checked) {
        background: var(--brand);
        color: var(--btn-fg);
        border-color: var(--brand);
        font-weight: 600;
    }
    .genre-tag.hidden { display: none; }
</style>

<script>
function updateGenres() {
    var type = document.getElementById('media_type').value;
    var tags = document.querySelectorAll('.genre-tag');
    
    tags.forEach(function(tag) {
        var checkbox = tag.querySelector('input[type="checkbox"]');
        if (checkbox) checkbox.checked = false;

        if (tag.getAttribute('data-type') === type) {
            tag.classList.remove('hidden');
        } else {
            tag.classList.add('hidden');
        }
    });
}
window.onload = updateGenres;
</script>

<div class="card auth-card" style="max-width: 600px; margin: 0 auto;">
  <h1>Add New Media Item</h1>
  <p class="page-sub">Add a film, game, book, or song to the catalog.</p>

  <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>

  <form method="post" action="add_item.php">
    <label><span>Title</span><input type="text" name="title" value="<?= h($_POST['title'] ?? '') ?>" required autofocus></label>
    
    <label><span>Media Type</span>
      <select name="media_type" id="media_type" onchange="updateGenres()" required>
        <option value="FILM" <?= ($_POST['media_type'] ?? '') === 'FILM' ? 'selected' : '' ?>>Film</option>
        <option value="GAME" <?= ($_POST['media_type'] ?? '') === 'GAME' ? 'selected' : '' ?>>Game</option>
        <option value="BOOK" <?= ($_POST['media_type'] ?? '') === 'BOOK' ? 'selected' : '' ?>>Book</option>
        <option value="SONG" <?= ($_POST['media_type'] ?? '') === 'SONG' ? 'selected' : '' ?>>Song</option>
      </select>
    </label>

    <div>
      <span style="font-weight: 500; font-size: 14px; margin-bottom: 8px; display: block; color: var(--text);">Genres (Click to select multiple)</span>
      <div class="genre-container">
        
        <!-- FILM Genres -->
        <label class="genre-tag" data-type="FILM">
            <input type="checkbox" name="genre_ids[]" value="1"> Action
        </label>
        <label class="genre-tag" data-type="FILM">
            <input type="checkbox" name="genre_ids[]" value="2"> Drama
        </label>
        <label class="genre-tag" data-type="FILM">
            <input type="checkbox" name="genre_ids[]" value="6"> Adventure
        </label>
        <label class="genre-tag" data-type="FILM">
            <input type="checkbox" name="genre_ids[]" value="7"> Crime
        </label>
        <label class="genre-tag" data-type="FILM">
            <input type="checkbox" name="genre_ids[]" value="8"> Animation
        </label>
        <label class="genre-tag" data-type="FILM">
            <input type="checkbox" name="genre_ids[]" value="9"> Thriller
        </label>
        <label class="genre-tag" data-type="FILM">
            <input type="checkbox" name="genre_ids[]" value="13"> Dystopian
        </label>
        <label class="genre-tag" data-type="FILM">
            <input type="checkbox" name="genre_ids[]" value="14"> Classic
        </label>
        <label class="genre-tag" data-type="FILM">
            <input type="checkbox" name="genre_ids[]" value="17"> Comedy
        </label>

        <!-- GAME Genres -->
        <label class="genre-tag" data-type="GAME">
            <input type="checkbox" name="genre_ids[]" value="1"> Action
        </label>
        <label class="genre-tag" data-type="GAME">
            <input type="checkbox" name="genre_ids[]" value="4"> Fantasy
        </label>
        <label class="genre-tag" data-type="GAME">
            <input type="checkbox" name="genre_ids[]" value="6"> Adventure
        </label>
        <label class="genre-tag" data-type="GAME">
            <input type="checkbox" name="genre_ids[]" value="10"> RPG
        </label>
        <label class="genre-tag" data-type="GAME">
            <input type="checkbox" name="genre_ids[]" value="11"> Puzzle
        </label>
        <label class="genre-tag" data-type="GAME">
            <input type="checkbox" name="genre_ids[]" value="12"> Simulation
        </label>
        <label class="genre-tag" data-type="GAME">
            <input type="checkbox" name="genre_ids[]" value="18"> Indie
        </label>

        <!-- BOOK Genres -->
        <label class="genre-tag" data-type="BOOK">
            <input type="checkbox" name="genre_ids[]" value="2"> Drama
        </label>
        <label class="genre-tag" data-type="BOOK">
            <input type="checkbox" name="genre_ids[]" value="3"> Sci-Fi
        </label>
        <label class="genre-tag" data-type="BOOK">
            <input type="checkbox" name="genre_ids[]" value="4"> Fantasy
        </label>
        <label class="genre-tag" data-type="BOOK">
            <input type="checkbox" name="genre_ids[]" value="6"> Adventure
        </label>
        <label class="genre-tag" data-type="BOOK">
            <input type="checkbox" name="genre_ids[]" value="13"> Dystopian
        </label>
        <label class="genre-tag" data-type="BOOK">
            <input type="checkbox" name="genre_ids[]" value="14"> Classic
        </label>
        <label class="genre-tag" data-type="BOOK">
            <input type="checkbox" name="genre_ids[]" value="17"> Comedy
        </label>

        <!-- SONG Genres -->
        <label class="genre-tag" data-type="SONG">
            <input type="checkbox" name="genre_ids[]" value="5"> Rock
        </label>
        <label class="genre-tag" data-type="SONG">
            <input type="checkbox" name="genre_ids[]" value="15"> Pop
        </label>
        <label class="genre-tag" data-type="SONG">
            <input type="checkbox" name="genre_ids[]" value="16"> Hip-Hop
        </label>
        <label class="genre-tag" data-type="SONG">
            <input type="checkbox" name="genre_ids[]" value="18"> Indie
        </label>

      </div>
    </div>

    <label style="margin-top: 15px;"><span>Release Date</span>
      <input type="date" name="release_date" value="<?= h($_POST['release_date'] ?? '') ?>"
        style="color-scheme: inherit; width: 100%; padding: 12px; border-radius: 12px; border: 1px solid var(--border); background: var(--surface-2); color: var(--text); outline: none; font-family: inherit;">
    </label>

    <label><span>Description</span>
      <textarea name="description" rows="3" style="width: 100%; padding: 12px; border-radius: 12px; border: 1px solid var(--border); background: var(--surface-2); color: var(--text); outline: none; font-family: inherit; resize: vertical;"><?= h($_POST['description'] ?? '') ?></textarea>
    </label> 

    <label><span>Cover Image URL (Optional)</span><input type="text" name="cover_url" value="<?= h($_POST['cover_url'] ?? '') ?>" placeholder="https://example.com/image.jpg"></label>

    <button type="submit" style="margin-top: 10px;">Add Item</button>
  </form>
</div>
<?php page_footer(); ?>