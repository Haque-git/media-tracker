<?php
require_once __DIR__ . '/auth.php';

function page_header(string $title): void {
    $flash   = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    $current = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $homePages = ['index.php', 'item.php'];
    $tierPages = ['tierlists.php', 'tierlist.php'];
    $name = $_SESSION['username'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($title) ?> - Media Tracker</title>
  <script>
    // Apply the saved dark theme before the page paints; light is the default.
    try { if (localStorage.getItem('theme') === 'dark') document.documentElement.setAttribute('data-theme', 'dark'); } catch (e) {}
  </script>
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/catalog.css">
</head>
<body>
<header class="site-header">
  <nav class="nav">
    <a class="brand" href="index.php">Media<span>Tracker</span></a>
    <a class="link <?= in_array($current, $homePages, true) ? 'active' : '' ?>" href="index.php">Browse</a>
    <a class="link <?= in_array($current, $tierPages, true) ? 'active' : '' ?>" href="tierlists.php">Tier Lists</a>
    <a class="link <?= $current === 'add_item.php' ? 'active' : '' ?>" href="add_item.php">Add Item</a>
        <a class="link <?= $current === 'loans.php' ? 'active' : '' ?>" href="loans.php">Loans</a>
    <a class="link <?= in_array($current, ['creators.php', 'studios.php'], true) ? 'active' : '' ?>" href="creators.php">Creators</a>>>>>>>> main
    <span class="spacer"></span>
    <button type="button" class="theme-toggle" id="themeToggle" title="Switch dark / light" aria-label="Switch dark / light theme"><svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 3a9 9 0 010 18z" fill="currentColor"/></svg></button>
    <?php if (current_user_id() !== null): ?>
      <a class="link <?= $current === 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php">Dashboard</a>
      <span class="user-chip"><span class="avatar"><?= h(mb_substr($name, 0, 1)) ?></span><?= h($name) ?></span>
      <a class="link" href="logout.php">Logout</a>
    <?php else: ?>
      <a class="link" href="login.php">Login</a>
      <a class="cta" href="register.php">Register</a>
    <?php endif; ?>
  </nav>
</header>
<main>
<?php if ($flash): ?><p class="flash"><?= h($flash) ?></p><?php endif; ?>
<?php
}

function page_footer(): void {
?>
</main>
<script>
  document.getElementById('themeToggle').addEventListener('click', function () {
    var root = document.documentElement;
    var dark = root.getAttribute('data-theme') !== 'dark';
    if (dark) { root.setAttribute('data-theme', 'dark'); } else { root.removeAttribute('data-theme'); }
    try { localStorage.setItem('theme', dark ? 'dark' : 'light'); } catch (e) {}
  });
</script>
</body>
</html>
<?php
}

// Emoji shown on the banner of each media type.
function type_icon(string $type): string {
    return ['FILM' => '🎬', 'GAME' => '🎮', 'BOOK' => '📖', 'SONG' => '🎵'][$type] ?? '📦';
}
