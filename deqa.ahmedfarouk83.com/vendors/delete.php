<?php
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../lib/auth.php';

// التأكد من أن المستخدم قد سجل دخوله
if (!is_logged_in()) {
    header('Location: /auth/login.php');
    exit();
}

// التحقق من وصول رقم المورد (ID)
if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    header('Location: /vendors/list.php?error=invalid_id');
    exit();
}
$vendor_id = (int)$_GET['id'];

try {
    // 1. التحقق مما إذا كان المورد مرتبطًا بأي مصروفات
    $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM expenses WHERE vendor_id = ?");
    $check_stmt->execute([$vendor_id]);
    $expense_count = $check_stmt->fetchColumn();

    if ($expense_count > 0) {
        // إذا كان هناك مصروفات، لا تسمح بالحذف وأعد التوجيه مع رسالة خطأ
        header('Location: /vendors/list.php?error=has_expenses');
        exit();
    }

    // 2. إذا لم يكن هناك مصروفات، قم بتنفيذ الحذف
    // ملاحظة: يجب أيضًا حذف الحساب المرتبط به في شجرة الحسابات
    $stmt_get_acc = $pdo->prepare("SELECT account_id FROM vendors WHERE id = ?");
    $stmt_get_acc->execute([$vendor_id]);
    $account_id = $stmt_get_acc->fetchColumn();

    $pdo->beginTransaction();

    // حذف المورد
    $delete_vendor_stmt = $pdo->prepare("DELETE FROM vendors WHERE id = ?");
    $delete_vendor_stmt->execute([$vendor_id]);

    // حذف الحساب المرتبط بالمورد (إذا كان موجودًا)
    if ($account_id) {
        $delete_account_stmt = $pdo->prepare("DELETE FROM accounts WHERE id = ?");
        $delete_account_stmt->execute([$account_id]);
    }

    $pdo->commit();

    // 3. إعادة التوجيه إلى صفحة القائمة مع رسالة نجاح
    header('Location: /vendors/list.php?status=deleted_ok');
    exit();

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // في حال حدوث أي خطأ آخر
    header('Location: /vendors/list.php?error=delete_failed');
    exit();
}