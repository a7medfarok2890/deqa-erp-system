<?php
require_once __DIR__ . '/../config/connect.php';
// ملاحظة: لا نستخدم header.php هنا لأنه مخصص للصفحات التي تتطلب تسجيل الدخول
$page_title = 'نسيت كلمة السر';

$message = '';
$is_success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    if (!empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND is_active = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            $token = bin2hex(random_bytes(32));
            $token_hash = hash('sha256', $token);
            $expires_at = date('Y-m-d H:i:s', time() + 3600); // صالح لساعة

            $stmt = $pdo->prepare("INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)");
            $stmt->execute([$user['id'], $token_hash, $expires_at]);

            $reset_link = "http://" . $_SERVER['HTTP_HOST'] . "/auth/reset.php?token=" . $token;
            
            // !! هام: يجب إعداد خاصية إرسال البريد الإلكتروني على الخادم لكي تعمل هذه الميزة !!
            // mail($email, "إعادة تعيين كلمة المرور", "اضغط على الرابط: " . $reset_link);
            
            $is_success = true;
            // السطر التالي لغرض الاختبار فقط ويجب حذفه لاحقًا
            $message = "تم إرسال رابط إعادة التعيين. (للتجربة: <a href='{$reset_link}'>اضغط هنا</a>)";
        } else {
            $is_success = true;
            $message = "إذا كان هذا البريد الإلكتروني مسجلاً، فسيتم إرسال رابط إليه.";
        }
    } else {
        $message = "يرجى إدخال بريد إلكتروني صالح.";
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
    <header class="navbar">
        <div class="brand">DEQA<span class="dot">.</span>ERP</div>
    </header>
    <main class="container">
        <div class="login-container">
            <h2>استعادة كلمة المرور</h2>
            <hr class="rule-red mb-3">

            <?php if (!empty($message)): ?>
                <div class="alert <?php echo $is_success ? 'success' : 'danger'; ?>"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <?php if (!$is_success): ?>
            <form action="forgot.php" method="POST">
                <p class="text-muted">أدخل بريدك الإلكتروني وسنرسل لك رابطًا لإعادة تعيين كلمة المرور.</p>
                <div class="form-group">
                    <label for="email">البريد الإلكتروني:</label>
                    <input type="email" name="email" id="email" class="input" required>
                </div>
                <button type="submit" class="btn w-100 mt-2">إرسال رابط إعادة التعيين</button>
            </form>
            <?php endif; ?>

            <div class="login-links" style="text-align: center; display: block;">
                <a href="/auth/login.php">العودة لتسجيل الدخول</a>
            </div>
        </div>
    </main>
    <footer class="footer mt-3">
        <p>&copy; <?php echo date('Y'); ?> نظام إدارة الكراج. جميع الحقوق محفوظة.</p>
    </footer>
</body>
</html>