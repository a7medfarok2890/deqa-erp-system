<?php
$page_title = 'تقرير الميزانية العمومية';
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../templates/header.php';

$as_of_date = $_GET['as_of_date'] ?? date('Y-m-d');

// دالة لجلب أرصدة الحسابات حتى تاريخ معين
function get_balances_as_of($pdo, $type, $date) {
    // ... (هذه الدالة يمكن تحسينها لاحقًا لتشمل الأرصدة الافتتاحية)
    $stmt = $pdo->prepare("
        SELECT a.name, COALESCE(SUM(jl.debit), 0) - COALESCE(SUM(jl.credit), 0) as balance
        FROM journal_lines jl
        JOIN accounts a ON jl.account_id = a.id
        JOIN journal_entries je ON jl.entry_id = je.id
        WHERE a.type = ? AND je.entry_date <= ?
        GROUP BY a.id, a.name
        HAVING balance != 0
    ");
    $stmt->execute([$type, $date]);
    return $stmt->fetchAll();
}

$assets = get_balances_as_of($pdo, 'asset', $as_of_date);
$liabilities = get_balances_as_of($pdo, 'liability', $as_of_date);
$equity = get_balances_as_of($pdo, 'equity', $as_of_date);

$total_assets = array_sum(array_column($assets, 'balance'));
$total_liabilities = array_sum(array_column($liabilities, 'balance')) * -1;
$total_equity = array_sum(array_column($equity, 'balance')) * -1;

// يجب إضافة صافي الربح للفترة الحالية إلى حقوق الملكية
$stmt_net_income = $pdo->prepare("
    SELECT SUM(CASE WHEN a.type = 'revenue' THEN (jl.credit - jl.debit) ELSE 0 END) - 
           SUM(CASE WHEN a.type = 'expense' THEN (jl.debit - jl.credit) ELSE 0 END) as net_income
    FROM journal_lines jl
    JOIN accounts a ON jl.account_id = a.id
    JOIN journal_entries je ON jl.entry_id = je.id
    WHERE je.entry_date <= ?
");
$stmt_net_income->execute([$as_of_date]);
$net_income = $stmt_net_income->fetchColumn();

$total_equity += $net_income;
?>

<div class="toolbar"><h2>تقرير الميزانية العمومية</h2></div>
<div class="card mb-3">
    <form action="balance.php" method="GET">
        <div class="form-row">
            <div class="form-group"><label for="as_of_date">التقرير في تاريخ</label><input type="date" name="as_of_date" class="input" value="<?php echo $as_of_date; ?>"></div>
        </div>
        <button type="submit" class="btn">تحديث التقرير</button>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>الأصول (Assets)</th><th></th></tr></thead>
            <tbody><?php foreach($assets as $item) echo "<tr><td>".htmlspecialchars($item['name'])."</td><td class='text-end'>".number_format($item['balance'], 2)."</td></tr>"; ?></tbody>
            <tfoot><tr><th>إجمالي الأصول</th><th class="text-end"><?php echo number_format($total_assets, 2); ?></th></tr></tfoot>
        </table>
        <table class="table mt-3">
            <thead><tr><th>الالتزامات وحقوق الملكية (Liabilities & Equity)</th><th></th></tr></thead>
            <tbody>
                <tr><th colspan="2">الالتزامات:</th></tr>
                <?php foreach($liabilities as $item) echo "<tr><td>".htmlspecialchars($item['name'])."</td><td class='text-end'>".number_format($item['balance'] * -1, 2)."</td></tr>"; ?>
                <tr><th>إجمالي الالتزامات</th><th class="text-end"><?php echo number_format($total_liabilities, 2); ?></th></tr>
                
                <tr><th colspan="2" class="pt-3">حقوق الملكية:</th></tr>
                 <?php foreach($equity as $item) echo "<tr><td>".htmlspecialchars($item['name'])."</td><td class='text-end'>".number_format($item['balance'] * -1, 2)."</td></tr>"; ?>
                 <tr><td>الأرباح المحتجزة (صافي الدخل)</td><td class="text-end"><?php echo number_format($net_income, 2); ?></td></tr>
                 <tr><th>إجمالي حقوق الملكية</th><th class="text-end"><?php echo number_format($total_equity, 2); ?></th></tr>
            </tbody>
            <tfoot><tr><th>إجمالي الالتزامات وحقوق الملكية</th><th class="text-end"><?php echo number_format($total_liabilities + $total_equity, 2); ?></th></tr></tfoot>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>