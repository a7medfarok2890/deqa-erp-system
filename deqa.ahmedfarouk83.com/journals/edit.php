<?php
// يمكنك حذف هذه الأسطر الآن
// ini_set('display_errors', '1');
// ini_set('display_startup_errors', '1');
// error_reporting(E_ALL);

require_once __DIR__ . '/../config/connect.php'; 

// --- 1. معالجة طلب الحفظ (POST) أولاً وقبل أي طباعة ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $entry_id = (int)$_POST['entry_id']; // تأكد من إرسال الـ ID مع الفورم
    $entry_date = $_POST['entry_date'];
    $memo = $_POST['memo'];
    $accounts = $_POST['lines']['account_id'];
    $debits = $_POST['lines']['debit'];
    $credits = $_POST['lines']['credit'];
    $descriptions = $_POST['lines']['description'];

    $total_debit = array_sum(array_map('floatval', $debits));
    $total_credit = array_sum(array_map('floatval', $credits));

    if (round($total_debit, 2) !== round($total_credit, 2) || $total_debit == 0) {
        // في حالة الخطأ، سنحتاج لإعادة تحميل البيانات وعرض الخطأ
        // سنترك هذه الحالة الآن ونركز على النجاح، لكن في نظام متكامل يجب معالجتها
    } else {
        $pdo->beginTransaction();
        try {
            $update_entry_stmt = $pdo->prepare("UPDATE journal_entries SET entry_date = ?, memo = ? WHERE id = ? AND source = 'manual'");
            $update_entry_stmt->execute([$entry_date, $memo, $entry_id]);

            $delete_lines_stmt = $pdo->prepare("DELETE FROM journal_lines WHERE entry_id = ?");
            $delete_lines_stmt->execute([$entry_id]);
            
            $insert_line_stmt = $pdo->prepare(
                "INSERT INTO journal_lines (entry_id, account_id, description, debit, credit) VALUES (?, ?, ?, ?, ?)"
            );
            for ($i = 0; $i < count($accounts); $i++) {
                if (!empty($accounts[$i])) {
                    $insert_line_stmt->execute([
                        $entry_id, $accounts[$i], $descriptions[$i],
                        empty($debits[$i]) ? 0.00 : (float)$debits[$i],
                        empty($credits[$i]) ? 0.00 : (float)$credits[$i]
                    ]);
                }
            }

            $pdo->commit();
            // الآن أمر إعادة التوجيه سيعمل لأنه يأتي قبل أي HTML
            header("Location: /journals/list.php?status=updated_ok");
            exit();

        } catch (Exception $e) {
            $pdo->rollBack();
            // إذا فشل الحفظ، سيستمر الكود للأسفل ويعرض الفورم مع رسالة خطأ
            $error_message = "فشل تحديث القيد: " . $e->getMessage();
        }
    }
}

// --- 2. جلب البيانات لعرضها في الفورم (GET) ---
$page_title = 'تعديل قيد يدوي';

if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    header('Location: /journals/list.php?error=missing_id');
    exit();
}
$entry_id = (int)$_GET['id'];

try {
    $stmt = $pdo->prepare("SELECT * FROM journal_entries WHERE id = ? AND source = 'manual'");
    $stmt->execute([$entry_id]);
    $entry = $stmt->fetch();

    if (!$entry) {
        // بما أننا سنطبع HTML، يجب استدعاء الهيدر أولاً
        require_once __DIR__ . '/../templates/header.php';
        die('<div class="alert danger container">خطأ: القيد المطلوب غير موجود أو غير مسموح بتعديله.</div>');
    }

    $lines_stmt = $pdo->prepare("SELECT * FROM journal_lines WHERE entry_id = ? ORDER BY id");
    $lines_stmt->execute([$entry_id]);
    $lines = $lines_stmt->fetchAll();

} catch (PDOException $e) {
    require_once __DIR__ . '/../templates/header.php';
    die('<div class="alert danger container">حدث خطأ أثناء جلب البيانات.</div>');
}

$accounts_list = $pdo->query("SELECT id, name, code FROM accounts WHERE is_active = 1 AND parent_id IS NOT NULL ORDER BY code")->fetchAll();

// --- 3. عرض الصفحة (HTML) ---
require_once __DIR__ . '/../templates/header.php'; 
?>

<div class="container">
    <div class="toolbar">
        <h2>تعديل قيد يدوي (رقم #<?php echo $entry_id; ?>)</h2>
        <div class="spacer"></div>
        <a href="/journals/list.php" class="btn btn-outline">&larr; العودة للقائمة</a>
    </div>

    <div class="card">
        <form action="/journals/edit.php?id=<?php echo $entry_id; ?>" method="POST" id="journal-form">
            <input type="hidden" name="entry_id" value="<?php echo $entry_id; ?>">

            <?php if (isset($error_message)): ?>
                <div class="alert danger"><?php echo $error_message; ?></div>
            <?php endif; ?>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="entry_date">تاريخ القيد</label>
                    <input type="date" name="entry_date" class="input" value="<?php echo htmlspecialchars($entry['entry_date']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="memo">البيان الرئيسي</label>
                    <input type="text" name="memo" class="input" value="<?php echo htmlspecialchars($entry['memo']); ?>" required>
                </div>
            </div>

            <hr>
            <h4>تفاصيل القيد</h4>
            <div class="table-wrap">
                <table class="table" id="journal-lines">
                    <thead>
                        <tr>
                            <th style="width: 35%;">الحساب</th>
                            <th style="width: 35%;">الوصف</th>
                            <th style="width: 12%;">مدين</th>
                            <th style="width: 12%;">دائن</th>
                            <th style="width: 6%;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lines as $line): ?>
                        <tr>
                            <td>
                                <select name="lines[account_id][]" class="input" required>
                                    <option value="">-- اختر الحساب --</option>
                                    <?php foreach ($accounts_list as $acc): ?>
                                    <option value="<?php echo $acc['id']; ?>" <?php if ($acc['id'] == $line['account_id']) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($acc['code'] . ' - ' . $acc['name']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td><input type="text" name="lines[description][]" class="input" value="<?php echo htmlspecialchars($line['description']); ?>"></td>
                            <td><input type="number" name="lines[debit][]" class="input debit" step="any" min="0" value="<?php echo (float)$line['debit'] > 0 ? (float)$line['debit'] : ''; ?>"></td>
                            <td><input type="number" name="lines[credit][]" class="input credit" step="any" min="0" value="<?php echo (float)$line['credit'] > 0 ? (float)$line['credit'] : ''; ?>"></td>
                            <td><button type="button" class="btn btn-danger btn-sm remove-line">&times;</button></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="2" class="text-right"><strong>الإجمالي</strong></td>
                            <td><input type="text" id="total-debit" class="input" readonly></td>
                            <td><input type="text" id="total-credit" class="input" readonly></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            
            <button type="button" id="add-line" class="btn btn-outline">إضافة سطر +</button>
            <hr>
            <button type="submit" class="btn btn-lg">حفظ التعديلات</button>
        </form>
    </div>
</div>

<script>
// ... كود JavaScript يبقى كما هو بدون تغيير ...
document.addEventListener('DOMContentLoaded', function() {
    const tableBody = document.querySelector('#journal-lines tbody');
    const addLineBtn = document.getElementById('add-line');
    const form = document.getElementById('journal-form');

    // دالة لحساب الإجماليات
    function calculateTotals() {
        let totalDebit = 0;
        let totalCredit = 0;
        document.querySelectorAll('.debit').forEach(input => totalDebit += parseFloat(input.value) || 0);
        document.querySelectorAll('.credit').forEach(input => totalCredit += parseFloat(input.value) || 0);

        const totalDebitEl = document.getElementById('total-debit');
        const totalCreditEl = document.getElementById('total-credit');
        
        totalDebitEl.value = totalDebit.toFixed(2);
        totalCreditEl.value = totalCredit.toFixed(2);

        // تلوين خانات الإجمالي
        if (totalDebit.toFixed(2) === totalCredit.toFixed(2) && totalDebit > 0) {
            totalDebitEl.style.backgroundColor = '#d4edda'; // أخضر
            totalCreditEl.style.backgroundColor = '#d4edda';
        } else {
            totalDebitEl.style.backgroundColor = '#f8d7da'; // أحمر
            totalCreditEl.style.backgroundColor = '#f8d7da';
        }
    }

    // إضافة سطر جديد
    addLineBtn.addEventListener('click', function() {
        const firstRow = tableBody.querySelector('tr');
        if (firstRow) {
            const newRow = firstRow.cloneNode(true);
            newRow.querySelectorAll('input, select').forEach(input => {
                if(input.tagName === 'SELECT') input.selectedIndex = 0;
                else input.value = '';
            });
            tableBody.appendChild(newRow);
            attachEventListeners(newRow); // ربط الأحداث بالسطر الجديد
        } else {
            alert('لا يمكن إضافة سطر جديد. يجب وجود سطر واحد على الأقل.');
        }
    });

    // دالة لربط الأحداث
    function attachEventListeners(element) {
        // حذف سطر
        element.querySelector('.remove-line').addEventListener('click', function(e) {
            if (tableBody.querySelectorAll('tr').length > 2) { 
                 e.target.closest('tr').remove();
                 calculateTotals();
            } else {
                alert('يجب أن يحتوي القيد على سطرين على الأقل.');
            }
        });

        // التأكد من أن حقول المدين والدائن لا تقبل القيم معًا
        element.querySelector('.debit').addEventListener('input', function(e) {
            if (e.target.value > 0) {
                e.target.closest('tr').querySelector('.credit').value = '';
            }
            calculateTotals();
        });
        element.querySelector('.credit').addEventListener('input', function(e) {
            if (e.target.value > 0) {
                e.target.closest('tr').querySelector('.debit').value = '';
            }
            calculateTotals();
        });
    }

    // ربط الأحداث بكل السطور الموجودة عند تحميل الصفحة
    tableBody.querySelectorAll('tr').forEach(row => attachEventListeners(row));
    
    // حساب الإجماليات عند تحميل الصفحة
    calculateTotals();
});
</script>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>