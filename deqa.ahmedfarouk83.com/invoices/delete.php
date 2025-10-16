<?php
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../lib/auth.php';

// حماية الصفحة
if (!is_logged_in()) {
    header('Location: /auth/login.php');
    exit();
}

// التأكد من وجود ID صحيح في الرابط
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: /invoices/list.php?status=error");
    exit();
}
$invoice_id = $_GET['id'];

$pdo->beginTransaction();
try {
    // 1. حذف قيود اليومية المرتبطة بالفاتورة
    // نحصل أولاً على entry_id
    $stmt = $pdo->prepare("SELECT id FROM journal_entries WHERE source = 'invoice' AND source_id = ?");
    $stmt->execute([$invoice_id]);
    $journal_entry = $stmt->fetch();

    if ($journal_entry) {
        $entry_id = $journal_entry['id'];
        // الحذف من journal_lines سيتم تلقائيًا بسبب علاقة ON DELETE CASCADE
        $stmt_delete_je = $pdo->prepare("DELETE FROM journal_entries WHERE id = ?");
        $stmt_delete_je->execute([$entry_id]);
    }

    // 2. حذف الفاتورة نفسها (بنودها ستحذف تلقائيًا بسبب ON DELETE CASCADE)
    $stmt_delete_inv = $pdo->prepare("DELETE FROM invoices WHERE id = ?");
    $stmt_delete_inv->execute([$invoice_id]);

    $pdo->commit();
    
    // إعادة التوجيه إلى قائمة الفواتير بعد الحذف
    header("Location: /invoices/list.php?status=deleted");
    exit();

} catch (Exception $e) {
    $pdo->rollBack();
    die("حدث خطأ أثناء الحذف: " . $e->getMessage());
}
?>