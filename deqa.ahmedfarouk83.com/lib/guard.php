<?php
declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) {
  ini_set('session.use_strict_mode','1');
  ini_set('session.cookie_httponly','1');
  ini_set('session.cookie_samesite','Strict');
  session_start();
}
require_once __DIR__ . '/../config/connect.php';
if (empty($_SESSION['user_id'])) { header('Location: /auth/login.php'); exit; }
// بدلاً من h(string $s): string
function h($s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

ini_set('display_errors','1');
error_reporting(E_ALL);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
