<?php
// --- الخطوة 1: بدء الـ Session دائمًا في البداية ---
session_start();

// --- الخطوة 2: تضمين ملف الاتصال ومعالجة كل البيانات ---
require_once __DIR__ . '/../config/connect.php';

$error_message = '';

// معالجة حفظ الفاتورة عند إرسال النموذج
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (empty($_SESSION['branch_id']) || !is_numeric($_SESSION['branch_id'])) {
        $error_message = "خطأ فادح: حساب المستخدم الخاص بك غير مرتبط بفرع. لا يمكن إنشاء فواتير. يرجى مراجعة مدير النظام لربط حسابك بفرع.";
    }
    elseif (empty($_POST['customer_id']) || empty($_POST['invoice_date']) || empty($_POST['items']['description'][0])) {
        $error_message = "يرجى ملء بيانات العميل والتاريخ وبند واحد على الأقل.";
    } 
    else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "INSERT INTO invoices (customer_id, branch_id, invoice_date, status, vat_percentage) 
                 VALUES (:customer_id, :branch_id, :invoice_date, 'posted', :vat_percentage)"
            );
            $stmt->execute([
                ':customer_id' => $_POST['customer_id'],
                ':branch_id' => $_SESSION['branch_id'],
                ':invoice_date' => $_POST['invoice_date'],
                ':vat_percentage' => $_POST['vat_percentage'] ?? 15
            ]);
            $invoice_id = $pdo->lastInsertId();

            $subtotal = 0;
            $items_to_insert = [];

            foreach ($_POST['items']['description'] as $key => $description) {
                if (!empty($description)) {
                    $quantity = (float) ($_POST['items']['quantity'][$key] ?? 1);
                    $price = (float) ($_POST['items']['price'][$key] ?? 0);
                    
                    $items_to_insert[] = [
                        'invoice_id' => $invoice_id,
                        'description' => $description,
                        'quantity' => $quantity,
                        'price' => $price
                    ];
                    $subtotal += ($quantity * $price);
                }
            }
            
            if (!empty($items_to_insert)) {
                $sql = "INSERT INTO invoice_items (invoice_id, description, quantity, price) VALUES (:invoice_id, :description, :quantity, :price)";
                $stmt_items = $pdo->prepare($sql);
                foreach ($items_to_insert as $item) {
                    $stmt_items->execute($item);
                }
            }

            $vat_percentage = (float) ($_POST['vat_percentage'] ?? 15);
            $vat_amount = $subtotal * ($vat_percentage / 100);
            $total = $subtotal + $vat_amount;
            
            $update_stmt = $pdo->prepare("UPDATE invoices SET subtotal = :subtotal, vat_amount = :vat_amount, total = :total, vat_percentage = :vat_percentage WHERE id = :id");
            $update_stmt->execute([
                ':subtotal' => $subtotal,
                ':vat_amount' => $vat_amount,
                ':total' => $total,
                ':vat_percentage' => $vat_percentage,
                ':id' => $invoice_id
            ]);

            $pdo->commit();

            // --- جديد ومصحح: تخزين الرسالة والانتقال ---
            $_SESSION['flash_message'] = "تم إنشاء الفاتورة رقم #" . $invoice_id . " بنجاح!";
            header("Location: /invoices/list.php");
            exit();
            // ---------------------------------------------

        } catch (Exception $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $error_message = "فشل في إنشاء الفاتورة: " . $e->getMessage();
        }
    }
}

// --- الخطوة 3: الآن بعد انتهاء المعالجة، نقوم بجلب البيانات اللازمة لعرض الصفحة ---
$page_title = 'إضافة فاتورة جديدة';
$customers = $pdo->query("SELECT id, name FROM customers WHERE deleted_at IS NULL ORDER BY name ASC")->fetchAll();
require_once __DIR__ . '/../templates/header.php';
?>

<div class="toolbar">
    <h2>إنشاء فاتورة جديدة</h2>
</div>

<?php if (!empty($error_message)): ?>
    <div class="alert danger"><?php echo $error_message; ?></div>
<?php endif; ?>

<form action="add_new.php" method="POST" id="invoice-form">
    <div class="card mb-3">
        <div class="card-header"><h3 class="card-title">معلومات أساسية</h3></div>
        <div class="form-row">
            <div class="form-group">
                <label for="customer_id">العميل</label>
                <select name="customer_id" id="customer_id" class="input" required>
                    <option value="">-- اختر عميل --</option>
                    <?php foreach ($customers as $customer): ?>
                        <option value="<?php echo $customer['id']; ?>"><?php echo htmlspecialchars($customer['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="invoice_date">تاريخ الفاتورة</label>
                <input type="date" name="invoice_date" id="invoice_date" class="input" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title">بنود الفاتورة</h3></div>
        <table class="table">
            <thead>
                <tr>
                    <th style="width: 40%;">البند/الخدمة</th>
                    <th style="width: 15%;">الكمية</th>
                    <th style="width: 15%;">سعر الوحدة</th>
                    <th style="width: 20%;">الإجمالي</th>
                    <th style="width: 10%;"></th>
                </tr>
            </thead>
            <tbody id="invoice-items"></tbody>
            <tfoot>
                <tr>
                    <td colspan="5">
                        <button type="button" id="add-item-btn" class="btn btn-sm">إضافة بند +</button>
                    </td>
                </tr>
                <tr>
                    <td colspan="3" style="text-align:left; font-weight:bold;">المجموع الفرعي</td>
                    <td id="subtotal">0.00</td>
                    <td></td>
                </tr>
                <tr>
                    <td colspan="3" style="text-align:left; font-weight:bold;">
                        ضريبة القيمة المضافة (%) <input type="number" name="vat_percentage" id="vat_percentage" value="5.00" step="0.01" style="width: 70px;">
                    </td>
                    <td id="vat_amount">0.00</td>
                    <td></td>
                </tr>
                <tr>
                    <td colspan="3" style="text-align:left; font-weight:bold; font-size: 1.2rem;">الإجمالي النهائي</td>
                    <td id="grand_total" style="font-weight:bold; font-size: 1.2rem;">0.00</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <hr class="hr">
    <button type="submit" class="btn btn-lg">حفظ الفاتورة</button>
</form>

<template id="item-row-template">
    <tr>
        <td><input type="text" name="items[description][]" class="input" placeholder="وصف الخدمة أو المنتج" required></td>
        <td><input type="number" name="items[quantity][]" class="input quantity" value="1.00" step="0.01" required></td>
        <td><input type="number" name="items[price][]" class="input price" value="0.00" step="0.01" required></td>
        <td><span class="row-total">0.00</span></td>
        <td><button type="button" class="btn btn-danger btn-sm" onclick="removeItem(this)">حذف</button></td>
    </tr>
</template>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const addItemBtn = document.getElementById('add-item-btn');
    const itemsTbody = document.getElementById('invoice-items');
    const itemTemplate = document.getElementById('item-row-template');
    const vatPercentageInput = document.getElementById('vat_percentage');

    function updateTotals() {
        let subtotal = 0;
        itemsTbody.querySelectorAll('tr').forEach(row => {
            const quantity = parseFloat(row.querySelector('.quantity').value) || 0;
            const price = parseFloat(row.querySelector('.price').value) || 0;
            const rowTotal = quantity * price;
            row.querySelector('.row-total').textContent = rowTotal.toFixed(2);
            subtotal += rowTotal;
        });

        const vatPercentage = parseFloat(vatPercentageInput.value) || 0;
        const vatAmount = subtotal * (vatPercentage / 100);
        const grandTotal = subtotal + vatAmount;

        document.getElementById('subtotal').textContent = subtotal.toFixed(2);
        document.getElementById('vat_amount').textContent = vatAmount.toFixed(2);
        document.getElementById('grand_total').textContent = grandTotal.toFixed(2);
    }

    function addItem() {
        const newRow = itemTemplate.content.cloneNode(true);
        itemsTbody.appendChild(newRow);
        updateTotals();
    }

    window.removeItem = function(button) {
        button.closest('tr').remove();
        updateTotals();
    }

    addItemBtn.addEventListener('click', addItem);
    itemsTbody.addEventListener('input', updateTotals);
    vatPercentageInput.addEventListener('input', updateTotals);
    
    addItem();
});
</script>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>