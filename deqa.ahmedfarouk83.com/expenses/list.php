<?php
$page_title = 'قائمة سندات الصرف';
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../templates/header.php';

// جلب سندات الصرف مع اسم حساب المصروف واسم المورد
$stmt = $pdo->query("
    SELECT e.*, a.name AS account_name, v.name AS vendor_name
    FROM expenses e
    JOIN accounts a ON e.account_id = a.id
    LEFT JOIN vendors v ON e.vendor_id = v.id
    ORDER BY e.expense_date DESC, e.id DESC
");
$expenses = $stmt->fetchAll();
?>

<div class="toolbar">
    <h2>قائمة سندات الصرف</h2>
    <div class="spacer"></div>
    <a href="/expenses/add.php" class="btn">إصدار سند صرف جديد +</a>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>رقم السند</th>
                    <th>التاريخ</th>
                    <th>حساب المصروف</th>
                    <th>المورد</th>
                    <th>المبلغ</th>
                    <th>طريقة الدفع</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($expenses): ?>
                    <?php foreach ($expenses as $expense): ?>
                        <tr>
                            <td>#<?php echo $expense['id']; ?></td>
                            <td><?php echo $expense['expense_date']; ?></td>
                            <td><?php echo htmlspecialchars($expense['account_name']); ?></td>
                            <td><?php echo htmlspecialchars($expense['vendor_name'] ?? '---'); ?></td>
                            <td><?php echo number_format($expense['amount'], 2); ?></td>
                            <td><?php echo ($expense['method'] == 'cash') ? 'نقداً' : 'تحويل بنكي'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted">لا توجد سندات صرف لعرضها حاليًا.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>