<?php
$page_title = 'قائمة الموردين';
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../templates/header.php';
// جلب كلمة البحث من الرابط
$search = $_GET['search'] ?? '';

// بناء الاستعلام الأساسي
$query = "SELECT * FROM vendors";
$params = [];

// إذا كانت هناك كلمة للبحث، أضف شرط WHERE
if (!empty($search)) {
    $query .= " WHERE name LIKE ? OR phone LIKE ?";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query .= " ORDER BY id DESC";

// تنفيذ الاستعلام
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$vendors = $stmt->fetchAll();
?>
<div class="toolbar">
    <h2>قائمة الموردين</h2>
    
    <div class="toolbar-actions">
        <form method="GET" action="" class="search-form">
            <input type="text" name="search" class="input" placeholder="ابحث بالاسم أو الهاتف..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
            <button type="submit" class="btn">بحث</button>
        </form>
        <a href="/vendors/add.php" class="btn">إضافة مورد +</a>
    </div>
</div>
<?php // --- أضف هذا المقطع --- ?>
    <?php if (isset($_GET['status']) && $_GET['status'] == 'deleted_ok'): ?>
        <div class="alert success mb-3">تم حذف المورد بنجاح.</div>
    <?php endif; ?>
    <?php if (isset($_GET['error'])): ?>
        <?php if ($_GET['error'] == 'has_expenses'): ?>
            <div class="alert danger mb-3">لا يمكن حذف المورد لوجود سندات صرف مرتبطة به.</div>
        <?php else: ?>
            <div class="alert danger mb-3">حدث خطأ أثناء محاولة الحذف.</div>
        <?php endif; ?>
    <?php endif; ?>
    <?php // --- نهاية المقطع --- ?>

    <div class="card">



<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>الاسم</th><th>الهاتف</th><th>الإيميل</th><th>إجراءات</th></tr></thead>
            <tbody>
                <?php foreach ($vendors as $vendor): ?>
                <tr>
                    <td><?php echo htmlspecialchars($vendor['name']); ?></td>
                    <td><?php echo htmlspecialchars($vendor['phone']); ?></td>
                    <td><?php echo htmlspecialchars($vendor['email']); ?></td>
                    <td>
    <a href="/vendors/edit.php?id=<?php echo $vendor['id']; ?>" class="btn btn-sm btn-outline">تعديل</a>
    <a href="/vendors/delete.php?id=<?php echo $vendor['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('هل أنت متأكد من حذف هذا المورد؟');">حذف</a>
</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../templates/footer.php'; ?>