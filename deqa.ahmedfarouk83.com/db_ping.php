<?php
declare(strict_types=1);
ini_set('display_errors', '1'); error_reporting(E_ALL);
require_once __DIR__ . '/config/connect.php';
echo "OK PDO\n";
echo "DB: ", $pdo->query("SELECT DATABASE()")->fetchColumn(), "\n";
echo "Now: ", $pdo->query("SELECT NOW()")->fetchColumn(), "\n";
