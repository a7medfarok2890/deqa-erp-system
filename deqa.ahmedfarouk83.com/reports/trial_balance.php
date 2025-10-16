<?php
$page_title = 'ميزان المراجعة';
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../templates/header.php';

// --- استقبال الفلاتر من الرابط ---
$from_date = $_GET['from_date'] ?? date('Y-m-01');
$to_date = $_GET['to_date'] ?? date('Y-m-d');
$show_zero_balances = isset($_GET['show_zero_balances']);

// --- بناء الاستعلام الديناميكي ---
$query = "
    SELECT
        a.code,
        a.name,
        COALESCE(SUM(jl.debit), 0) as total_debit,
        COALESCE(SUM(jl.credit), 0) as total_credit
    FROM
        accounts a
    LEFT JOIN
        journal_lines jl ON a.id = jl.account_id
    LEFT JOIN
        journal_entries je ON jl.entry_id = je.id AND je.entry_date BETWEEN :from_date AND :to_date
    GROUP BY
        a.id, a.code, a.name
";

// --- هذا هو المنطق الذي تم تعديله ---
if ($show_zero_balances) {
    // إذا طلب المستخدم عرض الأرصدة الصفرية، نعرض أي حساب له حركة
    $query .= " HAVING total_debit > 0 OR total_credit > 0";
} else {
    // افتراضيًا، نعرض فقط الحسابات التي رصيدها لا يساوي صفر
    $query .= " HAVING ABS(COALESCE(SUM(jl.debit), 0) - COALESCE(SUM(jl.credit), 0)) > 0.001";
}
// ---------------------------------

$query .= " ORDER BY a.code ASC";

$stmt = $pdo->prepare($query);
$stmt->execute([':from_date' => $from_date, ':to_date' => $to_date]);
$accounts = $stmt->fetchAll();

// حساب الإجماليات النهائية
$total_debit_balance = 0;
$total_credit_balance = 0;
foreach ($accounts as $account) {
    $balance = $account['total_debit'] - $account['total_credit'];
    if ($balance > 0) {
        $total_debit_balance += $balance;
    } else {
        $total_credit_balance += abs($balance);
    }
}
?>

<div class="toolbar">
    <h2>ميزان المراجعة</h2>
    <div class="spacer"></div>
    <a href="/reports/index.php" class="btn btn-outline">&larr; العودة للتقارير</a>
</div>

<div class="card mb-3">
    <form action="trial_balance.php" method="GET" class="filter-form">
        <div class="form-row">
            <div class="form-group">
                <label for="from_date">من تاريخ</label>
                <input type="date" name="from_date" id="from_date" class="input" value="<?php echo htmlspecialchars($from_date); ?>">
            </div>
            <div class="form-group">
                <label for="to_date">إلى تاريخ</label>
                <input type="date" name="to_date" id="to_date" class="input" value="<?php echo htmlspecialchars($to_date); ?>">
            </div>
        </div>
        <div class="form-group">
            <label style="cursor: pointer;">
                <input type="checkbox" name="show_zero_balances" value="1" <?php if ($show_zero_balances) echo 'checked'; ?>>
                إظهار الحسابات ذات الأرصدة الصفرية
            </label>
        </div>
        <button type="submit" class="btn">عرض التقرير</button>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">ميزان المراجعة للفترة من <?php echo $from_date; ?> إلى <?php echo $to_date; ?></h3>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>رقم الحساب</th>
                    <th>اسم الحساب</th>
                    <th class="text-end">مدين (Debit)</th>
                    <th class="text-end">دائن (Credit)</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($accounts)): ?>
                    <?php foreach ($accounts as $account): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($account['code']); ?></td>
                            <td><?php echo htmlspecialchars($account['name']); ?></td>
                            <?php $balance = $account['total_debit'] - $account['total_credit']; ?>
                            <td class="text-end"><?php echo ($balance > 0) ? number_format($balance, 2) : '0.00'; ?></td>
                            <td class="text-end"><?php echo ($balance < 0) ? number_format(abs($balance), 2) : '0.00'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="4" class="text-center text-muted">لا توجد بيانات لعرضها حسب الفلترة المحددة.</td></tr>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="2">الإجمالي النهائي</th>
                    <th class="text-end"><?php echo number_format($total_debit_balance, 2); ?></th>
                    <th class="text-end"><?php echo number_format($total_credit_balance, 2); ?></th>
                </tr>
                <tr>
                    <th colspan="4" class="text-center">
                        <?php if (abs($total_debit_balance - $total_credit_balance) < 0.01): ?>
                            <span class="badge success" style="font-size: 1rem;">متوازن</span>
                        <?php else: ?>
                            <span class="badge danger" style="font-size: 1rem;">غير متوازن - الفرق: <?php echo number_format(abs($total_debit_balance - $total_credit_balance), 2); ?></span>
                        <?php endif; ?>
                    </th>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<style>
.badge.success { background-color: #d4edda; color: #155724; border-color: #c3e6cb; }
.badge.danger { background-color: #f8d7da; color: #721c24; border-color: #f5c6cb; }
</style>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>