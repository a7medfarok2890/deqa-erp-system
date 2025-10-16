<?php
// 1. تضمين الملفات الأساسية وبدء الجلسة
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../lib/auth.php';

// 2. حماية الصفحة: التأكد من أن المستخدم قد سجل دخوله
if (!is_logged_in()) {
    header('Location: /auth/login.php');
    exit();
}

// 3. التحقق من وصول رقم القيد (ID)
if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    // إذا لم يتم إرسال ID أو كان غير صحيح، أعده إلى صفحة القائمة
    header('Location: /journals/list.php?error=invalid_id');
    exit();
}

$entry_id = (int)$_GET['id'];

try {
    // 4. التأكد من أن القيد موجود وأنه "يدوي" قبل الحذف
    $stmt = $pdo->prepare("SELECT source FROM journal_entries WHERE id = ?");
    $stmt->execute([$entry_id]);
    $entry = $stmt->fetch();

    if (!$entry) {
        // القيد غير موجود
        header('Location: /journals/list.php?error=not_found');
        exit();
    }

    if ($entry['source'] !== 'manual') {
        // لا يمكن حذف القيود التلقائية
        header('Location: /journals/list.php?error=cannot_delete_auto_entry');
        exit();
    }

    // 5. تنفيذ الحذف (سيتم حذف التفاصيل تلقائيًا بسبب ON DELETE CASCADE)
    $delete_stmt = $pdo->prepare("DELETE FROM journal_entries WHERE id = ?");
    $delete_stmt->execute([$entry_id]);

    // 6. إعادة التوجيه إلى صفحة القائمة مع رسالة نجاح
    header('Location: /journals/list.php?status=deleted_ok');
    exit();

} catch (PDOException $e) {
    // في حال حدوث أي خطأ، أعد التوجيه مع رسالة خطأ عامة
    // في بيئة الإنتاج، يجب تسجيل الخطأ $e->getMessage() في ملف log
    header('Location: /journals/list.php?error=delete_failed');
    exit();
}