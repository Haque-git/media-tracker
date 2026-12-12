<?php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/layout.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = db()->prepare('SELECT user_id, username, password_hash FROM user WHERE username = :u');
    $stmt->execute(['u' => $username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']  = (int)$user['user_id'];
        $_SESSION['username'] = $user['username'];
        header('Location: tierlists.php');
        exit;
    }
    $error = 'Wrong username or password.';
}

page_header('Login');
?>
<div class="card auth-card">
  <h1>Welcome back</h1>
  <p class="page-sub">Log in to track media and build tier lists.</p>
  <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
  <form method="post">
    <label><span>Username</span><input name="username" value="<?= h($_POST['username'] ?? '') ?>" required autofocus></label>
    <label><span>Password</span><input type="password" name="password" required></label>
    <button type="submit">Log in</button>
  </form>
  <p class="auth-foot">New here? <a href="register.php">Create an account</a></p>
</div>
<?php page_footer(); ?>
