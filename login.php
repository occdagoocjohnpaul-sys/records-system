<?php
require __DIR__ . '/config.php';

if (!empty($_SESSION['user_id'])) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $st = db()->prepare('SELECT id, username, password_hash FROM users WHERE username = ?');
    $st->execute([trim($_POST['username'] ?? '')]);
    $u = $st->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $u['id'];
        $_SESSION['username'] = $u['username'];
        header('Location: index.php');
        exit;
    }
    $error = 'Wrong username or password.';
}

page_header('Log in');
?>
<div class="card narrow">
  <h1>Log in</h1>
  <?php if (!empty($_GET['registered'])): ?><p class="ok">Account created. You can log in now.</p><?php endif; ?>
  <?php if ($error): ?><p class="err"><?= e($error) ?></p><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <label>Username <input name="username" required autofocus></label>
    <label>Password <input type="password" name="password" required></label>
    <button class="btn primary" type="submit">Log in</button>
  </form>
  <?php if (ALLOW_REGISTRATION): ?>
    <p class="hint">No account yet? <a href="register.php">Create an account</a></p>
  <?php endif; ?>
</div>
<?php page_footer();
