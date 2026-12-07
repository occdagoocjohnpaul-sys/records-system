<?php
require __DIR__ . '/config.php';

if (!ALLOW_REGISTRATION) { http_response_code(403); exit('Registration is turned off.'); }
if (!empty($_SESSION['user_id'])) { header('Location: index.php'); exit; }

$errors = [];
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $pass     = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
        $errors[] = 'Username must be 3-50 characters: letters, numbers, dot, dash or underscore.';
    }
    if (strlen($pass) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($pass !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (!$errors) {
        try {
            $st = db()->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)');
            $st->execute([$username, password_hash($pass, PASSWORD_DEFAULT)]);
            header('Location: login.php?registered=1');
            exit;
        } catch (PDOException $ex) {
            $errors[] = $ex->getCode() === '23000'
                ? 'That username is already taken.'
                : 'Database error: ' . $ex->getMessage();
        }
    }
}

page_header('Create account');
?>
<div class="card narrow">
  <h1>Create account</h1>
  <?php foreach ($errors as $er): ?><p class="err"><?= e($er) ?></p><?php endforeach; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <label>Username <input name="username" value="<?= e($username) ?>" required maxlength="50" autofocus></label>
    <label>Password (min 8 characters) <input type="password" name="password" required minlength="8"></label>
    <label>Confirm password <input type="password" name="confirm" required minlength="8"></label>
    <button class="btn primary" type="submit">Create account</button>
  </form>
  <p class="hint">Already have an account? <a href="login.php">Log in</a></p>
</div>
<?php page_footer();
