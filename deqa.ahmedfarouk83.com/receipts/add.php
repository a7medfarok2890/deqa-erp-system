<?php
$page_title = 'إصدار سند قبض جديد';
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../templates/header.php';

// --- جلب حسابات الصندوق والبنوك وفروعها ---
try {
    // جلب ID الحسابات الرئيسية من الإعدادات
    $settings_stmt = $pdo->query("SELECT k, v FROM gl_settings WHERE k IN ('cash_acc', 'bank_acc')");
    $parent_accounts = $settings_stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    $cash_parent_id = $parent_accounts['cash_acc'] ?? null;
    $bank_parent_id = $parent_accounts['bank_acc'] ?? null;

    // جلب كل الحسابات الفرعية التابعة لها
    $deposit_accounts = [];
    if ($cash_parent_id || $bank_parent_id) {
        $parent_ids = array_filter([$cash_parent_id, $bank_parent_id]);
        if (!empty($parent_ids)) {
            $placeholders = implode(',', array_fill(0, count($parent_ids), '?'));
            
            $accounts_stmt = $pdo->prepare(
                "SELECT id, name, code, parent_id FROM accounts WHERE parent_id IN ($placeholders) AND is_active = 1 ORDER BY code ASC"
            );
            $accounts_stmt->execute($parent_ids);
            $sub_accounts = $accounts_stmt->fetchAll();
            
            // تنظيم الحسابات في مجموعات
            foreach ($sub_accounts as $account) {
                if ($account['parent_id'] == $cash_parent_id) {
                    $deposit_accounts['cash'][] = $account;
                } elseif ($account['parent_id'] == $bank_parent_id) {
                    $deposit_accounts['bank'][] = $account;
                }
            }
        }
    }
    
    // جلب العملاء
    $customers = $pdo->query("SELECT id, name FROM customers WHERE deleted_at IS NULL ORDER BY name ASC")->fetchAll();

} catch (PDOException $e) {
    $error_message = "خطأ في تحميل البيانات: " . $e->getMessage();
}

// --- منطق الحفظ (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $receipt_date = $_POST['receipt_date'];
    $customer_id = $_POST['customer_id'];
    $deposit_account_id = $_POST['deposit_account_id']; // حساب الإيداع (صندوق/بنك/عهدة)
    $amount = $_POST['amount'];
    $memo = $_POST['memo'];

    // تحديد طريقة الدفع (cash/bank) بناءً على الحساب المختار
    $method = '';
    if (isset($deposit_accounts['cash'])) {
        foreach ($deposit_accounts['cash'] as $acc) {
            if ($acc['id'] == $deposit_account_id) {
                $method = 'cash';
                break;
            }
        }
    }
    if (empty($method) && isset($deposit_accounts['bank'])) {
        foreach ($deposit_accounts['bank'] as $acc) {
            if ($acc['id'] == $deposit_account_id) {
                $method = 'bank';
                break;
            }
        }
    }
    
    if (empty($method)) {
        $error_message = "خطأ: حساب الإيداع المحدد غير صالح.";
    } else {
        $pdo->beginTransaction();
        try {
            // إضافة سجل سند القبض
            $stmt = $pdo->prepare(
                "INSERT INTO receipts (receipt_date, customer_id, amount, method, memo, created_by, branch_id) 
                 VALUES (?, ?, ?, ?, ?, ?, 1)"
            );
            $stmt->execute([$receipt_date, $customer_id, $amount, $method, $memo, $_SESSION['user_id']]);
            $receipt_id = $pdo->lastInsertId();

            // ترحيل القيد المحاسبي باستخدام الإجراء المخزن
            $post_stmt = $pdo->prepare("CALL sp_post_receipt(?)");
            $post_stmt->execute([$receipt_id]);
            
            $pdo->commit();
            header("Location: /receipts/list.php?status=added_ok");
            exit();

        } catch (Exception $e) {
            $pdo->rollBack();
            $error_message = "فشل حفظ سند القبض: " . $e->getMessage();
        }
    }
}
?>

<div class="container">
    <div class="toolbar">
        <h2>إصدار سند قبض جديد</h2>
        <a href="/receipts/list.php" class="btn btn-outline">&larr; العودة للقائمة</a>
    </div>

    <?php if (isset($error_message)): ?>
        <div class="alert danger"><?php echo $error_message; ?></div>
    <?php endif; ?>

    <form action="" method="POST">
        <div class="card">
            <div class="form-row">
                <div class="form-group">
                    <label for="receipt_date">تاريخ السند</label>
                    <input type="date" id="receipt_date" name="receipt_date" class="input" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="form-group">
                    <label for="amount">المبلغ</label>
                    <input type="number" id="amount" name="amount" class="input" step="any" required placeholder="0.00">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="customer_id">العميل</label>
                    <select id="customer_id" name="customer_id" class="input" required>
                        <option value="">-- اختر العميل --</option>
                        <?php foreach($customers as $customer): ?>
                            <option value="<?php echo $customer['id']; ?>"><?php echo htmlspecialchars($customer['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="deposit_account_id">إيداع في حساب (الدائن)</label>
                    <select id="deposit_account_id" name="deposit_account_id" class="input" required>
                        <option value="">-- اختر حساب الإيداع --</option>
                        <?php if (!empty($deposit_accounts['cash'])): ?>
                            <optgroup label="حسابات الصندوق / العهد">
                                <?php foreach($deposit_accounts['cash'] as $account): ?>
                                    <option value="<?php echo $account['id']; ?>"><?php echo htmlspecialchars($account['code'] . ' - ' . $account['name']); ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                        <?php if (!empty($deposit_accounts['bank'])): ?>
                            <optgroup label="حسابات البنوك">
                                <?php foreach($deposit_accounts['bank'] as $account): ?>
                                    <option value="<?php echo $account['id']; ?>"><?php echo htmlspecialchars($account['code'] . ' - ' . $account['name']); ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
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