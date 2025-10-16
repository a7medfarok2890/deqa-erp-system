<?php
$page_title = 'إضافة مستخدم جديد';
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../templates/header.php';

// --- حماية الصفحة: فقط المدير يستطيع الوصول ---
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    echo '<div class="container"><div class="alert danger">وصول مرفوض. هذه الصفحة متاحة للمدراء فقط.</div></div>';
    require_once __DIR__ . '/../templates/footer.php';
    exit();
}

// جلب جميع الأدوار المتاحة لعرضها في القائمة المنسدلة
$roles = $pdo->query("SELECT name FROM roles ORDER BY name ASC")->fetchAll(PDO::FETCH_COLUMN);

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = $_POST['full_name'] ?? '';
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    // التحقق من المدخلات
    if (empty($full_name) || empty($username) || empty($email) || empty($password) || empty($role)) {
        $error_message = 'يرجى ملء جميع الحقول.';
    } else {
        // التحقق من أن اسم المستخدم أو البريد الإلكتروني غير مكرر
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $error_message = 'اسم المستخدم أو البريد الإلكتروني مسجل بالفعل.';
        } else {
            // تشفير كلمة المرور للأمان
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            // إضافة المستخدم الجديد مع الدور الذي تم اختياره
            $stmt = $pdo->prepare("INSERT INTO users (branch_id, full_name, username, email, password_hash, role) VALUES (1, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$full_name, $username, $email, $password_hash, $role])) {
                $success_message = 'تم إنشاء المستخدم بنجاح!';
            } else {
                $error_message = 'حدث خطأ أثناء إنشاء المستخدم.';
            }
        }
    }
}
?>

<div class="toolbar">
    <h2>إضافة مستخدم جديد</h2>
    <div class="spacer"></div>
    <a href="/users/list.php" class="btn btn-outline">&larr; العودة لقائمة المستخدمين</a>
</div>

<div class="card">
    <form action="add.php" method="POST">
        <?php if ($success_message): ?><div class="alert success"><?php echo $success_message; ?></div><?php endif; ?>
        <?php if ($error_message): ?><div class="alert danger"><?php echo $error_message; ?></div><?php endif; ?>

        <div class="form-row">
            <div class="form-group">
                <label for="full_name">الاسم الكامل</label>
                <input type="text" name="full_name" id="full_name" class="input" required>
            </div>
            <div class="form-group">
                <label for="username">اسم المستخدم (للدخول)</label>
                <input type="text" name="username" id="username" class="input" required>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="email">البريد الإلكتروني</label>
                <input type="email" name="email" id="email" class="input" required>
            </div>
             <div class="form-group">
                <label for="role">الدور (الصلاحية)</label>
                <select name="role" id="role" class="input" required>
                    <option value="">-- اختر دورًا --</option>
                    <?php foreach ($roles as $role_name): ?>
                        <option value="<?php echo htmlspecialchars($role_name); ?>"><?php echo htmlspecialchars(ucfirst($role_name)); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
         <div class="form-group">
            <label for="password">كلمة المرور</label>
            <input type="password" name="password" id="password" class="input" required>
        </div>

        <hr class="hr">
        <button type="submit" class="btn">حفظ المستخدم</button>
    </form>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>