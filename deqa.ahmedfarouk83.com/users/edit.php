<?php
$page_title = 'تعديل المستخدم';
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../templates/header.php';

// حماية الصفحة للمدراء فقط
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin' || !isset($_GET['id'])) {
    die("وصول مرفوض.");
}
$user_id = $_GET['id'];

// جلب بيانات المستخدم للتعديل
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) { die("المستخدم غير موجود."); }

// جلب الأدوار لعرضها في القائمة
$roles = $pdo->query("SELECT name FROM roles ORDER BY name ASC")->fetchAll(PDO::FETCH_COLUMN);

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ... منطق حفظ التعديلات
    $full_name = $_POST['full_name'];
    $username = $_POST['username'];
    $email = $_POST['email'];
    $role = $_POST['role'];
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // بناء الاستعلام
    $query = "UPDATE users SET full_name = ?, username = ?, email = ?, role = ?, is_active = ?";
    $params = [$full_name, $username, $email, $role, $is_active];
    
    // تحديث كلمة المرور فقط إذا تم إدخالها
    if (!empty($_POST['password'])) {
        $query .= ", password_hash = ?";
        $params[] = password_hash($_POST['password'], PASSWORD_DEFAULT);
    }
    
    $query .= " WHERE id = ?";
    $params[] = $user_id;

    $stmt_update = $pdo->prepare($query);
    if ($stmt_update->execute($params)) {
        $success_message = "تم تحديث بيانات المستخدم بنجاح.";
        // إعادة جلب البيانات المحدثة
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
    } else {
        $error_message = "حدث خطأ أثناء التحديث.";
    }
}
?>

<div class="toolbar">
    <h2>تعديل بيانات: <?php echo htmlspecialchars($user['full_name']); ?></h2>
    <div class="spacer"></div>
    <a href="/users/list.php" class="btn btn-outline">&larr; العودة للقائمة</a>
</div>

<div class="card">
    <form action="edit.php?id=<?php echo $user_id; ?>" method="POST">
        <?php if ($success_message): ?><div class="alert success"><?php echo $success_message; ?></div><?php endif; ?>
        <?php if ($error_message): ?><div class="alert danger"><?php echo $error_message; ?></div><?php endif; ?>

        <div class="form-row">
            <div class="form-group"><label>الاسم الكامل</label><input type="text" name="full_name" class="input" value="<?php echo htmlspecialchars($user['full_name']); ?>"></div>
            <div class="form-group"><label>اسم المستخدم</label><input type="text" name="username" class="input" value="<?php echo htmlspecialchars($user['username']); ?>"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>البريد الإلكتروني</label><input type="email" name="email" class="input" value="<?php echo htmlspecialchars($user['email']); ?>"></div>
            <div class="form-group">
                <label>الدور (الوظيفة)</label>
                <select name="role" class="input">
                    <?php foreach ($roles as $role_name): ?>
                        <option value="<?php echo $role_name; ?>" <?php if($user['role'] == $role_name) echo 'selected'; ?>>
                            <?php echo ucfirst($role_name); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label>كلمة المرور الجديدة (اتركه فارغًا لعدم التغيير)</label>
            <input type="password" name="password" class="input">
        </div>
        <div class="form-group">
            <label><input type="checkbox" name="is_active" value="1" <?php if ($user['is_active']) echo 'checked'; ?>> الحساب نشط</label>
        </div>
        <hr>
        <button type="submit" class="btn">حفظ التعديلات</button>
    </form>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>