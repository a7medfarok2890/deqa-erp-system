<?php
$page_title = 'إدارة المستخدمين';
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../templates/header.php';

// حماية الصفحة للمدراء فقط
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    echo '<div class="container"><div class="alert danger">وصول مرفوض.</div></div>';
    require_once __DIR__ . '/../templates/footer.php';
    exit();
}

$users = $pdo->query("SELECT id, full_name, username, email, role, is_active FROM users ORDER BY id ASC")->fetchAll();
?>

<div class="toolbar">
    <h2>قائمة المستخدمين</h2>
    <div class="spacer"></div>
    <a href="/users/add.php" class="btn">إضافة مستخدم جديد +</a>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>الاسم الكامل</th>
                    <th>اسم المستخدم</th>
                    <th>البريد الإلكتروني</th>
                    <th>الدور</th>
                    <th>الحالة</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><span class="badge black"><?php echo htmlspecialchars($user['role']); ?></span></td>
                        <td><?php echo $user['is_active'] ? '<span class="badge success">نشط</span>' : '<span class="badge danger">معطل</span>'; ?></td>
                        <td>
                            <a href="edit.php?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline">تعديل</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
.badge.success { background-color: #d4edda; color: #155724; }
.badge.danger { background-color: #f8d7da; color: #721c24; }
</style>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>