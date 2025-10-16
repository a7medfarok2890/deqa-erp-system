<?php
// إيقاف عرض الأخطاء للمستخدمين في البيئة الإنتاجية، يفضل تفعيلها فقط في وضع التطوير
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

header('Content-Type: text/html; charset=utf-8');

echo "<h1>قائمة الملفات والمجلدات</h1>";

try {
    // تحديد المسار الجذر للموقع تلقائيًا
    // $_SERVER['DOCUMENT_ROOT'] هو المجلد الذي يتم تشغيل موقعك منه
    $rootPath = realpath($_SERVER['DOCUMENT_ROOT']);

    if (!$rootPath) {
        throw new Exception("لا يمكن تحديد المجلد الجذر للموقع.");
    }

    echo "<b>المسار المبدئي:</b> " . htmlspecialchars($rootPath) . "<hr>";

    // إنشاء مُكرِّر للمجلدات بشكل متداخل (Recursive)
    // FilesystemIterator::SKIP_DOTS لتجاهل '.' و '..'
    $directoryIterator = new RecursiveDirectoryIterator($rootPath, FilesystemIterator::SKIP_DOTS);
    
    // إنشاء مُكرِّر لعرض كل العناصر داخل المجلدات المتداخلة
    $iterator = new RecursiveIteratorIterator(
        $directoryIterator,
        RecursiveIteratorIterator::SELF_FIRST // عرض المجلد الأب أولاً ثم محتوياته
    );

    // حلقة لعرض كل عنصر (ملف أو مجلد)
    foreach ($iterator as $item) {
        // طباعة المسار الكامل للعنصر
        echo htmlspecialchars($item->getPathname()) . "<br>";
    }

} catch (Exception $e) {
    // التعامل مع أي أخطاء قد تحدث (مثل مشاكل الصلاحيات)
    echo "<p style='color: red;'><strong>خطأ:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
}

?>