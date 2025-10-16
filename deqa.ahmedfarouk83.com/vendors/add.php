<?php
// --- 1. المعالجة أولاً ---
// تضمين الملفات الأساسية
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../lib/auth.php';

// التحقق من تسجيل الدخول
if (!is_logged_in()) {
    header('Location: /auth/login.php');
    exit();
}

$error_message = '';

// التعامل مع بيانات النموذج المرسلة قبل طباعة أي شيء
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $email = $_POST['email'] ?? null;
    $address = $_POST['address'] ?? null;

    if (empty($name)) {
        $error_message = 'اسم المورد حقل إلزامي.';
    } else {
        $pdo->beginTransaction();
        try {
            // جلب معلومات حساب "الذمم الدائنة" الرئيسي
            $stmt = $pdo->query("SELECT v FROM gl_settings WHERE k = 'ap_acc'");
            $ap_account_id = $stmt->fetchColumn();

            if (!$ap_account_id) {
                throw new Exception("حساب الموردين (الذمم الدائنة) غير محدد في الإعدادات العامة.");
            }

            $stmt = $pdo->prepare("SELECT code FROM accounts WHERE id = ?");
            $stmt->execute([$ap_account_id]);
            $ap_account_code = $stmt->fetchColumn();

            // إنشاء كود جديد للحساب الفرعي
            $stmt = $pdo->prepare("SELECT MAX(code) FROM accounts WHERE parent_id = ?");
            $stmt->execute([$ap_account_id]);
            $last_child_code = $stmt->fetchColumn();
            $new_account_code = $last_child_code ? (string)((int)$last_child_code + 1) : $ap_account_code . '001';

            // إضافة الحساب الجديد في شجرة الحسابات
            $stmt = $pdo->prepare("INSERT INTO accounts (code, name, type, parent_id, is_active) VALUES (?, ?, 'liability', ?, 1)");
            $stmt->execute([$new_account_code, $name, $ap_account_id]);
            $new_account_id = $pdo->lastInsertId();

            // إضافة المورد وربطه بالحساب الجديد
            $stmt = $pdo->prepare("INSERT INTO vendors (account_id, name, phone, email, address, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$new_account_id, $name, $phone, $email, $address]);

            $pdo->commit();

            // الآن أمر التوجيه سيعمل بنجاح
            header("Location: /vendors/list.php?status=added");
            exit();

        } catch (Exception $e) {
            $pdo->rollBack();
            $error_message = 'حدث خطأ: ' . $e->getMessage();
        }
    }
}

// --- 2. الآن نبدأ بطباعة HTML ---
$page_title = 'إضافة مورد جديد';
require_once __DIR__ . '/../templates/header.php';
?>

<div class="toolbar">
    <h2>إضافة مورد جديد</h2>
    <div class="spacer"></div>
    <a href="/vendors/list.php" class="btn btn-outline"> &larr; العودة لقائمة الموردين</a>
</div>

<div class="card">
    <form action="add.php" method="POST">
        <?php if ($error_message): ?>
            <div class="alert danger"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <div class="form-row">
            <div class="form-group">
                <label for="name">اسم المورد (إلزامي)</label>
                <input type="text" id="name" name="name" class="input" required>
            </div>
            <div class="form-group">
                <label for="phone">رقم الهاتف</label>
                <input type="text" id="phone" name="phone" class="input">
            </div>
        </div>

        <div class="form-group">
            <label for="email">البريد الإلكتروني</label>
            <input type="email" id="email" name="email" class="input">
        </div>

        <div class="form-group">
            <label for="address">العنوان</label>
            <textarea id="address" name="address" class="input" rows="3"></textarea>
        </div>

        <hr class="hr">
        <button type="submit" class="btn">حفظ المورد</button>
    </form>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>