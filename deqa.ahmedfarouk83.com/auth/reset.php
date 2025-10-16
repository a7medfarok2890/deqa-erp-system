<?php
require_once __DIR__ . '/../config/connect.php';

$token = $_GET['token'] ?? '';
$error_message = '';
$success_message = '';
$token_is_valid = false;

if (empty($token)) {
    $error_message = "التوكن غير موجود أو غير صالح.";
} else {
    $token_hash = hash('sha256', $token);
    
    // البحث عن التوكن في قاعدة البيانات
    $stmt = $pdo->prepare("SELECT * FROM password_resets WHERE token_hash = ? AND is_used = 0 AND expires_at > NOW()");
    $stmt->execute([$token_hash]);
    $reset_request = $stmt->fetch();

    if ($reset_request) {
        $token_is_valid = true;
        $user_id = $reset_request['user_id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $password = $_POST['password'] ?? '';
            $password_confirm = $_POST['password_confirm'] ?? '';

            if ($password !== $password_confirm) {
                $error_message = 'كلمتا المرور غير متطابقتين.';
            } elseif (strlen($password) < 6) {
                $error_message = 'يجب أن تكون كلمة المرور 6 أحرف على الأقل.';
            } else {
                // تحديث كلمة المرور للمستخدم
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $stmt->execute([$password_hash, $user_id]);

                // تعطيل التوكن لمنع إعادة استخدامه
                $stmt = $pdo->prepare("UPDATE password_resets SET is_used = 1 WHERE id = ?");
                $stmt->execute([$reset_request['id']]);

                $success_message = "تم تغيير كلمة المرور بنجاح. يمكنك الآن تسجيل الدخول بكلمة السر الجديدة.";
                $token_is_valid = false; // لإخفاء النموذج بعد النجاح
            }
        }
    } else {
        $error_message = "رابط إعادة التعيين غير صالح أو انتهت صلاحيته.";
    }
}

$page_title = 'إعادة تعيين كلمة المرور';
require_once __DIR__ . '/../templates/header.php';
?>

<div class="container">
    <div class="login-container">
        <h2>تعيين كلمة سر جديدة</h2>
        <hr class="rule-red mb-3">

        <?php if (!empty($success_message)): ?>
            <div class="alert success"><?php echo $success_message; ?></div>
            <a href="/auth/login.php" class="btn w-100">الذهاب لصفحة الدخول</a>
        <?php elseif (!empty($error_message)): ?>
            <div class="alert danger"><?php echo $error_message; ?></div>
            <a href="/auth/forgot.php" class="btn w-100">طلب رابط جديد</a>
        <?php endif; ?>

        <?php if ($token_is_valid): ?>
        <form action="reset.php?token=<?php echo htmlspecialchars($token); ?>" method="POST">
            <div class="form-group">
                <label for="password">كلمة المرور الجديدة:</label>
                <input type="password" name="password" id="password" class="input" required>
            </div>
            <div class="form-group">
                <label for="password_confirm">تأكيد كلمة المرور الجديدة:</label>
                <input type="password" name="password_confirm" id="password_confirm" class="input" required>
            </div>
            <button type="submit" class="btn w-100 mt-2">حفظ كلمة المرور الجديدة</button>
        </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>