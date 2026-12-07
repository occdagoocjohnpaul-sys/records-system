<?php
require __DIR__ . '/config.php';

$msg = '';
$done = false;
$already = false;

try {
    $pdo = db(false);
    $exists = $pdo->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = " . $pdo->quote(DB_NAME))->fetch();
    if ($exists) {
        $pdo = db();
        $t = $pdo->query("SHOW TABLES LIKE 'users'")->fetch();
        if ($t && $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() > 0) {
            $already = true;
        }
    }
} catch (PDOException $ex) {
    $msg = 'Cannot connect to MySQL: ' . $ex->getMessage() . ' — check settings in config.php.';
}

if (!$already && !$msg && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['username'] ?? '');
    $pass = $_POST['password'] ?? '';
    if ($user === '' || strlen($pass) < 8) {
        $msg = 'Enter a username and a password of at least 8 characters.';
    } else {
        $pdo = db(false);
        $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $pdo = db();
        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB");
        $pdo->exec("CREATE TABLE IF NOT EXISTS people (
            id INT AUTO_INCREMENT PRIMARY KEY,
            type ENUM('student','teacher') NOT NULL,
            id_number VARCHAR(30) NOT NULL UNIQUE,
            first_name VARCHAR(80) NOT NULL,
            last_name VARCHAR(80) NOT NULL,
            email VARCHAR(150) NULL,
            phone VARCHAR(40) NULL,
            department VARCHAR(100) NULL,
            role_or_course VARCHAR(100) NULL,
            date_joined DATE NULL,
            status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            notes TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_name (last_name, first_name),
            INDEX idx_type (type)
        ) ENGINE=InnoDB");
        $st = $pdo->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)');
        $st->execute([$user, password_hash($pass, PASSWORD_DEFAULT)]);
        $done = true;
    }
}

page_header('Install');
?>
<div class="card narrow">
  <h1>Install</h1>
  <?php if ($done): ?>
    <p class="ok">Database and tables created. Admin account is ready.</p>
    <p><a class="btn" href="login.php">Go to login</a></p>
    <p class="hint">For safety, delete <code>install.php</code> from the server now.</p>
  <?php elseif ($already): ?>
    <p>The system is already installed. Delete <code>install.php</code> from the server.</p>
    <p><a class="btn" href="login.php">Go to login</a></p>
  <?php else: ?>
    <?php if ($msg): ?><p class="err"><?= e($msg) ?></p><?php endif; ?>
    <p>This creates the database <code><?= e(DB_NAME) ?></code>, its tables, and your admin account.</p>
    <form method="post">
      <label>Admin username <input name="username" required maxlength="50"></label>
      <label>Admin password (min 8 chars) <input type="password" name="password" required minlength="8"></label>
      <button class="btn" type="submit">Install</button>
    </form>
  <?php endif; ?>
</div>
<?php page_footer();
