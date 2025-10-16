<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/guard.php';
require_once __DIR__.'/../lib/crud.php';
require_once __DIR__.'/../lib/csrf.php';

if ($_SERVER['REQUEST_METHOD']!=='POST') die('method');
if (!csrf_validate($_POST['csrf'] ?? '')) die('CSRF');
$id = max(1,(int)($_POST['id'] ?? 0));

crud_soft_delete($conn,'users',$id);
header('Location: /users/list.php?del=1');
