<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/guard.php';
require_once __DIR__.'/../lib/csrf.php';

function has_col(mysqli $conn, string $tbl, string $col): bool {
    $tbl=$conn->real_escape_string($tbl); $col=$conn->real_escape_string($col);
    $rs=$conn->query("SHOW COLUMNS FROM `$tbl` LIKE '$col'");
    return $rs && $rs->num_rows>0;
}
$HAS_SOFT_DELETE = has_col($conn,'accounts','deleted_at');

csrf_validate_or_die();

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) { exit('id غير صالح'); }

// منع الحذف عند وجود أبناء
$st=$conn->prepare("SELECT COUNT(*) FROM accounts WHERE parent_id=? ".($HAS_SOFT_DELETE?"AND deleted_at IS NULL":''));
$st->bind_param('i',$id); $st->execute();
$cnt=(int)$st->get_result()->fetch_row()[0];
if($cnt>0){ exit('لا يمكن الحذف لوجود حسابات فرعية'); }

if($HAS_SOFT_DELETE){
    $st=$conn->prepare("UPDATE accounts SET deleted_at=NOW() WHERE id=?");
    $st->bind_param('i',$id);
} else {
    $st=$conn->prepare("DELETE FROM accounts WHERE id=?");
    $st->bind_param('i',$id);
}
$st->execute();

header('Location: /accounts/tree.php');
exit;
