<?php

// --- أضف هذه الأسطر الثلاثة للكشف عن الخطأ ---
ini_set('display_errors', 1);
error_reporting(E_ALL);
// -----------------------------------------

$page_title = 'قائمة العملاء';
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../templates/header.php';

// --- كود الحماية الجديد ---
if (!has_permission('customer.view')) {
    echo '<div class="container"><div class="alert danger">وصول مرفوض. ليس لديك صلاحية عرض العملاء.</div></div>';
    require_once __DIR__ . '/../templates/footer.php';
    exit();
}

// --- تم إصلاح منطق البحث هنا ---
$search_term = $_GET['search'] ?? '';
$query = "SELECT * FROM customers WHERE deleted_at IS NULL";
$params = [];

if (!empty($search_term)) {
    // استخدام متغيرات فريدة لكل حقل بحث
    $query .= " AND (name LIKE :name OR phone LIKE :phone OR car_plate LIKE :car_plate OR email LIKE :email)";
    $search_param = '%' . $search_term . '%';
    $params = [
        ':name' => $search_param,
        ':phone' => $search_param,
        ':car_plate' => $search_param,
        ':email' => $search_param
    ];
}

$query .= " ORDER BY id DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$customers = $stmt->fetchAll();
?>

<div class="toolbar">
    <h2>قائمة العملاء</h2>
    <div class="spacer"></div>
    
    <form action="list.php" method="GET" class="search-form">
        <input type="search" name="search" placeholder="ابحث بالاسم, الهاتف, اللوحة..." value="<?php echo htmlspecialchars($search_term); ?>" class="input">
        <button type="submit" class="btn">بحث</button>
    </form>

    <a href="/customers/add.php" class="btn">إضافة عميل جديد +</a>
</div>

 <?php // --- أضف هذا المقطع --- ?>
    <?php if (isset($_GET['status'])): ?>
        <?php if ($_GET['status'] == 'added_ok'): ?>
            <div class="alert success mb-3">تمت إضافة العميل بنجاح.</div>
        <?php elseif ($_GET['status'] == 'updated_ok'): ?>
            <div class="alert success mb-3">تم تعديل بيانات العميل بنجاح.</div>
        <?php elseif ($_GET['status'] == 'deleted_ok'): ?>
            <div class="alert success mb-3">تم حذف العميل بنجاح.</div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <?php if ($_GET['error'] == 'has_invoices'): ?>
            <div class="alert danger mb-3">لا يمكن حذف العميل لوجود فواتير مرتبطة به.</div>
        <?php else: ?>
            <div class="alert danger mb-3">حدث خطأ غير متوقع.</div>
        <?php endif; ?>
    <?php endif; ?>
    <?php // --- نهاية المقطع --- ?>

    <div class="card">

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>الاسم</th>
                    <th>رقم الهاتف</th>
                    <th>رقم لوحة السيارة</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($customers): ?>
                    <?php foreach ($customers as $customer): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($customer['name']); ?></td>
                            <td><?php echo htmlspecialchars($customer['phone']); ?></td>
                            <td><?php echo htmlspecialchars($customer['car_plate']); ?></td>
                            <td>
                                <a href="edit.php?id=<?php echo $customer['id']; ?>" class="btn btn-sm btn-outline">تعديل</a>
                                <a href="delete.php?id=<?php echo $customer['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('هل أنت متأكد؟');">حذف</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="text-center text-muted">
                            <?php if (!empty($search_term)): ?>
                                لا توجد نتائج تطابق بحثك.
                            <?php else: ?>
                                لا يوجد عملاء لعرضهم حاليًا.
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
// إضافة تنسيق بسيط لنموذج البحث
echo '<style>
.search-form { display: flex; gap: 5px; align-items: center; }
.btn-danger { --btn-bg: #dc3545; --btn-bg-hover: #c82333; }
</style>';
require_once __DIR__ . '/../templates/footer.php';
?>