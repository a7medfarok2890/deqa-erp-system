<?php
require_once __DIR__ . '/../config/connect.php';

// التأكد من وجود ID في الرابط وأنه رقم
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('خطأ: معرّف الحساب غير صحيح.');
}
$account_id = $_GET['id'];

// جلب جميع الحسابات الأخرى لاستخدامها في قائمة "الحساب الرئيسي"
// نستثني الحساب الحالي وأي حسابات فرعية تابعة له لمنع الحلقات اللانهائية
$stmt = $pdo->prepare("SELECT id, name, code FROM accounts WHERE id != ? AND (parent_id != ? OR parent_id IS NULL) AND deleted_at IS NULL ORDER BY code ASC");
$stmt->execute([$account_id, $account_id]);
$all_accounts = $stmt->fetchAll();

// التعامل مع تحديث البيانات عند إرسال النموذج
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = $_POST['code'];
    $name = $_POST['name'];
    $type = $_POST['type'];
    $parent_id = !empty($_POST['parent_id']) ? $_POST['parent_id'] : null;

    // تحديث البيانات في قاعدة البيانات
    $stmt = $pdo->prepare("UPDATE accounts SET code = ?, name = ?, type = ?, parent_id = ? WHERE id = ?");
    $stmt->execute([$code, $name, $type, $parent_id, $account_id]);
    
    // إعادة التوجيه إلى قائمة الحسابات بعد التحديث
    header("Location: /accounts/list.php?status=updated");
    exit();
}

// جلب بيانات الحساب الحالية لعرضها في النموذج
$stmt = $pdo->prepare("SELECT * FROM accounts WHERE id = ?");
$stmt->execute([$account_id]);
$account = $stmt->fetch();

if (!$account) {
    die('الحساب غير موجود.');
}

$page_title = 'تعديل الحساب';
require_once __DIR__ . '/../templates/header.php';
?>

<div class="toolbar">
    <h2>تعديل الحساب: <?php echo htmlspecialchars($account['name']); ?></h2>
    <div class="spacer"></div>
    <a href="/accounts/list.php" class="btn btn-outline"> &larr; العودة إلى شجرة الحسابات</a>
</div>

<div class="card">
    <form action="edit.php?id=<?php echo $account['id']; ?>" method="POST">
        <div class="form-row">
            <div class="form-group">
                <label for="code">رقم الحساب</label>
                <input type="text" id="code" name="code" class="input" value="<?php echo htmlspecialchars($account['code']); ?>" required>
            </div>
            <div class="form-group">
                <label for="name">اسم الحساب</label>
                <input type="text" id="name" name="name" class="input" value="<?php echo htmlspecialchars($account['name']); ?>" required>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="type">نوع الحساب</label>
                <select id="type" name="type" class="input" required>
                    <option value="asset" <?php echo ($account['type'] == 'asset') ? 'selected' : ''; ?>>أصل</option>
                    <option value="liability" <?php echo ($account['type'] == 'liability') ? 'selected' : ''; ?>>التزام</option>
                    <option value="equity" <?php echo ($account['type'] == 'equity') ? 'selected' : ''; ?>>حقوق ملكية</option>
                    <option value="revenue" <?php echo ($account['type'] == 'revenue') ? 'selected' : ''; ?>>إيراد</option>
                    <option value="expense" <?php echo ($account['type'] == 'expense') ? 'selected' : ''; ?>>مصروف</option>
                </select>
            </div>
            <div class="form-group">
                <label for="parent_id">الحساب الرئيسي</label>
                <select id="parent_id" name="parent_id" class="input">
                    <option value="">-- لا يوجد --</option>
                    <?php foreach ($all_accounts as $parent_option): ?>
                        <option value="<?php echo $parent_option['id']; ?>" <?php echo ($account['parent_id'] == $parent_option['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($parent_option['code'] . ' - ' . $parent_option['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <hr class="hr">
        <button type="submit" class="btn">حفظ التعديلات</button>
    </form>
</div>

<?php
require_once __DIR__ . '/../templates/footer.php';
?>