<?php
$page_title = 'قائمة سندات القبض';
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../templates/header.php';

// جلب سندات القبض مع اسم العميل المرتبط بها
$stmt = $pdo->query("
    SELECT r.*, c.name AS customer_name 
    FROM receipts r
    JOIN customers c ON r.customer_id = c.id 
    ORDER BY r.receipt_date DESC, r.id DESC
");
$receipts = $stmt->fetchAll();
?>

<div class="toolbar">
    <h2>قائمة سندات القبض</h2>
    <div class="spacer"></div>
    <a href="/receipts/add.php" class="btn">إصدار سند قبض جديد +</a>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>رقم السند</th>
                    <th>التاريخ</th>
                    <th>العميل</th>
                    <th>المبلغ</th>
                    <th>طريقة الدفع</th>
                    <th>البيان</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($receipts): ?>
                    <?php foreach ($receipts as $receipt): ?>
                        <tr>
                            <td>#<?php echo $receipt['id']; ?></td>
                            <td><?php echo $receipt['receipt_date']; ?></td>
                            <td><?php echo htmlspecialchars($receipt['customer_name']); ?></td>
                            <td><?php echo number_format($receipt['amount'], 2); ?></td>
                            <td><?php echo ($receipt['method'] == 'cash') ? 'نقداً' : 'تحويل بنكي'; ?></td>
                            <td><?php echo htmlspecialchars($receipt['memo']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted">لا توجد سندات قبض لعرضها حاليًا.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>