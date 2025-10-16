<?php
require_once __DIR__ . '/../lib/auth.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) . ' - ' : ''; ?>DEQA ERP</title>
    <link rel="stylesheet" href="/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>

<div id="app-container">
    <nav class="sidebar" id="sidebar-nav">
        <div class="sidebar-header">
            <h3><?php echo isset($_SESSION['user_name']) ? htmlspecialchars($_SESSION['user_name']) : 'القائمة'; ?></h3>
        </div>
        <ul class="sidebar-menu">
            <li><a href="/index.php"><i class="fas fa-tachometer-alt fa-fw"></i> لوحة التحكم</a></li>
            <li><a href="/supervisor_dashboard.php"><i class="fas fa-car fa-fw"></i> حركة الصيانة</a></li>
            <hr>
            <li><span class="menu-title">المحاسبة</span></li>
            <li><a href="/invoices/list.php"><i class="fas fa-file-invoice fa-fw"></i> الفواتير</a></li>
            <li><a href="/receipts/list.php"><i class="fas fa-hand-holding-usd fa-fw"></i> سندات القبض</a></li>
            <li><a href="/expenses/list.php"><i class="fas fa-money-bill-wave fa-fw"></i> سندات الصرف</a></li>
            <li><a href="/journals/list.php"><i class="fas fa-book fa-fw"></i> القيود اليومية</a></li>
            <hr>
            <li><span class="menu-title">البيانات الأساسية</span></li>
            <li><a href="/customers/list.php"><i class="fas fa-users fa-fw"></i> العملاء</a></li>
            <li><a href="/vendors/list.php"><i class="fas fa-truck fa-fw"></i> الموردين</a></li>
            <li><a href="/accounts/list.php"><i class="fas fa-sitemap fa-fw"></i> شجرة الحسابات</a></li>
            <hr>
            <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                <li><span class="menu-title">الإعدادات</span></li>
                <li><a href="/users/list.php"><i class="fas fa-user-cog fa-fw"></i> المستخدمين</a></li>
                <li><a href="/users/roles.php"><i class="fas fa-user-shield fa-fw"></i> الصلاحيات</a></li>
                <li><a href="/settings/index.php"><i class="fas fa-cogs fa-fw"></i> إعدادات النظام</a></li>
                <hr>
            <?php endif; ?>
            <li><a href="/auth/logout.php"><i class="fas fa-sign-out-alt fa-fw"></i> تسجيل الخروج</a></li>
        </ul>
    </nav>

    <div id="main-content-wrapper">
       <header class="main-header">
    <button class="sidebar-toggle" id="sidebar-toggle-btn" title="فتح/إغلاق القائمة">
        <span></span><span></span><span></span><span></span>
    </button>
    <a href="/index.php" class="brand">DEQA<span class="dot">.</span>ERP</a>
</header>
        <main class="content-area">