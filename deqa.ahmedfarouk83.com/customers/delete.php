<?php
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../lib/auth.php';

if (!is_logged_in()) {
    header('Location: /auth/login.php');
    exit();
}

if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    header('Location: /customers/list.php?error=invalid_id');
    exit();
}
$customer_id = (int)$_GET['id'];

try {
    // التحقق مما إذا كان العميل مرتبطًا بأي فواتير
    $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM invoices WHERE customer_id = ?");
    $check_stmt->execute([$customer_id]);
    if ($check_stmt->fetchColumn() > 0) {
        header('Location: /customers/list.php?error=has_invoices');
        exit();
    }

    // جلب account_id لحذفه أيضًا
    $stmt_get_acc = $pdo->prepare("SELECT account_id FROM customers WHERE id = ?");
    $stmt_get_acc->execute([$customer_id]);
    $account_id = $stmt_get_acc->fetchColumn();

    $pdo->beginTransaction();

    // حذف العميل
    $delete_customer_stmt = $pdo->prepare("DELETE FROM customers WHERE id = ?");
    $delete_customer_stmt->execute([$customer_id]);

    // حذف الحساب المرتبط بالعميل
    if ($account_id) {
        $delete_account_stmt = $pdo->prepare("DELETE FROM accounts WHERE id = ?");
        $delete_account_stmt->execute([$account_id]);
    }

    $pdo->commit();

    // إعادة التوجيه مع رسالة نجاح
    header('Location: /customers/list.php?status=deleted_ok');
    exit();

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header('Location: /customers/list.php?error=delete_failed');
    exit();
}