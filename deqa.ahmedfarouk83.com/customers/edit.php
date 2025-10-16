<?php
require_once __DIR__ . '/../config/connect.php';

// التأكد من وجود ID في الرابط
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('خطأ: معرّف العميل غير صحيح.');
}
$customer_id = $_GET['id'];

// التعامل مع تحديث البيانات عند إرسال النموذج
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    // ... باقي الحقول
    
    // تحديث البيانات في قاعدة البيانات
    $stmt = $pdo->prepare("UPDATE customers SET name = :name, phone = :phone, car_plate = :car_plate, email = :email, address = :address, notes = :notes WHERE id = :id");
    $stmt->execute([
        ':name' => $name,
        ':phone' => $phone,
        ':car_plate' => $_POST['car_plate'],
        ':email' => $_POST['email'],
        ':address' => $_POST['address'],
        ':notes' => $_POST['notes'],
        ':id' => $customer_id
    ]);
    
    // إعادة التوجيه إلى قائمة العملاء بعد التحديث
   header("Location: /customers/list.php?status=updated_ok");
    exit();
}

// جلب بيانات العميل الحالية لعرضها في النموذج
$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$customer_id]);
$customer = $stmt->fetch();

if (!$customer) {
    die('العميل غير موجود.');
}

$page_title = 'تعديل بيانات العميل';
require_once __DIR__ . '/../templates/header.php';
?>

<div class="toolbar">
    <h2>تعديل بيانات: <?php echo htmlspecialchars($customer['name']); ?></h2>
    <div class="spacer"></div>
    <a href="/customers/list.php" class="btn btn-outline"> &larr; العودة للقائمة</a>
</div>

<div class="card">
    <form action="edit.php?id=<?php echo $customer['id']; ?>" method="POST">
        <div class="form-row">
            <div class="form-group">
                <label for="name">اسم العميل</label>
                <input type="text" id="name" name="name" class="input" value="<?php echo htmlspecialchars($customer['name']); ?>" required>
            </div>
            <div class="form-group">
                <label for="phone">رقم الهاتف</label>
                <input type="text" id="phone" name="phone" class="input" value="<?php echo htmlspecialchars($customer['phone']); ?>" required>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="car_plate">رقم لوحة السيارة</label>
                <input type="text" id="car_plate" name="car_plate" class="input" value="<?php echo htmlspecialchars($customer['car_plate']); ?>">
            </div>
            <div class="form-group">
                <label for="email">البريد الإلكتروني</label>
                <input type="email" id="email" name="email" class="input" value="<?php echo htmlspecialchars($customer['email']); ?>">
            </div>
        </div>
        <div class="form-group">
            <label for="address">العنوان</label>
            <textarea id="address" name="address" class="input"><?php echo htmlspecialchars($customer['address']); ?></textarea>
        </div>
        <div class="form-group">
            <label for="notes">ملاحظات</label>
            <textarea id="notes" name="notes" class="input"><?php echo htmlspecialchars($customer['notes']); ?></textarea>
        </div>
        <hr class="hr">
        <button type="submit" class="btn">حفظ التعديلات</button>
    </form>
</div>

<?php
require_once __DIR__ . '/../templates/footer.php';
?>