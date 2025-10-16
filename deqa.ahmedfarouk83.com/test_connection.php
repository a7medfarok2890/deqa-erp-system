<?php
// تفعيل عرض جميع الأخطاء لهذا الاختبار فقط
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>بدء اختبار الاتصال بقاعدة البيانات...</h1>";

try {
    echo "الخطوة 1: محاولة تضمين ملف الاتصال 'config/connect.php' ...<br>";
    
    // تضمين ملف الاتصال الخاص بك
    require_once __DIR__ . '/config/connect.php';
    
    echo "<p style='color:green;'><b>نجاح:</b> تم تضمين ملف 'config/connect.php' بنجاح.</p>";
    
    // اختبار وجود متغير الاتصال
    echo "الخطوة 2: التحقق من وجود متغير الاتصال \$pdo ...<br>";
    if (isset($pdo) && $pdo instanceof PDO) {
        echo "<p style='color:green;'><b>نجاح:</b> متغير الاتصال \$pdo موجود وهو من النوع الصحيح.</p>";
        echo "<h2>الاختبار اكتمل بنجاح. الاتصال الأساسي سليم.</h2>";
    } else {
        echo "<p style='color:red;'><b>خطأ فادح:</b> متغير الاتصال \$pdo غير موجود أو ليس من نوع PDO. يرجى مراجعة ملف 'config/connect.php'.</p>";
    }

} catch (Exception $e) {
    echo "<p style='color:red;'><b>حدث خطأ فادح أوقف البرنامج:</b><br>";
    echo "الرسالة: " . $e->getMessage() . "<br>";
    echo "الملف: " . $e->getFile() . "<br>";
    echo "السطر: " . $e->getLine() . "</p>";
}
?>