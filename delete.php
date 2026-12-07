<?php
require __DIR__ . '/config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
csrf_check();

$st = db()->prepare('DELETE FROM people WHERE id = ?');
$st->execute([(int)($_POST['id'] ?? 0)]);
header('Location: index.php');
