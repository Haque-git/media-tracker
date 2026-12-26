<?php
require_once __DIR__ . '/../src/db.php';      // database connection: db()
require_once __DIR__ . '/../src/layout.php';

require_login();
$uid = (int)current_user_id();

const CONDITIONS = ['new' => 'New', 'good' => 'Good', 'fair' => 'Fair', 'poor' => 'Poor'];

$filter = (int)($_GET['item'] ?? 0);   // loans.php?item=5 shows copies of one item

// Run a query with ? placeholders.
function run($sql, $params = [])
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

// ---------- Button actions ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loanId = (int)($_POST['loan_id'] ?? 0);
    $copyId = (int)($_POST['copy_id'] ?? 0);

    switch ($_POST['action'] ?? '') {
        case 'add_copy':
            $result = run('INSERT INTO physical_copy (item_id, owner_id, `condition`) VALUES (?, ?, ?)',
                [$_POST['item_id'], $uid, $_POST['condition']]);
            break;
        case 'remove_copy':
            $result = run('DELETE FROM physical_copy WHERE copy_id = ? AND owner_id = ?', [$copyId, $uid]);
            break;
        case 'request':
            $result = run('INSERT INTO loan (copy_id, borrower_id) VALUES (?, ?)', [$copyId, $uid]);
            break;
        case 'cancel':
            $result = run("DELETE FROM loan WHERE loan_id = ? AND borrower_id = ? AND loan_status = 'requested'",
                [$loanId, $uid]);
            break;
        case 'approve':
            // Only works if the copy is still free.
            $result = run("UPDATE loan l
                 JOIN physical_copy pc ON pc.copy_id = l.copy_id
                 SET l.loan_status = 'approved', l.due_date = ?, pc.is_available = 0
                 WHERE l.loan_id = ? AND pc.owner_id = ? AND l.loan_status = 'requested' AND pc.is_available = 1",
                [$_POST['due_date'], $loanId, $uid]);
            break;
        case 'handover':
            $result = run("UPDATE loan l
                 JOIN physical_copy pc ON pc.copy_id = l.copy_id
                 SET l.loan_status = 'active'
                 WHERE l.loan_id = ? AND pc.owner_id = ? AND l.loan_status = 'approved'", [$loanId, $uid]);
            break;
        case 'returned':
            $result = run("UPDATE loan l
                 JOIN physical_copy pc ON pc.copy_id = l.copy_id
                 SET l.loan_status = 'returned', l.returned_at = NOW(), pc.is_available = 1
                 WHERE l.loan_id = ? AND pc.owner_id = ? AND l.loan_status = 'active'", [$loanId, $uid]);
            break;
        case 'reject':
            // An approved copy was reserved, so free it. A requested one was not.
            $result = run("UPDATE loan l
                 JOIN physical_copy pc ON pc.copy_id = l.copy_id
                 SET l.loan_status = 'rejected', l.due_date = NULL, pc.is_available = 1
                 WHERE l.loan_id = ? AND pc.owner_id = ? AND l.loan_status = 'approved'", [$loanId, $uid]);
            if (!$result->rowCount()) {
                $result = run("UPDATE loan l
                 JOIN physical_copy pc ON pc.copy_id = l.copy_id
                 SET l.loan_status = 'rejected'
                 WHERE l.loan_id = ? AND pc.owner_id = ? AND l.loan_status = 'requested'", [$loanId, $uid]);
            }
            break;
    }

    flash(isset($result) && $result->rowCount() ? 'Done.' : 'That action is not possible right now.');
    header('Location: loans.php' . ($filter ? '?item=' . $filter : ''));
    exit;
}

// ---------- Data for the page ----------
$items = run('SELECT item_id, title, media_type FROM media_item
              WHERE is_public = 1 OR created_by = ? ORDER BY title', [$uid])->fetchAll();

$available = run(
    "SELECT pc.copy_id, pc.item_id, pc.`condition`, m.title, m.media_type, u.username,
            EXISTS (SELECT 1 FROM loan l WHERE l.copy_id = pc.copy_id
                    AND l.borrower_id = ? AND l.loan_status = 'requested') AS requested
     FROM physical_copy pc
     JOIN media_item m ON m.item_id = pc.item_id
     JOIN user u ON u.user_id = pc.owner_id
     WHERE pc.is_available = 1 AND pc.owner_id <> ?
       AND (m.is_public = 1 OR m.created_by = ?)
       AND (? = 0 OR pc.item_id = ?)
     ORDER BY m.title",
    [$uid, $uid, $uid, $filter, $filter]
)->fetchAll();

$myCopies = run(
    "SELECT pc.copy_id, pc.item_id, pc.`condition`, pc.is_available, m.title,
            EXISTS (SELECT 1 FROM loan l WHERE l.copy_id = pc.copy_id
                    AND l.loan_status IN ('requested','approved','active')) AS busy
     FROM physical_copy pc
     JOIN media_item m ON m.item_id = pc.item_id
     WHERE pc.owner_id = ?
     ORDER BY m.title",
    [$uid]
)->fetchAll();

// The v_loan_overview view works out "overdue" from the due date.
$loans = run(
    'SELECT v.*, l.loan_status, pc.item_id, b.username AS borrower, o.username AS owner
     FROM v_loan_overview v
     JOIN loan l ON l.loan_id = v.loan_id
     JOIN physical_copy pc ON pc.copy_id = l.copy_id
     JOIN user b ON b.user_id = v.borrower_id
     JOIN user o ON o.user_id = v.owner_id
     WHERE v.owner_id = ? OR v.borrower_id = ?
     ORDER BY v.requested_at DESC, v.loan_id DESC',
    [$uid, $uid]
)->fetchAll();

$lending = $borrowing = $history = [];
foreach ($loans as $loan) {
    $loan['label'] = $loan['loan_status'] === 'active' ? $loan['effective_status'] : $loan['loan_status'];
    if ($loan['loan_status'] === 'returned' || $loan['loan_status'] === 'rejected') {
        $history[] = $loan;
    } elseif ((int)$loan['owner_id'] === $uid) {
        $lending[] = $loan;
    } else {
        $borrowing[] = $loan;
    }
}

page_header('Loans');
?>
<h1>Loans</h1>
<p class="page-sub">Borrow physical copies from other members, and lend your own.</p>

<div class="two-col">
  <section>
    <h2 style="margin-top:0">Requests and loans of your copies</h2>
    <?php if ($lending): ?>
      <ul class="review-list">
        <?php foreach ($lending as $loan): ?>
          <li class="review">
            <div class="review-head">
              <a href="item.php?id=<?= (int)$loan['item_id'] ?>"><strong><?= h($loan['title']) ?></strong></a>
              <span class="muted">for <?= h($loan['borrower']) ?></span>
              <span class="pill public"><?= h(ucfirst($loan['label'])) ?></span>
            </div>
            <form method="post" class="row" style="margin-top:.6rem">
              <input type="hidden" name="loan_id" value="<?= (int)$loan['loan_id'] ?>">
              <?php if ($loan['loan_status'] === 'requested'): ?>
                <span class="muted">Return by</span>
                <input type="date" name="due_date" min="<?= date('Y-m-d') ?>"
                       value="<?= date('Y-m-d', strtotime('+14 days')) ?>">
                <button class="sm" name="action" value="approve">Approve</button>
                <button class="sm danger" name="action" value="reject">Reject</button>
              <?php elseif ($loan['loan_status'] === 'approved'): ?>
                <span class="muted">Due <?= h($loan['due_date']) ?></span>
                <button class="sm" name="action" value="handover">Mark handed over</button>
                <button class="sm danger" name="action" value="reject">Call off</button>
              <?php else: ?>
                <span class="muted">Due <?= h($loan['due_date']) ?></span>
                <button class="sm" name="action" value="returned">Mark returned</button>
              <?php endif; ?>
            </form>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <div class="empty">No open requests or loans.</div>
    <?php endif; ?>
  </section>

  <section>
    <h2 style="margin-top:0">You are borrowing</h2>
    <?php if ($borrowing): ?>
      <ul class="review-list">
        <?php foreach ($borrowing as $loan): ?>
          <li class="review">
            <div class="review-head">
              <a href="item.php?id=<?= (int)$loan['item_id'] ?>"><strong><?= h($loan['title']) ?></strong></a>
              <span class="muted">from <?= h($loan['owner']) ?></span>
              <span class="pill public"><?= h(ucfirst($loan['label'])) ?></span>
              <?php if ($loan['due_date']): ?><span class="muted">Due <?= h($loan['due_date']) ?></span><?php endif; ?>
              <?php if ($loan['loan_status'] === 'requested'): ?>
                <form method="post" class="inline-form">
                  <input type="hidden" name="loan_id" value="<?= (int)$loan['loan_id'] ?>">
                  <button class="sm danger" name="action" value="cancel">Cancel request</button>
                </form>
              <?php endif; ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <div class="empty">You are not borrowing anything.</div>
    <?php endif; ?>
  </section>
</div>

<h2>Available to borrow</h2>
<?php if ($filter): ?><p><a href="loans.php">Show all items</a></p><?php endif; ?>
<?php if ($available): ?>
  <ul class="list-links">
    <?php foreach ($available as $copy): ?>
      <li>
        <span>
          <a href="item.php?id=<?= (int)$copy['item_id'] ?>"><?= h($copy['title']) ?></a>
          <span class="muted"> <?= h($copy['media_type']) ?> &middot; <?= h(CONDITIONS[$copy['condition']]) ?> condition &middot; from <?= h($copy['username']) ?></span>
        </span>
        <?php if ($copy['requested']): ?>
          <span class="pill">Requested</span>
        <?php else: ?>
          <form method="post" class="inline-form">
            <input type="hidden" name="copy_id" value="<?= (int)$copy['copy_id'] ?>">
            <button class="sm" name="action" value="request">Request</button>
          </form>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
<?php else: ?>
  <div class="empty">No copies are available right now.</div>
<?php endif; ?>

<h2>Your copies</h2>
<div class="card">
  <form method="post" class="row">
    <select name="item_id" required>
      <option value="">Choose an item you own</option>
      <?php foreach ($items as $item): ?>
        <option value="<?= (int)$item['item_id'] ?>" <?= (int)$item['item_id'] === $filter ? 'selected' : '' ?>><?= h($item['title']) ?> (<?= h($item['media_type']) ?>)</option>
      <?php endforeach; ?>
    </select>
    <select name="condition" style="flex:0 0 120px">
      <?php foreach (CONDITIONS as $value => $label): ?>
        <option value="<?= h($value) ?>" <?= $value === 'good' ? 'selected' : '' ?>><?= h($label) ?></option>
      <?php endforeach; ?>
    </select>
    <button name="action" value="add_copy">Offer to lend</button>
  </form>
</div>
<?php if ($myCopies): ?>
  <ul class="list-links" style="margin-top:.8rem">
    <?php foreach ($myCopies as $copy): ?>
      <li>
        <span>
          <a href="item.php?id=<?= (int)$copy['item_id'] ?>"><?= h($copy['title']) ?></a>
          <span class="muted"> <?= h(CONDITIONS[$copy['condition']]) ?> condition</span>
        </span>
        <span class="row">
          <span class="pill <?= $copy['is_available'] ? 'public' : '' ?>"><?= $copy['is_available'] ? 'Available' : 'Not available' ?></span>
          <?php if (!$copy['busy']): ?>
            <form method="post" class="inline-form" onsubmit="return confirm('Remove this copy and its loan history?');">
              <input type="hidden" name="copy_id" value="<?= (int)$copy['copy_id'] ?>">
              <button class="sm danger" name="action" value="remove_copy">Remove</button>
            </form>
          <?php endif; ?>
        </span>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<h2>History</h2>
<?php if ($history): ?>
  <ul class="list-links">
    <?php foreach ($history as $loan): ?>
      <li>
        <span>
          <a href="item.php?id=<?= (int)$loan['item_id'] ?>"><?= h($loan['title']) ?></a>
          <span class="muted">
            <?php $returned = $loan['loan_status'] === 'returned'; ?>
            <?= (int)$loan['owner_id'] === $uid
                ? ($returned ? 'lent to ' : 'requested by ') . h($loan['borrower'])
                : ($returned ? 'borrowed from ' : 'requested from ') . h($loan['owner']) ?>
            &middot; requested <?= h(substr($loan['requested_at'], 0, 10)) ?>
            <?= $loan['returned_at'] ? '&middot; returned ' . h(substr($loan['returned_at'], 0, 10)) : '' ?>
          </span>
        </span>
        <span class="pill"><?= h(ucfirst($loan['label'])) ?></span>
      </li>
    <?php endforeach; ?>
  </ul>
<?php else: ?>
  <div class="empty">Finished and rejected loans will appear here.</div>
<?php endif; ?>
<?php page_footer(); ?>