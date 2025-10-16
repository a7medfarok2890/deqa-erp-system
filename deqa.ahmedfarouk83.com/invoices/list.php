<?php
$page_title = 'قائمة الفواتير';
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../templates/header.php';

// --- كود الحماية الجديد ---
if (!has_permission('customer.view')) {
    echo '<div class="container"><div class="alert danger">وصول مرفوض. ليس لديك صلاحية عرض العملاء.</div></div>';
    require_once __DIR__ . '/../templates/footer.php';
    exit();
}

$stmt = $pdo->query("SELECT i.*, c.name AS customer_name FROM invoices i JOIN customers c ON i.customer_id = c.id ORDER BY i.invoice_date DESC, i.id DESC");
$invoices = $stmt->fetchAll();
?>

<div class="toolbar">
    <h2>قائمة الفواتير</h2>
    <div class="spacer"></div>
    <a href="/invoices/add_new.php" class="btn">إصدار فاتورة جديدة +</a>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>رقم الفاتورة</th>
                    <th>العميل</th>
                    <th>التاريخ</th>
                    <th>الإجمالي</th>
                    <th>الحالة</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($invoices as $invoice): ?>
                    <tr>
                        <td>#<?php echo $invoice['id']; ?></td>
                        <td><?php echo htmlspecialchars($invoice['customer_name']); ?></td>
                        <td><?php echo $invoice['invoice_date']; ?></td>
                        <td><?php echo number_format($invoice['total'], 2); ?></td>
                        <td><span class="badge red"><?php echo $invoice['status']; ?></span></td>
                        <td>
    <a href="print.php?id=<?php echo $invoice['id']; ?>" class="btn btn-sm btn-outline">عرض/طباعة</a>
    <a href="delete.php?id=<?php echo $invoice['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('تحذير: سيتم حذف الفاتورة وجميع قيودها المحاسبية بشكل نهائي. هل أنت متأكد؟');">حذف</a>
</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>