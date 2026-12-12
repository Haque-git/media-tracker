<?php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/layout.php';

const TIERS = ['S', 'A', 'B', 'C', 'D'];

$listId = (int)($_GET['id'] ?? 0);
$uid    = current_user_id() ?? 0;

$stmt = db()->prepare(
    'SELECT tl.list_id, tl.user_id, tl.title, tl.is_public, u.username
     FROM tier_list tl
     JOIN user u ON u.user_id = tl.user_id
     WHERE tl.list_id = :id'
);
$stmt->execute(['id' => $listId]);
$list = $stmt->fetch();

$isOwner = $list && $uid !== 0 && (int)$list['user_id'] === $uid;

// Missing list, or a private list that belongs to someone else.
if (!$list || (!$list['is_public'] && !$isOwner)) {
    http_response_code(404);
    page_header('Not found');
    echo '<h1>Tier list not found</h1><p><a href="tierlists.php">&larr; All tier lists</a></p>';
    page_footer();
    exit;
}

// ---- Actions: only the owner may change a list ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isOwner) {
        http_response_code(403);
        exit('Not allowed.');
    }
    $action = $_POST['action'] ?? '';
    $itemId = (int)($_POST['item_id'] ?? 0);

    if ($action === 'add') {
        $tier = $_POST['tier'] ?? '';
        if (!in_array($tier, TIERS, true)) {
            flash('Pick a valid tier.');
        } else {
            // Rule: only items the user has marked "finished" can be ranked.
            $ok = db()->prepare(
                "SELECT 1 FROM user_tracking
                 WHERE user_id = :u AND item_id = :i AND status = 'finished'"
            );
            $ok->execute(['u' => $uid, 'i' => $itemId]);
            if (!$ok->fetchColumn()) {
                flash('You can only rank items you have finished.');
            } else {
                $pos = db()->prepare(
                    'SELECT COALESCE(MAX(position), 0) + 1
                     FROM tier_list_item WHERE list_id = :l AND tier_label = :t'
                );
                $pos->execute(['l' => $listId, 't' => $tier]);
                $nextPos = (int)$pos->fetchColumn();

                // If the item is already in the list this moves it to the new tier.
                $ins = db()->prepare(
                    'INSERT INTO tier_list_item (list_id, item_id, tier_label, position)
                     VALUES (:l, :i, :t, :p)
                     ON DUPLICATE KEY UPDATE tier_label = VALUES(tier_label), position = VALUES(position)'
                );
                $ins->execute(['l' => $listId, 'i' => $itemId, 't' => $tier, 'p' => $nextPos]);
                db()->prepare('UPDATE tier_list SET updated_at = NOW() WHERE list_id = :l')
                    ->execute(['l' => $listId]);
            }
        }
    } elseif ($action === 'remove') {
        db()->prepare('DELETE FROM tier_list_item WHERE list_id = :l AND item_id = :i')
            ->execute(['l' => $listId, 'i' => $itemId]);
    } elseif ($action === 'toggle_public') {
        db()->prepare('UPDATE tier_list SET is_public = 1 - is_public WHERE list_id = :l AND user_id = :u')
            ->execute(['l' => $listId, 'u' => $uid]);
    } elseif ($action === 'delete') {
        db()->prepare('DELETE FROM tier_list WHERE list_id = :l AND user_id = :u')
            ->execute(['l' => $listId, 'u' => $uid]);
        flash('Tier list deleted.');
        header('Location: tierlists.php');
        exit;
    }
    header('Location: tierlist.php?id=' . $listId);
    exit;
}

// ---- Load the ranked items, grouped by tier ----
// Items hidden from the viewer (private items made by someone else) are skipped.
$stmt = db()->prepare(
    'SELECT i.tier_label, m.item_id, m.title, m.media_type
     FROM tier_list_item i
     JOIN media_item m ON m.item_id = i.item_id
     WHERE i.list_id = :l AND (m.is_public = 1 OR m.created_by = :u)
     ORDER BY i.tier_label, i.position'
);
$stmt->execute(['l' => $listId, 'u' => $uid]);
$byTier = array_fill_keys(TIERS, []);
foreach ($stmt->fetchAll() as $row) {
    $byTier[$row['tier_label']][] = $row;
}

// Finished items the owner has not ranked yet.
$available = [];
if ($isOwner) {
    $stmt = db()->prepare(
        "SELECT m.item_id, m.title, m.media_type
         FROM user_tracking t
         JOIN media_item m ON m.item_id = t.item_id
         WHERE t.user_id = :u AND t.status = 'finished'
           AND m.item_id NOT IN (SELECT item_id FROM tier_list_item WHERE list_id = :l)
         ORDER BY m.title"
    );
    $stmt->execute(['u' => $uid, 'l' => $listId]);
    $available = $stmt->fetchAll();
}

page_header($list['title']);
?>
<h1><?= h($list['title']) ?></h1>
<p class="page-sub">
  by <?= h($list['username']) ?> &middot;
  <span class="pill <?= $list['is_public'] ? 'public' : '' ?>"><?= $list['is_public'] ? 'Public' : 'Private' ?></span>
</p>

<div class="board">
  <?php foreach (TIERS as $tier): ?>
    <div class="tier-row">
      <div class="tier-label tier-<?= h($tier) ?>"><?= h($tier) ?></div>
      <div class="tier-items">
        <?php foreach ($byTier[$tier] as $row): ?>
          <div class="chip">
            <span class="dot <?= h($row['media_type']) ?>"></span>
            <a href="item.php?id=<?= (int)$row['item_id'] ?>"><?= h($row['title']) ?></a>
            <?php if ($isOwner): ?>
              <details class="chip-menu">
                <summary title="Move or remove">&#8943;</summary>
                <form method="post" class="menu">
                  <input type="hidden" name="item_id" value="<?= (int)$row['item_id'] ?>">
                  <select name="tier">
                    <?php foreach (TIERS as $t): ?>
                      <option value="<?= h($t) ?>" <?= $t === $tier ? 'selected' : '' ?>><?= h($t) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button class="sm" name="action" value="add">Move</button>
                  <button class="sm danger" name="action" value="remove">Remove</button>
                </form>
              </details>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
        <?php if (!$byTier[$tier]): ?><span class="tier-empty">Empty</span><?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php if ($isOwner): ?>
  <div class="owner-tools">
    <div class="card">
      <h2>Add an item</h2>
      <?php if ($available): ?>
        <form method="post" class="row">
          <input type="hidden" name="action" value="add">
          <select name="item_id">
            <?php foreach ($available as $row): ?>
              <option value="<?= (int)$row['item_id'] ?>"><?= h($row['title']) ?> (<?= h($row['media_type']) ?>)</option>
            <?php endforeach; ?>
          </select>
          <select name="tier" style="flex:0 0 90px">
            <?php foreach (TIERS as $t): ?><option value="<?= h($t) ?>">Tier <?= h($t) ?></option><?php endforeach; ?>
          </select>
          <button type="submit">Add</button>
        </form>
      <?php else: ?>
        <p class="muted" style="margin:0">No finished items left to add. Open an item and set its status to "Finished" first.</p>
      <?php endif; ?>
    </div>

    <div class="card">
      <h2>Settings</h2>
      <div class="toolbar">
        <form method="post">
          <input type="hidden" name="action" value="toggle_public">
          <button type="submit" class="ghost"><?= $list['is_public'] ? 'Make private' : 'Make public' ?></button>
        </form>
        <form method="post" onsubmit="return confirm('Delete this tier list?');">
          <input type="hidden" name="action" value="delete">
          <button type="submit" class="danger">Delete tier list</button>
        </form>
      </div>
    </div>
  </div>
<?php endif; ?>

<p class="footer-link"><a href="tierlists.php">&larr; All tier lists</a></p>
<?php page_footer(); ?>
