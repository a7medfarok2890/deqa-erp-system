<?php
$page_title = 'إصدار سند صرف جديد';
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../templates/header.php';

// --- 1. جلب حسابات الصندوق والبنوك وفروعها ---
try {
    // جلب ID الحسابات الرئيسية من الإعدادات
    $settings_stmt = $pdo->query("SELECT k, v FROM gl_settings WHERE k IN ('cash_acc', 'bank_acc')");
    $parent_accounts = $settings_stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    $cash_parent_id = $parent_accounts['cash_acc'] ?? null;
    $bank_parent_id = $parent_accounts['bank_acc'] ?? null;

    // جلب كل الحسابات الفرعية التابعة لها
    $payment_accounts = [];
    if ($cash_parent_id || $bank_parent_id) {
        $parent_ids = array_filter([$cash_parent_id, $bank_parent_id]);
        $placeholders = implode(',', array_fill(0, count($parent_ids), '?'));
        
        $accounts_stmt = $pdo->prepare(
            "SELECT id, name, code, parent_id FROM accounts WHERE parent_id IN ($placeholders) AND is_active = 1 ORDER BY code ASC"
        );
        $accounts_stmt->execute($parent_ids);
        $sub_accounts = $accounts_stmt->fetchAll();
        
        // تنظيم الحسابات في مجموعات
        foreach ($sub_accounts as $account) {
            if ($account['parent_id'] == $cash_parent_id) {
                $payment_accounts['cash'][] = $account;
            } elseif ($account['parent_id'] == $bank_parent_id) {
                $payment_accounts['bank'][] = $account;
            }
        }
    }
    
    // جلب أنواع المصروفات (الحسابات من نوع expense)
    $expense_types = $pdo->query("SELECT id, name, code FROM accounts WHERE type = 'expense' AND parent_id IS NOT NULL AND is_active = 1 ORDER BY code")->fetchAll();
    
    // جلب الموردين (اختياري)
    $vendors = $pdo->query("SELECT id, name FROM vendors ORDER BY name ASC")->fetchAll();

} catch (PDOException $e) {
    $error_message = "خطأ في تحميل البيانات: " . $e->getMessage();
}

// --- منطق الحفظ (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $expense_date = $_POST['expense_date'];
    $account_id = $_POST['account_id']; // حساب المصروف
    $payment_account_id = $_POST['payment_account_id']; // حساب الدفع (صندوق/بنك/عهدة)
    $amount = $_POST['amount'];
    $vendor_id = $_POST['vendor_id'] ?? null;
    $memo = $_POST['memo'];

    // --- 3. تحديد طريقة الدفع (cash/bank) بناءً على الحساب المختار ---
    $method = '';
    if (isset($payment_accounts['cash'])) {
        foreach ($payment_accounts['cash'] as $acc) {
            if ($acc['id'] == $payment_account_id) {
                $method = 'cash';
                break;
            }
        }
    }
    if (empty($method) && isset($payment_accounts['bank'])) {
        foreach ($payment_accounts['bank'] as $acc) {
            if ($acc['id'] == $payment_account_id) {
                $method = 'bank';
                break;
            }
        }
    }
    
    // التحقق من صحة البيانات
    if (empty($method)) {
        $error_message = "خطأ: حساب الدفع المحدد غير صالح.";
    } else {
        $pdo->beginTransaction();
        try {
            // إضافة سجل المصروف
            $stmt = $pdo->prepare(
                "INSERT INTO expenses (expense_date, account_id, amount, method, memo, vendor_id, created_by, branch_id) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, 1)"
            );
            $stmt->execute([$expense_date, $account_id, $amount, $method, $memo, $vendor_id, $_SESSION['user_id']]);
            $expense_id = $pdo->lastInsertId();

            // ترحيل القيد المحاسبي باستخدام الإجراء المخزن
            $post_stmt = $pdo->prepare("CALL sp_post_expense(?)");
            $post_stmt->execute([$expense_id]);
            
            $pdo->commit();
            header("Location: /expenses/list.php?status=added_ok");
            exit();

        } catch (Exception $e) {
            $pdo->rollBack();
            $error_message = "فشل حفظ سند الصرف: " . $e->getMessage();
        }
    }
}
?>

<div class="container">
    <div class="toolbar">
        <h2>إصدار سند صرف جديد</h2>
        <a href="/expenses/list.php" class="btn btn-outline">&larr; العودة للقائمة</a>
    </div>

    <?php if (isset($error_message)): ?>
        <div class="alert danger"><?php echo $error_message; ?></div>
    <?php endif; ?>

    <form action="" method="POST">
        <div class="card">
            <div class="form-row">
                <div class="form-group">
                    <label for="expense_date">تاريخ السند</label>
                    <input type="date" id="expense_date" name="expense_date" class="input" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="form-group">
                    <label for="amount">المبلغ</label>
                    <input type="number" id="amount" name="amount" class="input" step="any" required placeholder="0.00">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="account_id">نوع المصروف (المدين)</label>
                    <select id="account_id" name="account_id" class="input" required>
                        <option value="">-- اختر حساب المصروف --</option>
                        <?php foreach($expense_types as $type): ?>
                            <option value="<?php echo $type['id']; ?>"><?php echo htmlspecialchars($type['code'] . ' - ' . $type['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="payment_account_id">طريقة الدفع (الدائن)</label>
                    <select id="payment_account_id" name="payment_account_id" class="input" required>
                        <option value="">-- اختر طريقة الدفع --</option>
                        <?php if (!empty($payment_accounts['cash'])): ?>
                            <optgroup label="حسابات الصندوق / العهد">
                                <?php foreach($payment_accounts['cash'] as $account): ?>
                                    <option value="<?php echo $account['id']; ?>"><?php echo htmlspecialchars($account['code'] . ' - ' . $account['name']); ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                        <?php if (!empty($payment_accounts['bank'])): ?>
                            <optgroup label="حسابات البنوك">
                                <?php foreach($payment_accounts['bank'] as $account): ?>
                                    <option value="<?php echo $account['id']; ?>"><?php echo htmlspecialchars($account['code'] . ' - ' . $account['name']); ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                    </select>
                </div>
            </div>
            <div class="form-row">
                 <div class="form-group">
                    <label for="vendor_id">المورد (اختياري)</label>
                    <select id="vendor_id" name="vendor_id" class="input">
                        <option value="">-- لا يوجد مورد --</option>
                        <?php foreach($vendors as $vendor): ?>
                            <option value="<?php echo $vendor['id']; ?>"><?php echo htmlspecialchars($vendor['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label for="memo">البيان / ملاحظات</label>
                <textarea id="memo" name="memo" class="input" rows="3" required></textarea>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn">حفظ السند</button>
            </div>
        </div>
    </form>
</div>

<?php
require_once __DIR__ . '/../templates/footer.php';
?>