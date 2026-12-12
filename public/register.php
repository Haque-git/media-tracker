<?php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/layout.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $first    = trim($_POST['first_name'] ?? '');
    $last     = trim($_POST['last_name'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $email === '' || $first === '' || $last === '' || strlen($password) < 6) {
        $error = 'Fill in every field. The password needs at least 6 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'That email address is not valid.';
    } else {
        try {
            $stmt = db()->prepare(
                'INSERT INTO user (username, email, password_hash, first_name, last_name)
                 VALUES (:u, :e, :p, :f, :l)'
            );
            $stmt->execute([
                'u' => $username,
                'e' => $email,
                'p' => password_hash($password, PASSWORD_DEFAULT),
                'f' => $first,
                'l' => $last,
            ]);
            session_regenerate_id(true);
            $_SESSION['user_id']  = (int)db()->lastInsertId();
            $_SESSION['username'] = $username;
            header('Location: tierlists.php');
            exit;
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) === 1062) {   // duplicate UNIQUE value
                $error = 'That username or email is already taken.';
            } else {
                throw $e;
            }
        }
    }
}

page_header('Register');
?>
<div class="card auth-card">
  <h1>Create your account</h1>
  <p class="page-sub">It takes a few seconds.</p>
  <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
  <form method="post">
    <label><span>Username</span><input name="username" value="<?= h($_POST['username'] ?? '') ?>" required autofocus></label>
    <label><span>Email</span><input type="email" name="email" value="<?= h($_POST['email'] ?? '') ?>" required></label>
    <label><span>First name</span><input name="first_name" value="<?= h($_POST['first_name'] ?? '') ?>" required></label>
    <label><span>Last name</span><input name="last_name" value="<?= h($_POST['last_name'] ?? '') ?>" required></label>
    <label><span>Password</span><input type="password" name="password" required></label>
    <button type="submit">Create account</button>
  </form>
  <p class="auth-foot">Already registered? <a href="login.php">Log in</a></p>
</div>
<?php page_footer(); ?>
