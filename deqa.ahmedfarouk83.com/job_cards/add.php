<?php
$page_title = 'فتح بطاقة عمل جديدة';
require_once __DIR__ . '/../config/connect.php';

// اختيار الهيدر المناسب بناءً على دور المستخدم
if (session_status() === PHP_SESSION_NONE) session_start();
$header_file = (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'supervisor') ? 'header_supervisor.php' : 'header.php';
require_once __DIR__ . '/../templates/' . $header_file;

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_id = $_POST['customer_id'] ?? null;
    
    if (empty($customer_id)) {
        $error_message = 'خطأ: يرجى اختيار عميل من قائمة البحث.';
    } else {
        $stmt_cust = $pdo->prepare("SELECT name, car_plate FROM customers WHERE id = ?");
        $stmt_cust->execute([$customer_id]);
        $customer = $stmt_cust->fetch();

        if (!$customer) {
            $error_message = 'خطأ: العميل المختار غير موجود في قاعدة البيانات.';
        } else {
            $vehicle_info = $customer['name'] . ' - ' . $customer['car_plate'];

            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO job_cards (customer_id, vehicle_info, date_received, date_delivery_expected, reported_faults, expected_amount, created_by, status) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, 'تحت الفحص')"
                );
                $stmt->execute([
                    $customer_id,
                    $vehicle_info,
                    $_POST['date_received'],
                    $_POST['date_delivery_expected'],
                    $_POST['reported_faults'],
                    $_POST['expected_amount'],
                    $_SESSION['user_id']
                ]);
                $new_job_id = $pdo->lastInsertId();
                
                $success_message = "تم فتح بطاقة العمل بنجاح برقم #" . $new_job_id;

            } catch (Exception $e) {
                $error_message = "حدث خطأ أثناء الحفظ: " . $e->getMessage();
            }
        }
    }
}
?>

<div class="toolbar">
    <h2>فتح بطاقة عمل جديدة</h2>
    <div class="spacer"></div>
    <a href="/supervisor_dashboard.php" class="btn btn-outline">&larr; العودة للوحة التحكم</a>
</div>

<div class="card">
    <form action="add.php" method="POST">

        <?php if ($success_message): ?>
            <div class="alert success"><?php echo $success_message; ?></div>
        <?php endif; ?>
        <?php if ($error_message): ?>
            <div class="alert danger"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <div class="form-row">
            <div class="form-group">
                <label for="customer_name">العميل والسيارة</label>
                <div class="input-group">
                    <input type="text" id="customer_name" class="input" placeholder="-- انقر للبحث عن عميل --" readonly required>
                    <input type="hidden" name="customer_id" id="customer_id">
                    <button type="button" class="btn" id="open-customer-search-modal">بحث</button>
                </div>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="date_received">تاريخ الاستلام</label>
                <input type="date" name="date_received" class="input" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <div class="form-group">
                <label for="date_delivery_expected">تاريخ التسليم المتوقع</label>
                <input type="date" name="date_delivery_expected" class="input">
            </div>
        </div>
        <div class="form-group">
            <label for="reported_faults">شكوى العميل / الأعطال المطلوبة</label>
            <textarea name="reported_faults" class="input" rows="4" required></textarea>
        </div>
        <div class="form-group">
            <label for="expected_amount">المبلغ المتوقع (تقديري)</label>
            <input type="number" name="expected_amount" class="input" step="any" placeholder="0.00">
        </div>
        <hr>
        <button type="submit" class="btn">حفظ وفتح بطاقة العمل</button>
    </form>
</div>

<div class="modal-backdrop" id="customer-search-modal">
    <div class="modal" style="width: 800px; max-width: 90vw;">
        <div class="modal-header">
            <h3 class="modal-title">البحث عن عميل</h3>
            <button type="button" class="btn-close" data-close-modal>&times;</button>
        </div>
        <div class="modal-body">
            <div class="toolbar">
                <input type="search" id="customer-search-input" class="input" placeholder="ابحث بالاسم أو الهاتف...">
                <button type="button" id="open-add-customer-modal" class="btn">+</button>
            </div>
            <div class="table-wrap" style="max-height: 300px; overflow-y: auto;">
                <table class="table">
                    <thead><tr><th>الاسم</th><th>الهاتف</th><th></th></tr></thead>
                    <tbody id="customer-search-results"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<div class="modal-backdrop" id="add-customer-modal">
    <div class="modal" style="width: 800px; max-width: 90vw;">
        <form id="add-customer-form">
            <div class="modal-header">
                <h3 class="modal-title">إضافة عميل جديد</h3>
                <button type="button" class="btn-close" data-close-modal>&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group"><label>اسم العميل (إلزامي)</label><input type="text" name="name" class="input" required></div>
                    <div class="form-group"><label>رقم الهاتف (إلزامي)</label><input type="text" name="phone" class="input" required></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>رقم لوحة السيارة</label><input type="text" name="car_plate" class="input"></div>
                    <div class="form-group"><label>البريد الإلكتروني</label><input type="email" name="email" class="input"></div>
                </div>
                <div class="form-group"><label>العنوان</label><textarea name="address" class="input" rows="2"></textarea></div>
                <div class="form-group"><label>ملاحظات</label><textarea name="notes" class="input" rows="2"></textarea></div>
                <div id="add-customer-error" class="alert danger" style="display:none;"></div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn">حفظ العميل</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const customerSearchModal = document.getElementById('customer-search-modal');
    const addCustomerModal = document.getElementById('add-customer-modal');
    const customerNameInput = document.getElementById('customer_name');
    const customerIdInput = document.getElementById('customer_id');
    const searchResultsTbody = document.getElementById('customer-search-results');
    const searchInput = document.getElementById('customer-search-input');

    document.getElementById('open-customer-search-modal').addEventListener('click', () => {
        customerSearchModal.classList.add('open');
        loadCustomers();
    });
    document.getElementById('open-add-customer-modal').addEventListener('click', () => {
        addCustomerModal.classList.add('open');
    });
    document.querySelectorAll('[data-close-modal]').forEach(btn => {
        btn.addEventListener('click', () => {
            btn.closest('.modal-backdrop').classList.remove('open');
        });
    });
    async function loadCustomers(term = '') {
        try {
            const response = await fetch(`/api/search_customers.php?term=${encodeURIComponent(term)}`);
            const customers = await response.json();
            searchResultsTbody.innerHTML = '';
            customers.forEach(customer => {
                const row = document.createElement('tr');
                let displayName = `${customer.name} (${customer.car_plate || 'لا يوجد لوحة'})`;
                row.innerHTML = `
                    <td>${customer.name}</td>
                    <td>${customer.phone}</td>
                    <td><button type="button" class="btn btn-sm select-customer-btn" data-id="${customer.id}" data-name="${displayName}">اختيار</button></td>
                `;
                searchResultsTbody.appendChild(row);
            });
        } catch (error) { console.error('Failed to load customers:', error); }
    }
    searchInput.addEventListener('input', () => loadCustomers(searchInput.value));
    searchResultsTbody.addEventListener('click', (e) => {
        if (e.target.classList.contains('select-customer-btn')) {
            customerIdInput.value = e.target.dataset.id;
            customerNameInput.value = e.target.dataset.name;
            customerSearchModal.classList.remove('open');
        }
    });
    document.getElementById('add-customer-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const errorDiv = document.getElementById('add-customer-error');
        const formData = new FormData(e.target);
        try {
            const response = await fetch('/api/add_customer.php', { method: 'POST', body: formData });
            const result = await response.json();
            if (result.success) {
                e.target.reset();
                errorDiv.style.display = 'none';
                addCustomerModal.classList.remove('open');
                const newCustomer = result.customer;
                customerIdInput.value = newCustomer.id;
                customerNameInput.value = `${newCustomer.name} (${formData.get('car_plate') || ''})`;
                customerSearchModal.classList.remove('open');
            } else {
                errorDiv.textContent = result.message || 'حدث خطأ غير متوقع.';
                errorDiv.style.display = 'block';
            }
        } catch (error) { console.error('Failed to add customer:', error); }
    });
});
</script>

<style>
.btn-close { background: none; border: none; font-size: 1.5rem; cursor: pointer; }
</style>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>