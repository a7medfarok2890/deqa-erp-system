<?php
require_once __DIR__ . '/../config/connect.php';

$error_message = '';
$success_message = '';

// جلب جميع الحسابات لاستخدامها في القائمة والمنطق البرمجي
$stmt = $pdo->query("SELECT id, name, code, parent_id FROM accounts WHERE is_active = 1 AND deleted_at IS NULL ORDER BY code ASC");
$all_accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = $_POST['code'] ?? '';
    $name = $_POST['name'] ?? '';
    $type = $_POST['type'] ?? '';
    $parent_id = !empty($_POST['parent_id']) ? $_POST['parent_id'] : null;

    if (empty($code) || empty($name) || empty($type)) {
        $error_message = 'يرجى ملء جميع الحقول الإلزامية.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO accounts (code, name, type, parent_id) VALUES (:code, :name, :type, :parent_id)");
            $stmt->execute([
                ':code' => $code,
                ':name' => $name,
                ':type' => $type,
                ':parent_id' => $parent_id
            ]);
            // إعادة تحميل القائمة بعد الإضافة
            header("Location: add.php?success=1");
            exit();

        } catch (PDOException $e) {
            if ($e->errorInfo[1] == 1062) {
                $error_message = 'رقم الحساب موجود بالفعل. يرجى اختيار رقم آخر.';
            } else {
                $error_message = 'حدث خطأ في قاعدة البيانات: ' . $e->getMessage();
            }
        }
    }
}

// عرض رسالة النجاح بعد إعادة التوجيه
if (isset($_GET['success'])) {
    $success_message = 'تمت إضافة الحساب بنجاح! يمكنك إضافة حساب آخر.';
}


$page_title = 'إضافة حساب جديد';
require_once __DIR__ . '/../templates/header.php';
?>

<div class="toolbar">
    <h2>إضافة حساب جديد</h2>
    <div class="spacer"></div>
    <a href="/accounts/list.php" class="btn btn-outline"> &larr; العودة إلى شجرة الحسابات</a>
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
                <label for="parent_id">الحساب الرئيسي (اختياري)</label>
                <select id="parent_id" name="parent_id" class="input">
                    <option value="">-- لا يوجد (حساب رئيسي) --</option>
                    <?php foreach ($all_accounts as $account): ?>
                        <option value="<?php echo $account['id']; ?>">
                            <?php echo htmlspecialchars($account['code'] . ' - ' . $account['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="code">رقم الحساب (إلزامي)</label>
                <input type="text" id="code" name="code" class="input" required>
                <small class="help">سيتم تكويده تلقائيًا عند اختيار حساب رئيسي.</small>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="name">اسم الحساب (إلزامي)</label>
                <input type="text" id="name" name="name" class="input" required>
            </div>
            <div class="form-group">
                <label for="type">نوع الحساب (إلزامي)</label>
                <select id="type" name="type" class="input" required>
                    <option value="">-- اختر النوع --</option>
                    <option value="asset">أصل</option>
                    <option value="liability">التزام</option>
                    <option value="equity">حقوق ملكية</option>
                    <option value="revenue">إيراد</option>
                    <option value="expense">مصروف</option>
                </select>
            </div>
        </div>

        <hr class="hr">
        <button type="submit" class="btn">حفظ الحساب</button>
    </form>
</div>

<script>
    // 1. الحصول على بيانات الحسابات من PHP وتحويلها إلى JSON
    const accountsData = <?php echo json_encode($all_accounts); ?>;

    // 2. الحصول على عناصر النموذج
    const parentSelect = document.getElementById('parent_id');
    const codeInput = document.getElementById('code');
    const typeSelect = document.getElementById('type');

    // 3. إضافة مستمع حدث "change" لقائمة الحسابات الرئيسية
    parentSelect.addEventListener('change', function() {
        const selectedParentId = this.value;

        // الحالة (ج): إذا لم يتم اختيار حساب رئيسي
        if (!selectedParentId) {
            codeInput.value = '';
            codeInput.readOnly = false; // السماح بالكتابة
            typeSelect.value = ''; // تفريغ نوع الحساب
            return;
        }

        // البحث عن بيانات الحساب الرئيسي المختار
        const parentAccount = accountsData.find(acc => acc.id == selectedParentId);
        if (!parentAccount) return;

        // جلب نوع الحساب تلقائياً من الحساب الرئيسي
        typeSelect.value = parentAccount.type;

        // البحث عن جميع الحسابات الفرعية التابعة للحساب الرئيسي المختار
        const children = accountsData.filter(acc => acc.parent_id == selectedParentId);

        let newCode = '';

        // الحالة (أ): إذا لم يكن هناك حسابات فرعية
        if (children.length === 0) {
            newCode = parentAccount.code + '001';
            codeInput.readOnly = false; // السماح بتعديل الكود المقترح
            codeInput.placeholder = 'كود مقترح، يمكنك تعديله';
        } 
        // الحالة (ب): إذا كان هناك حسابات فرعية
        else {
            // البحث عن أعلى كود بين الحسابات الفرعية
            let lastCode = '0';
            children.forEach(child => {
                if (child.code > lastCode) {
                    lastCode = child.code;
                }
            });
            
            // زيادة آخر كود بمقدار 1
            newCode = parseInt(lastCode) + 1;
            
            codeInput.readOnly = true; // قفل حقل الكود ومنع الكتابة فيه
            codeInput.placeholder = 'تم التكويد تلقائيًا';
        }

        // وضع الكود الجديد في حقل الإدخال
        codeInput.value = String(newCode);
    });
</script>


<?php
require_once __DIR__ . '/../templates/footer.php';
?>