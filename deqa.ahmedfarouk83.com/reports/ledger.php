<?php
$page_title = 'تقرير كشف الحساب';
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../templates/header.php';

// جلب جميع الحسابات لعرضها في قائمة الفلترة
$accounts = $pdo->query("SELECT id, name, code FROM accounts WHERE is_active = 1 AND deleted_at IS NULL ORDER BY code ASC")->fetchAll();

// متغيرات للتقرير
$transactions = [];
$opening_balance = 0;
$account_info = null;

// التحقق إذا تم إرسال النموذج لعرض التقرير
if (isset($_GET['account_id']) && !empty($_GET['account_id'])) {
    $account_id = $_GET['account_id'];
    $from_date = !empty($_GET['from_date']) ? $_GET['from_date'] : '1970-01-01';
    $to_date = !empty($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d');

    // جلب معلومات الحساب المختار
    $stmt = $pdo->prepare("SELECT * FROM accounts WHERE id = ?");
    $stmt->execute([$account_id]);
    $account_info = $stmt->fetch();

    // 1. حساب الرصيد الافتتاحي (الرصيد قبل تاريخ البداية)
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(jl.debit), 0) - COALESCE(SUM(jl.credit), 0) AS opening_balance
        FROM journal_lines jl
        JOIN journal_entries je ON jl.entry_id = je.id
        WHERE jl.account_id = ? AND je.entry_date < ?
    ");
    $stmt->execute([$account_id, $from_date]);
    $opening_balance = $stmt->fetchColumn();

    // 2. جلب الحركات خلال الفترة المحددة
    $stmt = $pdo->prepare("
        SELECT je.entry_date, je.memo AS entry_memo, jl.debit, jl.credit
        FROM journal_lines jl
        JOIN journal_entries je ON jl.entry_id = je.id
        WHERE jl.account_id = ? AND je.entry_date BETWEEN ? AND ?
        ORDER BY je.entry_date, je.id
    ");
    $stmt->execute([$account_id, $from_date, $to_date]);
    $transactions = $stmt->fetchAll();
}
?>


<div class="toolbar">
        <h2>تقرير كشف الحساب (دفتر الأستاذ)</h2>
    <div class="spacer"></div>
    <a href="/reports/index.php" class="btn btn-outline">&larr; العودة للتقارير</a>
</div>



<div class="card mb-3">
    <form action="ledger.php" method="GET" class="filter-form">
        <div class="form-row">
            <div class="form-group">
                <label for="account_id">اختر الحساب</label>
                <select name="account_id" id="account_id" class="input" required>
                    <option value="">-- يرجى اختيار حساب --</option>
                    <?php foreach ($accounts as $account): ?>
                        <option value="<?php echo $account['id']; ?>" <?php echo (isset($_GET['account_id']) && $_GET['account_id'] == $account['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($account['code'] . ' - ' . $account['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="from_date">من تاريخ</label>
<input type="date" name="from_date" id="from_date" class="input" value="<?php echo htmlspecialchars($_GET['from_date'] ?? date('Y-m-01')); ?>">            </div>
            <div class="form-group">
                <label for="to_date">إلى تاريخ</label>
                <input type="date" name="to_date" id="to_date" class="input" value="<?php echo htmlspecialchars($_GET['to_date'] ?? date('Y-m-d')); ?>">
            </div>
        </div>
        <button type="submit" class="btn">عرض التقرير</button>
    </form>
</div>

<?php if ($account_info): ?>
<div class="card">
    <div class="card-header">
        <h3 class="card-title">كشف حساب: <?php echo htmlspecialchars($account_info['name']); ?></h3>
        <small class="text-muted">للفترة من <?php echo $from_date; ?> إلى <?php echo $to_date; ?></small>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>التاريخ</th>
                    <th>البيان</th>
                    <th style="width: 15%;">مدين (Debits)</th>
                    <th style="width: 15%;">دائن (Credits)</th>
                    <th style="width: 15%;">الرصيد (Balance)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td colspan="4"><strong>الرصيد الافتتاحي...</strong></td>
                    <td><strong><?php echo number_format($opening_balance, 2); ?></strong></td>
                </tr>
                <?php 
                $running_balance = $opening_balance;
                foreach ($transactions as $transaction): 
                    $running_balance += $transaction['debit'] - $transaction['credit'];
                ?>
                    <tr>
                        <td><?php echo $transaction['entry_date']; ?></td>
                        <td><?php echo htmlspecialchars($transaction['entry_memo']); ?></td>
                        <td><?php echo number_format($transaction['debit'], 2); ?></td>
                        <td><?php echo number_format($transaction['credit'], 2); ?></td>
                        <td><?php echo number_format($running_balance, 2); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4"><strong>الرصيد الختامي...</strong></td>
                    <td><strong><?php echo number_format($running_balance, 2); ?></strong></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>