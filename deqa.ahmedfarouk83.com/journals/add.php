<?php
$page_title = 'إضافة قيد يدوي';
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../templates/header.php';

// جلب جميع الحسابات لعرضها في القوائم المنسدلة
$accounts = $pdo->query("SELECT id, name, code FROM accounts WHERE is_active = 1 AND deleted_at IS NULL AND parent_id IS NOT NULL ORDER BY code ASC")->fetchAll();

// منطق حفظ القيد
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $entry_date = $_POST['entry_date'] ?? date('Y-m-d');
    $memo = $_POST['memo'] ?? 'قيد يومية يدوي';
    $lines = $_POST['lines'] ?? [];

    $total_debit = 0;
    $total_credit = 0;

    foreach ($lines as $line) {
        $total_debit += (float)($line['debit'] ?? 0);
        $total_credit += (float)($line['credit'] ?? 0);
    }
    
    // التحقق من توازن القيد
    if (abs($total_debit - $total_credit) > 0.01 || $total_debit == 0) {
        die('خطأ: القيد غير متوازن أو أن الإجمالي صفر. يرجى المراجعة.');
    }

    $pdo->beginTransaction();
    try {
        // 1. إضافة القيد الرئيسي
        $stmt = $pdo->prepare("INSERT INTO journal_entries (branch_id, entry_date, memo, source, created_by) VALUES (1, ?, ?, 'manual', ?)");
        $stmt->execute([$entry_date, $memo, $_SESSION['user_id']]);
        $entry_id = $pdo->lastInsertId();

        // 2. إضافة بنود القيد
        $stmt_lines = $pdo->prepare("INSERT INTO journal_lines (entry_id, account_id, description, debit, credit) VALUES (?, ?, ?, ?, ?)");
        foreach ($lines as $line) {
            $debit = (float)($line['debit'] ?? 0);
            $credit = (float)($line['credit'] ?? 0);
            if (!empty($line['account_id']) && ($debit > 0 || $credit > 0)) {
                $stmt_lines->execute([$entry_id, $line['account_id'], $line['description'], $debit, $credit]);
            }
        }

        $pdo->commit();
        header("Location: /journals/list.php?status=success"); // سيتم إنشاء هذه الصفحة لاحقًا
        exit();

    } catch (Exception $e) {
        $pdo->rollBack();
        die("حدث خطأ فادح أثناء حفظ القيد: " . $e->getMessage());
    }
}
?>

<div class="toolbar">
    <h2>إضافة قيد يومية يدوي</h2>
    <div class="spacer"></div>
    <a href="/journals/list.php" class="btn btn-outline"> &larr; العودة لقائمة القيود</a>
</div>

<div class="card">
    <form action="add.php" method="POST" id="journal-form">
        <div class="form-row">
            <div class="form-group">
                <label for="entry_date">تاريخ القيد</label>
                <input type="date" id="entry_date" name="entry_date" class="input" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <div class="form-group">
                <label for="memo">البيان الرئيسي للقيد</label>
                <input type="text" id="memo" name="memo" class="input" placeholder="مثال: إثبات قيد الرواتب لشهر سبتمبر" required>
            </div>
        </div>

        <hr class="hr">
        
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 35%;">الحساب</th>
                        <th style="width: 30%;">البيان الفرعي</th>
                        <th style="width: 12%;">مدين</th>
                        <th style="width: 12%;">دائن</th>
                        <th style="width: 5%;"></th>
                    </tr>
                </thead>
                <tbody id="journal-lines">
                    </tbody>
                <tfoot>
                    <tr>
                        <th colspan="2" class="text-end">الإجمالي</th>
                        <th class="text-end" id="total-debit">0.00</th>
                        <th class="text-end" id="total-credit">0.00</th>
                        <th></th>
                    </tr>
                    <tr>
                        <th colspan="2" class="text-end">الفرق</th>
                        <th colspan="2" class="text-center" id="total-diff" style="color: red; font-weight: bold;">0.00</th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
        </div>
        <button type="button" id="add-line-btn" class="btn btn-outline mt-2">إضافة سطر +</button>

        <hr class="hr">
        <button type="submit" id="save-btn" class="btn btn-lg" disabled>حفظ القيد</button>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const addLineBtn = document.getElementById('add-line-btn');
    const linesTbody = document.getElementById('journal-lines');
    const saveBtn = document.getElementById('save-btn');
    let lineIndex = 0;

    const accountsOptions = `<?php foreach($accounts as $acc) { echo "<option value=\\\"{$acc['id']}\\\">".htmlspecialchars($acc['code'].' - '.$acc['name'])."</option>"; } ?>`;

    function addNewLine() {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>
                <select name="lines[${lineIndex}][account_id]" class="input" required>
                    <option value="">-- اختر حساب --</option>
                    ${accountsOptions}
                </select>
            </td>
            <td><input type="text" name="lines[${lineIndex}][description]" class="input"></td>
            <td><input type="number" name="lines[${lineIndex}][debit]" class="input debit" value="0.00" step="any"></td>
            <td><input type="number" name="lines[${lineIndex}][credit]" class="input credit" value="0.00" step="any"></td>
            <td><button type="button" class="btn btn-sm btn-danger remove-line-btn">&times;</button></td>
        `;
        linesTbody.appendChild(row);
        lineIndex++;
    }

    function updateTotals() {
        let totalDebit = 0;
        let totalCredit = 0;
        document.querySelectorAll('#journal-lines tr').forEach(row => {
            totalDebit += parseFloat(row.querySelector('.debit').value) || 0;
            totalCredit += parseFloat(row.querySelector('.credit').value) || 0;
        });

        document.getElementById('total-debit').textContent = totalDebit.toFixed(2);
        document.getElementById('total-credit').textContent = totalCredit.toFixed(2);
        
        const diff = totalDebit - totalCredit;
        const diffEl = document.getElementById('total-diff');
        diffEl.textContent = diff.toFixed(2);
        
        if (Math.abs(diff) < 0.01 && totalDebit > 0) {
            diffEl.style.color = 'green';
            saveBtn.disabled = false;
        } else {
            diffEl.style.color = 'red';
            saveBtn.disabled = true;
        }
    }

    addLineBtn.addEventListener('click', addNewLine);

    linesTbody.addEventListener('input', function(e) {
        if (e.target.classList.contains('debit') || e.target.classList.contains('credit')) {
            updateTotals();
        }
    });

    linesTbody.addEventListener('click', function(e) {
        if (e.target.classList.contains('remove-line-btn')) {
            e.target.closest('tr').remove();
            updateTotals();
        }
    });

    // إضافة سطرين افتراضيين
    addNewLine();
    addNewLine();
});
</script>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>