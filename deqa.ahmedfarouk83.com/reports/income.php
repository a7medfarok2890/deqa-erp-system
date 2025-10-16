<?php
$page_title = 'تقرير قائمة الدخل';
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../templates/header.php';

$from_date = $_GET['from_date'] ?? date('Y-m-01');
$to_date = $_GET['to_date'] ?? date('Y-m-t');

function get_account_balances($pdo, $type, $from, $to) {
    $stmt = $pdo->prepare("
        SELECT a.name, COALESCE(SUM(jl.credit), 0) - COALESCE(SUM(jl.debit), 0) as balance
        FROM journal_lines jl
        JOIN accounts a ON jl.account_id = a.id
        JOIN journal_entries je ON jl.entry_id = je.id
        WHERE a.type = ? AND je.entry_date BETWEEN ? AND ?
        GROUP BY a.id, a.name
        HAVING balance != 0
    ");
    $stmt->execute([$type, $from, $to]);
    return $stmt->fetchAll();
}

$revenues = get_account_balances($pdo, 'revenue', $from_date, $to_date);
$expenses = get_account_balances($pdo, 'expense', $from_date, $to_date);

$total_revenue = array_sum(array_column($revenues, 'balance'));
$total_expense = array_sum(array_column($expenses, 'balance')) * -1; // نعكس إشارة المصروفات
$net_income = $total_revenue - $total_expense;
?>

<div class="toolbar">
    <h2>تقرير قائمة الدخل</h2>
    <div class="spacer"></div>
    <a href="/reports/index.php" class="btn btn-outline">&larr; العودة للتقارير</a>
</div>

<div class="card mb-3">
    <form action="income.php" method="GET">
        <div class="form-row">
            <div class="form-group"><label for="from_date">من تاريخ</label><input type="date" name="from_date" class="input" value="<?php echo $from_date; ?>"></div>
            <div class="form-group"><label for="to_date">إلى تاريخ</label><input type="date" name="to_date" class="input" value="<?php echo $to_date; ?>"></div>
        </div>
        <button type="submit" class="btn">تحديث التقرير</button>
    </form>
</div>

<div class="card">
    <div class="card-header"><h3 class="card-title">قائمة الدخل للفترة من <?php echo $from_date; ?> إلى <?php echo $to_date; ?></h3></div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th colspan="2">الإيرادات (Revenues)</th></tr></thead>
            <tbody>
                <?php foreach ($revenues as $rev): ?>
                    <tr><td><?php echo htmlspecialchars($rev['name']); ?></td><td class="text-end"><?php echo number_format($rev['balance'], 2); ?></td></tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot><tr><th>إجمالي الإيرادات</th><th class="text-end"><?php echo number_format($total_revenue, 2); ?></th></tr></tfoot>
        </table>
        <table class="table mt-3">
            <thead><tr><th colspan="2">المصروفات (Expenses)</th></tr></thead>
            <tbody>
                <?php foreach ($expenses as $exp): ?>
                    <tr><td><?php echo htmlspecialchars($exp['name']); ?></td><td class="text-end"><?php echo number_format($exp['balance'] * -1, 2); ?></td></tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot><tr><th>إجمالي المصروفات</th><th class="text-end"><?php echo number_format($total_expense, 2); ?></th></tr></tfoot>
        </table>
    </div>
    <div class="card-footer text-center" style="font-size: 1.5rem; font-weight: bold;">
        صافي الربح / (الخسارة) = <?php echo number_format($net_income, 2); ?>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>