<?php
/**
 * ملف إعدادات الاتصال بقاعدة البيانات
 */

// --- معلومات الاتصال --- //
$db_host = 'localhost';
$db_name = 'ahmedfarouk83_deqa';
$db_user = 'ahmedfarouk83_deqa';
$db_pass = 'Salman@289'; // !! لا تنس وضع كلمة المرور هنا !!

// --- إعدادات إضافية --- //
$charset = 'utf8mb4';

// --- إنشاء الاتصال (DSN) --- //
$dsn = "mysql:host=$db_host;dbname=$db_name;charset=$charset";

// --- خيارات الاتصال --- //
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

// --- محاولة الاتصال --- //
try {
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);
} catch (\PDOException $e) {
    // إيقاف البرنامج وعرض الخطأ في حال فشل الاتصال
    throw new \PDOException($e->getMessage(), (int)$e->getCode());
}