<?php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/layout.php';

$uid = current_user_id();

// Create a new, empty tier list.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login();
    $title = trim($_POST['title'] ?? '');
    if ($title === '' || mb_strlen($title) > 150) {
        flash('Give the tier list a title (up to 150 characters).');
        header('Location: tierlists.php');
        exit;
    }
    $stmt = db()->prepare('INSERT INTO tier_list (user_id, title, is_public) VALUES (:u, :t, :p)');
    $stmt->execute(['u' => $uid, 't' => $title, 'p' => isset($_POST['is_public']) ? 1 : 0]);
    header('Location: tierlist.php?id=' . (int)db()->lastInsertId());
    exit;
}

$mine = [];
if ($uid) {
    $stmt = db()->prepare(
        'SELECT list_id, title, is_public FROM tier_list WHERE user_id = :u ORDER BY updated_at DESC'
    );
    $stmt->execute(['u' => $uid]);
    $mine = $stmt->fetchAll();
}

$public = db()->query(
    'SELECT tl.list_id, tl.title, u.username,
            (SELECT COUNT(*) FROM tier_list_item i WHERE i.list_id = tl.list_id) AS item_count
     FROM tier_list tl
     JOIN user u ON u.user_id = tl.user_id
     WHERE tl.is_public = 1
     ORDER BY tl.updated_at DESC
     LIMIT 50'
)->fetchAll();

page_header('Tier Lists');
?>
<h1>Tier lists</h1>
<p class="page-sub">Rank the media you have finished, and see how others rank theirs.</p>

<div class="two-col">
  <section>
    <?php if ($uid): ?>
      <div class="card">
        <h2 style="margin-top:0">Create a tier list</h2>
        <form method="post">
          <label><span>Title</span><input name="title" maxlength="150" placeholder="e.g. Best films of all time" required></label>
          <label class="check"><input type="checkbox" name="is_public" value="1"> Public (others can see it)</label>
          <button type="submit">Create</button>
        </form>
      </div>

      <h2>My tier lists</h2>
      <ul class="list-links">
        <?php foreach ($mine as $row): ?>
          <li>
            <a href="tierlist.php?id=<?= (int)$row['list_id'] ?>"><?= h($row['title']) ?></a>
            <span class="pill <?= $row['is_public'] ? 'public' : '' ?>"><?= $row['is_public'] ? 'Public' : 'Private' ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php if (!$mine): ?><div class="empty">You have no tier lists yet.</div><?php endif; ?>
    <?php else: ?>
      <div class="card">
        <h2 style="margin-top:0">Make your own</h2>
        <p><a href="login.php">Log in</a> or <a href="register.php">register</a> to create tier lists.</p>
      </div>
    <?php endif; ?>
  </section>

  <section>
    <h2 style="margin-top:0">Public tier lists</h2>
    <ul class="list-links">
      <?php foreach ($public as $row): ?>
        <li>
          <span>
            <a href="tierlist.php?id=<?= (int)$row['list_id'] ?>"><?= h($row['title']) ?></a>
            <span class="muted"> by <?= h($row['username']) ?></span>
          </span>
          <span class="pill"><?= (int)$row['item_count'] ?> items</span>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php if (!$public): ?><div class="empty">Nothing public yet.</div><?php endif; ?>
  </section>
</div>
<?php page_footer(); ?>
