<?php
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../lib/auth.php';

// --- 1. معالجة طلب الحفظ (POST) في أعلى الملف ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // استلام البيانات من الفورم
    $name = $_POST['name'];
    $phone = $_POST['phone'] ?? null;
    $email = $_POST['email'] ?? null;
    $address = $_POST['address'] ?? null;
    $car_plate = $_POST['car_plate'] ?? null;
    $notes = $_POST['notes'] ?? null;
    
    // بدء معاملة قاعدة البيانات لضمان تنفيذ العمليتين معًا
    $pdo->beginTransaction();
    try {
        // الخطوة أ: إنشاء حساب فرعي للعميل في شجرة الحسابات
        // نفترض أن حساب "الذمم المدينة" الرئيسي له ID = 11
        $parent_account_id = 11;
        
        // إيجاد آخر كود للحسابات الفرعية تحت الذمم المدينة لإنشاء كود جديد
        $stmt_code = $pdo->prepare("SELECT MAX(CAST(code AS UNSIGNED)) FROM accounts WHERE parent_id = ?");
        $stmt_code->execute([$parent_account_id]);
        $last_code = $stmt_code->fetchColumn();
        
        // إذا كان هناك أكواد سابقة، قم بزيادتها، وإلا ابدأ من كود جديد
        // نفترض أن كود الذمم المدينة هو 1103، لذا أول عميل سيكون 1103001
        $parent_code = '1103'; 
        $new_code = $last_code ? $last_code + 1 : (int)($parent_code . '001');

        $stmt_acc = $pdo->prepare(
            "INSERT INTO accounts (code, name, type, parent_id, is_active) VALUES (?, ?, 'asset', ?, 1)"
        );
        $stmt_acc->execute([$new_code, $name, $parent_account_id]);
        $account_id = $pdo->lastInsertId();

        // الخطوة ب: إضافة العميل وربطه بالحساب الجديد
        $stmt_cust = $pdo->prepare(
            "INSERT INTO customers (name, phone, email, address, car_plate, notes, account_id, branch_id) 
             VALUES (?, ?, ?, ?, ?, ?, ?, 1)" // نفترض أن branch_id هو 1
        );
        $stmt_cust->execute([$name, $phone, $email, $address, $car_plate, $notes, $account_id]);
        
        // إذا نجحت العمليتان، قم بتأكيد الحفظ
        $pdo->commit();
        
        // الخطوة ج: إعادة التوجيه إلى قائمة العملاء مع رسالة نجاح
        header("Location: /customers/list.php?status=added_ok");
        exit();

    } catch (Exception $e) {
        // إذا فشلت أي عملية، قم بالتراجع عن كل شيء
        $pdo->rollBack();
        // إعداد رسالة خطأ لعرضها في الفورم
        $error_message = "فشلت إضافة العميل: " . $e->getMessage();
    }
}

// --- 2. تجهيز البيانات لعرض الصفحة ---
$page_title = 'إضافة عميل جديد';

// --- 3. عرض الـ HTML ---
require_once __DIR__ . '/../templates/header.php';
?>

<div class="container">
    <div class="toolbar">
        <h2>إضافة عميل جديد</h2>
        <a href="/customers/list.php" class="btn btn-outline">&larr; العودة للقائمة</a>
    </div>

    <?php if (isset($error_message)): ?>
        <div class="alert danger"><?php echo $error_message; ?></div>
    <?php endif; ?>

    <div class="card">
        <form action="" method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label for="name">اسم العميل</label>
                    <input type="text" id="name" name="name" class="input" required>
                </div>
                <div class="form-group">
                    <label for="phone">رقم الهاتف</label>
                    <input type="text" id="phone" name="phone" class="input">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="email">البريد الإلكتروني</label>
                    <input type="email" id="email" name="email" class="input">
                </div>
                <div class="form-group">
                    <label for="car_plate">رقم لوحة السيارة</label>
                    <input type="text" id="car_plate" name="car_plate" class="input">
                </div>
            </div>
            <div class="form-group">
                <label for="address">العنوان</label>
                <input type="text" id="address" name="address" class="input">
            </div>
            <div class="form-group">
                <label for="notes">ملاحظات</label>
                <textarea id="notes" name="notes" class="input" rows="3"></textarea>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn">حفظ العميل</button>
            </div>
        </form>
    </div>
</div>

<?php
require_once __DIR__ . '/../templates/footer.php';
?>