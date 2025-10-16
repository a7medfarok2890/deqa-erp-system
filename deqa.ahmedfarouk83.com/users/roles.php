<?php
$page_title = 'إدارة الأدوار والصلاحيات';
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../templates/header.php';

// --- حماية الصفحة: يجب أن يكون المستخدم مديرًا (admin) للوصول ---
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    // عرض رسالة خطأ وإيقاف البرنامج إذا لم يكن المستخدم مديرًا
    echo '<div class="container"><div class="alert danger">وصول مرفوض. هذه الصفحة متاحة للمدراء فقط.</div></div>';
    require_once __DIR__ . '/../templates/footer.php';
    exit();
}

// --- منطق حفظ التغييرات عند إرسال النموذج ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $permissions_posted = $_POST['permissions'] ?? [];
    
    $pdo->beginTransaction();
    try {
        // 1. مسح جميع الصلاحيات القديمة للبدء من جديد
        $pdo->exec("TRUNCATE TABLE role_permissions");

        // 2. إضافة الصلاحيات الجديدة التي تم تحديدها في النموذج
        $stmt = $pdo->prepare("INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)");
        if (!empty($permissions_posted)) {
            foreach ($permissions_posted as $role_id => $permission_ids) {
                foreach ($permission_ids as $permission_id => $value) {
                    $stmt->execute([$role_id, $permission_id]);
                }
            }
        }
        $pdo->commit();
        // إعادة التوجيه لنفس الصفحة مع رسالة نجاح
        header("Location: roles.php?status=success");
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
        die("حدث خطأ أثناء حفظ الصلاحيات: " . $e->getMessage());
    }
}

// --- جلب البيانات اللازمة لعرضها في الجدول ---
// جلب جميع الأدوار
$roles = $pdo->query("SELECT * FROM roles ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
// جلب جميع الصلاحيات الممكنة
$permissions = $pdo->query("SELECT * FROM permissions ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

// جلب الصلاحيات الممنوحة حاليًا لكل دور
$role_permissions_raw = $pdo->query("SELECT * FROM role_permissions")->fetchAll(PDO::FETCH_ASSOC);
$current_permissions = [];
foreach ($role_permissions_raw as $rp) {
    $current_permissions[$rp['role_id']][$rp['permission_id']] = true;
}
?>

<div class="toolbar">
    <h2>إدارة الأدوار والصلاحيات</h2>
</div>

<?php if (isset($_GET['status']) && $_GET['status'] == 'success'): ?>
    <div class="alert success">تم حفظ الصلاحيات بنجاح.</div>
<?php endif; ?>

<div class="card">
    <form action="roles.php" method="POST">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>الصلاحية</th>
                        <?php foreach ($roles as $role): ?>
                            <th class="text-center" style="font-weight: bold;"><?php echo htmlspecialchars(ucfirst($role['name'])); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($permissions as $permission): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($permission['code']); ?></strong><br>
                                <small class="text-muted"><?php echo htmlspecialchars($permission['description']); ?></small>
                            </td>
                            <?php foreach ($roles as $role): ?>
                                <td class="text-center">
                                    <input type="checkbox" style="transform: scale(1.5);" 
                                           name="permissions[<?php echo $role['id']; ?>][<?php echo $permission['id']; ?>]"
                                        <?php 
                                        // التحقق إذا كانت الصلاحية ممنوحة حاليًا
                                        if (isset($current_permissions[$role['id']][$permission['id']])) echo 'checked';
                                        
                                        // جعل صلاحيات المدير (admin) محددة وغير قابلة للتعديل دائمًا
                                        if ($role['name'] === 'admin') echo ' checked disabled';
                                        ?>
                                    >
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <hr class="hr">
        <button type="submit" class="btn btn-lg">حفظ التغييرات</button>
    </form>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>