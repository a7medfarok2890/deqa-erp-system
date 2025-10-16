<?php
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../lib/auth.php';

if (is_logged_in()) {
    header('Location: /index.php');
    exit();
}

$error_message = '';
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = $_POST['identifier'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($identifier) || empty($password)) {
        $error_message = 'Please fill in all fields.';
    } else {
        if (attempt_login($pdo, $identifier, $password)) {
            // -- New: Redirect to the user's default page --
            $redirect_url = get_user_default_page();
            header("Location: " . $redirect_url);
            exit();
        } else {
            $error_message = 'Incorrect username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - نظام إدارة الكراج</title>
    <link rel="stylesheet" href="/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    <header class="navbar">
        <div class="brand">DEQA<span class="dot">.</span>ERP</div>
    </header>
    <main class="container">
        <div class="login-container">
            <h2>تسجيل الدخول للنظام</h2>
            <hr class="rule-red mb-3">
            <form action="login.php" method="POST" novalidate>
                <?php if (!empty($error_message)): ?>
                    <div class="alert danger"><?php echo htmlspecialchars($error_message); ?></div>
                <?php endif; ?>
                <div class="form-group">
                    <label for="identifier">البريد الإلكتروني أو اسم المستخدم:</label>
                    <input type="text" id="identifier" name="identifier" class="input" value="<?php echo htmlspecialchars($identifier); ?>" required>
                </div>
                <div class="form-group">
                    <label for="password">كلمة المرور:</label>
                    <div class="input-group">
                        <input type="password" id="password" name="password" class="input" required>
                        <span class="append" id="toggle-password" style="cursor: pointer;">
                            <i class="fa fa-eye" aria-hidden="true"></i>
                        </span>
                    </div>
                </div>
                <button type="submit" class="btn btn-lg w-100 mt-2">دخــول</button>
                <div class="login-links">
                    <a href="/auth/forgot.php">نسيت كلمة السر؟</a>
                    <a href="/auth/register.php">تسجيل مستخدم جديد</a>
                </div>
            </form>
        </div>
    </main>
    <footer class="footer mt-3">
        <p>&copy; <?php echo date('Y'); ?> نظام إدارة الكراج. جميع الحقوق محفوظة.</p>
    </footer>

<style>
.login-links { display: flex; justify-content: space-between; margin-top: 1rem; font-size: 0.9rem; }
.input-group > .input { border-radius: 0 var(--radius-sm) var(--radius-sm) 0; }
.input-group > .append { border-radius: var(--radius-sm) 0 0 var(--radius-sm); }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const togglePassword = document.getElementById('toggle-password');
    if (togglePassword) {
        togglePassword.addEventListener('click', function () {
            const password = document.getElementById('password');
            const icon = this.querySelector('i');
            if (password && icon) {
                const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
                password.setAttribute('type', type);
                icon.classList.toggle('fa-eye');
                icon.classList.toggle('fa-eye-slash');
            }
        });
    }
});
</script>
</body>
</html>