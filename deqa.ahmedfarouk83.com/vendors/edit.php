<?php
require_once __DIR__ . '/../config/connect.php';

// Check for a valid vendor ID in the URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('Invalid vendor ID provided.');
}
$vendor_id = $_GET['id'];

// Handle the form submission to update the vendor
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $email = $_POST['email'] ?? null;
    $address = $_POST['address'] ?? null;
    $account_id = $_POST['account_id'] ?? null; // The linked account ID

    if (empty($name)) {
        // Handle error, though the 'required' attribute on the input should prevent this
        die('Vendor name is required.');
    } else {
        $pdo->beginTransaction();
        try {
            // Step 1: Update the vendor's details in the 'vendors' table
            $stmt = $pdo->prepare("UPDATE vendors SET name = ?, phone = ?, email = ?, address = ? WHERE id = ?");
            $stmt->execute([$name, $phone, $email, $address, $vendor_id]);

            // Step 2: Update the vendor's name in the 'accounts' table for consistency
            if ($account_id) {
                $stmt = $pdo->prepare("UPDATE accounts SET name = ? WHERE id = ?");
                $stmt->execute([$name, $account_id]);
            }

            $pdo->commit();
            header("Location: /vendors/list.php?status=updated");
            exit();

        } catch (Exception $e) {
            $pdo->rollBack();
            die("An error occurred while updating the vendor: " . $e->getMessage());
        }
    }
}

// Fetch the current vendor's data to display in the form
$stmt = $pdo->prepare("SELECT * FROM vendors WHERE id = ?");
$stmt->execute([$vendor_id]);
$vendor = $stmt->fetch();

if (!$vendor) {
    die('Vendor not found.');
}

$page_title = 'تعديل بيانات المورد';
require_once __DIR__ . '/../templates/header.php';
?>

<div class="toolbar">
    <h2>تعديل بيانات: <?php echo htmlspecialchars($vendor['name']); ?></h2>
    <div class="spacer"></div>
    <a href="/vendors/list.php" class="btn btn-outline"> &larr; العودة للقائمة</a>
</div>

<div class="card">
    <form action="edit.php?id=<?php echo $vendor['id']; ?>" method="POST">
        <input type="hidden" name="account_id" value="<?php echo $vendor['account_id']; ?>">

        <div class="form-row">
            <div class="form-group">
                <label for="name">اسم المورد (إلزامي)</label>
                <input type="text" id="name" name="name" class="input" value="<?php echo htmlspecialchars($vendor['name']); ?>" required>
            </div>
            <div class="form-group">
                <label for="phone">رقم الهاتف</label>
                <input type="text" id="phone" name="phone" class="input" value="<?php echo htmlspecialchars($vendor['phone']); ?>">
            </div>
        </div>

        <div class="form-group">
            <label for="email">البريد الإلكتروني</label>
            <input type="email" id="email" name="email" class="input" value="<?php echo htmlspecialchars($vendor['email']); ?>">
        </div>

        <div class="form-group">
            <label for="address">العنوان</label>
            <textarea id="address" name="address" class="input" rows="3"><?php echo htmlspecialchars($vendor['address']); ?></textarea>
        </div>

        <hr class="hr">
        <button type="submit" class="btn">حفظ التعديلات</button>
    </form>
</div>

<?php
require_once __DIR__ . '/../templates/footer.php';
?>