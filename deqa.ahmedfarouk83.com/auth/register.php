<?php
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../lib/auth.php';
if (is_logged_in()) { header('Location: /index.php'); exit(); }

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = $_POST['full_name'] ?? '';
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    // التحقق من المدخلات
    if (empty($full_name) || empty($username) || empty($email) || empty($password)) {
        $error_message = 'يرجى ملء جميع الحقول.';
    } elseif ($password !== $password_confirm) {
        $error_message = 'كلمتا المرور غير متطابقتين.';
    } else {
        // التحقق من أن اسم المستخدم أو البريد الإلكتروني غير مكرر
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $error_message = 'اسم المستخدم أو البريد الإلكتروني مسجل بالفعل.';
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            // إضافة المستخدم الجديد مع الحقول الجديدة
            $stmt = $pdo->prepare("INSERT INTO users (branch_id, full_name, username, email, password_hash, role) VALUES (1, ?, ?, ?, ?, 'service_advisor')");
            if ($stmt->execute([$full_name, $username, $email, $password_hash])) {
                $success_message = 'تم تسجيل حسابك بنجاح! يمكنك الآن تسجيل الدخول.';
            } else {
                $error_message = 'حدث خطأ أثناء تسجيل الحساب.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل مستخدم جديد</title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
    <header class="navbar"><div class="brand">DEQA<span class="dot">.</span>ERP</div></header>
    <main class="container">
        <div class="login-container">
            <h2>تسجيل مستخدم جديد</h2>
            <hr class="rule-red mb-3">
            
            <?php if (!empty($success_message)): ?>
                <div class="alert success"><?php echo $success_message; ?></div>
                <a href="/auth/login.php" class="btn w-100">الذهاب لصفحة الدخول</a>
            <?php else: ?>
                <form action="register.php" method="POST" novalidate>
                    <?php if (!empty($error_message)): ?>
                        <div class="alert danger"><?php echo htmlspecialchars($error_message); ?></div>
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label for="full_name">الاسم الكامل:</label>
                        <input type="text" id="full_name" name="full_name" class="input" required>
                    </div>
                    <div class="form-group">
                        <label for="username">اسم المستخدم (للدخول):</label>
                        <input type="text" id="username" name="username" class="input" required>
                    </div>
                    <div class="form-group">
                        <label for="email">البريد الإلكتروني:</label>
                        <input type="email" id="email" name="email" class="input" required>
                    </div>
                    <div class="form-group">
                        <label for="password">كلمة المرور:</label>
                        <input type="password" id="password" name="password" class="input" required>
                    </div>
                    <div class="form-group">
                        <label for="password_confirm">تأكيد كلمة المرور:</label>
                        <input type="password" id="password_confirm" name="password_confirm" class="input" required>
                    </div>
                    <button type="submit" class="btn btn-lg w-100 mt-2">تسجيل</button>
                    <div class="login-links">
                        <a href="/auth/login.php">لديك حساب بالفعل؟ تسجيل الدخول</a>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </main>
    <footer class="footer mt-3"><p>&copy; <?php echo date('Y'); ?> نظام إدارة الكراج. جميع الحقوق محفوظة.</p></footer>
<style>.login-links { text-align: center; display: block; margin-top: 1rem; font-size: 0.9rem; }</style>
</body>
</html>