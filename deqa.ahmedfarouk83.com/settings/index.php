<?php
$page_title = 'الإعدادات العامة';
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../templates/header.php';

// حماية الصفحة للمدراء فقط
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    echo '<div class="container"><div class="alert danger">وصول مرفوض.</div></div>';
    require_once __DIR__ . '/../templates/footer.php';
    exit();
}

// متغيرات لرسائل النجاح أو الخطأ
$success_message = '';
$error_message = '';

// ===================================================================
// == دالة مساعدة لمعالجة رفع الصور
// ===================================================================
function handle_image_upload($file_input, $existing_path, &$error_message) {
    // المسار الذي سيتم حفظ الملفات فيه على الخادم
    $upload_dir = __DIR__ . '/../uploads/settings/';
    // الرابط الذي سيتم حفظه في قاعدة البيانات
    $upload_url_base = '/uploads/settings/';

    // التأكد من أن المجلد موجود وقابل للكتابة
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    // التحقق مما إذا تم رفع ملف جديد وبدون أخطاء
    if (isset($file_input) && $file_input['error'] === UPLOAD_ERR_OK) {
        $file_name = $file_input['name'];
        $file_tmp = $file_input['tmp_name'];
        
        // التحقق من أن الملف هو صورة
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        if (!in_array($file_input['type'], $allowed_types)) {
            $error_message .= "الملف '$file_name' ليس صورة صالحة. ";
            return $existing_path; // إرجاع المسار القديم في حالة الخطأ
        }

        // إنشاء اسم فريد للملف لمنع الكتابة فوق الملفات الموجودة
        $new_file_name = uniqid() . '-' . basename($file_name);
        $target_path = $upload_dir . $new_file_name;

        // نقل الملف المرفوع إلى المجلد المخصص
        if (move_uploaded_file($file_tmp, $target_path)) {
            // إذا كان هناك صورة قديمة، قم بحذفها (اختياري)
            if ($existing_path && file_exists(__DIR__ . '/..' . $existing_path)) {
                // unlink(__DIR__ . '/..' . $existing_path);
            }
            return $upload_url_base . $new_file_name; // إرجاع المسار الجديد
        } else {
            $error_message .= "فشل رفع الملف '$file_name'. ";
            return $existing_path;
        }
    }
    
    // إذا لم يتم رفع ملف جديد، احتفظ بالمسار القديم
    return $existing_path;
}

// ===================================================================
// == منطق حفظ البيانات عند إرسال النموذج (POST)
// ===================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        // 1. معالجة رفع الصور أولاً
        $header_image_path = handle_image_upload($_FILES['header_image'], $_POST['existing_header_image'], $error_message);
        $footer_image_path = handle_image_upload($_FILES['footer_image'], $_POST['existing_footer_image'], $error_message);

        // 2. تحديث جدول settings (معلومات الشركة ومسارات الصور)
        $stmt_settings = $pdo->prepare(
            "UPDATE settings SET 
                company_name = :company_name, 
                tax_number = :tax_number, 
                address = :address, 
                header_image_path = :header_image_path, 
                footer_image_path = :footer_image_path 
            WHERE id = 1"
        );
        $stmt_settings->execute([
            ':company_name' => $_POST['company_name'],
            ':tax_number' => $_POST['tax_number'],
            ':address' => $_POST['address'],
            ':header_image_path' => $header_image_path,
            ':footer_image_path' => $footer_image_path
        ]);

        // 3. تحديث جدول gl_settings (ربط الحسابات)
        $gl_keys_to_update = ['ar_acc', 'ap_acc', 'cash_acc', 'bank_acc', 'revenue_acc', 'expense_acc', 'vat_acc'];
        $stmt_gl = $pdo->prepare("UPDATE gl_settings SET v = :v WHERE k = :k");
        foreach ($gl_keys_to_update as $key) {
            $value = !empty($_POST[$key]) ? $_POST[$key] : null;
            $stmt_gl->execute([':v' => $value, ':k' => $key]);
        }
        
        $pdo->commit();
        $success_message = "تم حفظ الإعدادات بنجاح!";

    } catch (Exception $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        $error_message = "حدث خطأ أثناء حفظ الإعدادات: " . $e->getMessage();
    }
}

// ===================================================================
// == جلب البيانات لعرضها في النموذج
// ===================================================================
try {
    $all_accounts = $pdo->query("SELECT id, name, code FROM accounts WHERE is_active = 1 AND deleted_at IS NULL ORDER BY code ASC")->fetchAll();
    $company_settings = $pdo->query("SELECT * FROM settings WHERE id = 1")->fetch(PDO::FETCH_ASSOC) ?: [];
    $gl_settings = $pdo->query("SELECT k, v FROM gl_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
    $current_settings = array_merge($company_settings, $gl_settings);
} catch(Exception $e) {
    die("خطأ فادح عند جلب الإعدادات: " . $e->getMessage());
}
?>

<div class="toolbar">
    <h2>الإعدادات العامة</h2>
</div>

<?php if (!empty($success_message)): ?>
    <div class="alert success"><?php echo $success_message; ?></div>
<?php endif; ?>
<?php if (!empty($error_message)): ?>
    <div class="alert danger"><?php echo $error_message; ?></div>
<?php endif; ?>


<form action="index.php" method="POST" enctype="multipart/form-data">
    <div class="card mb-3">
        <div class="card-header"><h3 class="card-title">معلومات الشركة</h3></div>
        <div class="form-row">
            <div class="form-group"><label>اسم الشركة</label><input type="text" name="company_name" class="input" value="<?php echo htmlspecialchars($current_settings['company_name'] ?? ''); ?>"></div>
            <div class="form-group"><label>الرقم الضريبي</label><input type="text" name="tax_number" class="input" value="<?php echo htmlspecialchars($current_settings['tax_number'] ?? ''); ?>"></div>
        </div>
        <div class="form-group"><label>العنوان</label><textarea name="address" class="input"><?php echo htmlspecialchars($current_settings['address'] ?? ''); ?></textarea></div>
    </div>

    <div class="card mb-3">
        <div class="card-header"><h3 class="card-title">ربط الحسابات المحاسبية</h3></div>
        <div class="grid grid-3">
            <?php function render_account_select($name, $label, $accounts, $selectedValue) { ?>
                <div class="form-group">
                    <label for="<?php echo $name; ?>"><?php echo $label; ?></label>
                    <select id="<?php echo $name; ?>" name="<?php echo $name; ?>" class="input">
                        <option value="">-- اختر الحساب --</option>
                        <?php foreach ($accounts as $account): ?>
                            <option value="<?php echo $account['id']; ?>" <?php echo ($account['id'] == $selectedValue) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($account['code'] . ' - ' . $account['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php } ?>
            <?php render_account_select('ar_acc', 'حساب العملاء', $all_accounts, $current_settings['ar_acc'] ?? null); ?>
            <?php render_account_select('ap_acc', 'حساب الموردين', $all_accounts, $current_settings['ap_acc'] ?? null); ?>
            <?php render_account_select('cash_acc', 'حساب الصندوق', $all_accounts, $current_settings['cash_acc'] ?? null); ?>
            <?php render_account_select('bank_acc', 'حساب البنك', $all_accounts, $current_settings['bank_acc'] ?? null); ?>
            <?php render_account_select('revenue_acc', 'حساب الإيرادات', $all_accounts, $current_settings['revenue_acc'] ?? null); ?>
            <?php render_account_select('expense_acc', 'حساب المصروفات', $all_accounts, $current_settings['expense_acc'] ?? null); ?>
            <?php render_account_select('vat_acc', 'حساب ضريبة القيمة المضافة', $all_accounts, $current_settings['vat_acc'] ?? null); ?>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header"><h3 class="card-title">إعدادات الفواتير (الشعار)</h3></div>
        <div class="form-group">
            <label>شعار رأس الفاتورة (Header)</label>
            <input type="file" name="header_image" class="input">
            <input type="hidden" name="existing_header_image" value="<?php echo htmlspecialchars($current_settings['header_image_path'] ?? ''); ?>">
            <?php if (!empty($current_settings['header_image_path'])): ?>
                <div class="mt-2">
                    <img src="<?php echo htmlspecialchars($current_settings['header_image_path']); ?>" alt="Header Image" style="max-height: 80px; border: 1px solid #ddd; padding: 5px;">
                </div>
            <?php endif; ?>
        </div>
        <div class="form-group">
            <label>شعار تذييل الفاتورة (Footer)</label>
            <input type="file" name="footer_image" class="input">
            <input type="hidden" name="existing_footer_image" value="<?php echo htmlspecialchars($current_settings['footer_image_path'] ?? ''); ?>">
            <?php if (!empty($current_settings['footer_image_path'])): ?>
                <div class="mt-2">
                    <img src="<?php echo htmlspecialchars($current_settings['footer_image_path']); ?>" alt="Footer Image" style="max-height: 80px; border: 1px solid #ddd; padding: 5px;">
                </div>
            <?php endif; ?>
        </div>
    </div>

    <hr class="hr">
    <button type="submit" class="btn btn-lg">حفظ الإعدادات</button>
</form>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>