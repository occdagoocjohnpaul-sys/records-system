<?php
// ---- Database settings: edit these to match your server ----
const DB_HOST = 'localhost';
const DB_NAME = 'records_db';
const DB_USER = 'root';
const DB_PASS = '';

// Set to false to turn off the Create Account page
const ALLOW_REGISTRATION = true;

// Which stylesheet to use: 'style.css' (simple) or 'style-modern.css' (modern design)
const THEME = 'style-modern.css';

session_start();

function db(bool $withDb = true): PDO {
    $dsn = 'mysql:host=' . DB_HOST . ($withDb ? ';dbname=' . DB_NAME : '') . ';charset=utf8mb4';
    return new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function e($s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function require_login(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Invalid or expired form. Go back and try again.');
    }
}

function page_header(string $title): void { ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> – Records System</title>
<link rel="stylesheet" href="<?= e(THEME) ?>">
</head>
<body>
<header class="top">
  <a class="brand" href="index.php">Records System</a>
  <?php if (!empty($_SESSION['user_id'])): ?>
  <nav>
    <span class="who"><?= e($_SESSION['username'] ?? '') ?></span>
    <a href="logout.php">Log out</a>
  </nav>
  <?php endif; ?>
</header>
<main>
<?php }

function page_footer(): void { ?>
</main>
</body>
</html>
<?php }
