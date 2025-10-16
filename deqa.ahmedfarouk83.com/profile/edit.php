<?php
$page_title = 'تعديل الملف الشخصي';
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../templates/header.php'; // يتضمن التحقق من تسجيل الدخول

$user_id = $_SESSION['user_id'];
$error_message = '';
$success_message = '';

// جلب بيانات المستخدم الحالية لعرضها
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // استقبال البيانات من النموذج
    $full_name = $_POST['full_name'];
    $username = $_POST['username'];
    $email = $_POST['email'];
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_new_password = $_POST['confirm_new_password'];

    // 1. التحقق من كلمة المرور الحالية
    if (!password_verify($current_password, $user['password_hash'])) {
        $error_message = 'كلمة المرور الحالية التي أدخلتها غير صحيحة.';
    } else {
        // 2. التحقق من تكرار اسم المستخدم أو الإيميل
        $stmt_check = $pdo->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
        $stmt_check->execute([$username, $email, $user_id]);
        if ($stmt_check->fetch()) {
            $error_message = 'اسم المستخدم أو البريد الإلكتروني محجوز لمستخدم آخر.';
        } else {
            // 3. بناء استعلام التحديث
            $query = "UPDATE users SET full_name = :full_name, username = :username, email = :email";
            $params = [
                ':full_name' => $full_name,
                ':username' => $username,
                ':email' => $email,
                ':id' => $user_id
            ];

            // 4. التحقق إذا كان هناك كلمة سر جديدة
            if (!empty($new_password)) {
                if ($new_password !== $confirm_new_password) {
                    $error_message = 'كلمتا المرور الجديدتان غير متطابقتين.';
                } elseif (strlen($new_password) < 6) {
                    $error_message = 'يجب أن تكون كلمة المرور الجديدة 6 أحرف على الأقل.';
                } else {
                    $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $query .= ", password_hash = :password_hash";
                    $params[':password_hash'] = $new_password_hash;
                }
            }
            
            // 5. تنفيذ التحديث إذا لم يكن هناك أخطاء
            if (empty($error_message)) {
                $query .= " WHERE id = :id";
                $stmt_update = $pdo->prepare($query);
                $stmt_update->execute($params);

                // تحديث اسم المستخدم في الجلسة إذا تغير
                $_SESSION['user_name'] = $full_name;
                $success_message = 'تم تحديث بياناتك بنجاح!';
                // إعادة جلب البيانات المحدثة لعرضها في النموذج
                $stmt->execute([$user_id]);
                $user = $stmt->fetch();
            }
        }
    }
}
?>

<div class="toolbar">
    <h2>تعديل الملف الشخصي</h2>
</div>

<div class="card">
    <form action="edit.php" method="POST">
        <?php if ($success_message): ?><div class="alert success"><?php echo $success_message; ?></div><?php endif; ?>
        <?php if ($error_message): ?><div class="alert danger"><?php echo $error_message; ?></div><?php endif; ?>

        <h3 class="card-title">معلومات الملف الشخصي</h3>
        <div class="form-row">
            <div class="form-group">
                <label for="full_name">الاسم الكامل</label>
                <input type="text" id="full_name" name="full_name" class="input" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
            </div>
            <div class="form-group">
                <label for="username">اسم المستخدم</label>
                <input type="text" id="username" name="username" class="input" value="<?php echo htmlspecialchars($user['username']); ?>" required>
            </div>
        </div>
        <div class="form-group">
            <label for="email">البريد الإلكتروني</label>
            <input type="email" id="email" name="email" class="input" value="<?php echo htmlspecialchars($user['email']); ?>" required>
        </div>

        <hr class="hr">

        <h3 class="card-title">تغيير كلمة المرور (اتركه فارغًا إذا لم ترغب في التغيير)</h3>
        <div class="form-row">
            <div class="form-group">
                <label for="new_password">كلمة المرور الجديدة</label>
                <input type="password" id="new_password" name="new_password" class="input">
            </div>
            <div class="form-group">
                <label for="confirm_new_password">تأكيد كلمة المرور الجديدة</label>
                <input type="password" id="confirm_new_password" name="confirm_new_password" class="input">
            </div>
        </div>
        
        <hr class="rule-red">

        <div class="form-group mt-3">
            <label for="current_password">كلمة المرور الحالية (إلزامية لحفظ أي تغييرات)</label>
            <input type="password" id="current_password" name="current_password" class="input" required>
        </div>
        
        <button type="submit" class="btn btn-lg">حفظ التغييرات</button>
    </form>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>