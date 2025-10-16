<?php
require_once __DIR__ . '/../lib/auth.php';

// --- الشرط الجديد ---
// التحقق إذا كان المستخدم مسجل دخوله، وإذا كان دوره إما "مشرف" أو "مدير"
if (!is_logged_in() || !in_array($_SESSION['user_role'], ['service_advisor', 'admin'])) {
    // إذا لم يكن كذلك، يتم إخراجه
    logout();
    exit();
}
// --------------------
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) : 'لوحة تحكم المشرف'; ?></title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
    <header class="navbar">
        <div class="brand">DEQA ERP - Supervisor</div>
        <nav>
            <span class="text-white me-3">أهلاً بك، <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
            <a href="/auth/logout.php" class="btn btn-outline btn-sm">تسجيل الخروج</a>
        </nav>
    </header>
    <main class="container">