<?php
require_once __DIR__ . '/../config/connect.php';
header('Content-Type: application/json');

// Receive all data from the form
$name = $_POST['name'] ?? '';
$phone = $_POST['phone'] ?? '';
$car_plate = $_POST['car_plate'] ?? '';
$email = $_POST['email'] ?? null;
$address = $_POST['address'] ?? null;
$notes = $_POST['notes'] ?? null;

if (empty($name) || empty($phone)) {
    echo json_encode(['success' => false, 'message' => 'Name and phone are required fields.']);
    exit();
}

$pdo->beginTransaction();
try {
    // 1. Get the main "Accounts Receivable" account info from settings
    $stmt = $pdo->query("SELECT v FROM gl_settings WHERE k = 'ar_acc'");
    $ar_account_id = $stmt->fetchColumn();

    if (!$ar_account_id) {
        throw new Exception("The main Accounts Receivable account is not defined in the General Settings.");
    }

    $stmt = $pdo->prepare("SELECT code FROM accounts WHERE id = ?");
    $stmt->execute([$ar_account_id]);
    $ar_account_code = $stmt->fetchColumn();

    // 2. Create a new sub-account code for the customer
    $stmt = $pdo->prepare("SELECT MAX(code) FROM accounts WHERE parent_id = ?");
    $stmt->execute([$ar_account_id]);
    $last_child_code = $stmt->fetchColumn();
    $new_account_code = $last_child_code ? (string)((int)$last_child_code + 1) : $ar_account_code . '001';

    // 3. Add the new account to the chart of accounts (type: asset)
    $stmt = $pdo->prepare("INSERT INTO accounts (code, name, type, parent_id, is_active) VALUES (?, ?, 'asset', ?, 1)");
    $stmt->execute([$new_account_code, $name, $ar_account_id]);
    $new_account_id = $pdo->lastInsertId();

    // 4. Add the customer and link them to the new account
    $stmt_cust = $pdo->prepare(
        "INSERT INTO customers (branch_id, account_id, name, phone, car_plate, email, address, notes, created_at) 
         VALUES (1, :account_id, :name, :phone, :car_plate, :email, :address, :notes, NOW())"
    );
    $stmt_cust->execute([
        ':account_id'  => $new_account_id,
        ':name'        => $name,
        ':phone'       => $phone,
        ':car_plate'   => $car_plate,
        ':email'       => $email,
        ':address'     => $address,
        ':notes'       => $notes,
    ]);
    $new_customer_id = $pdo->lastInsertId();

    $pdo->commit();
    echo json_encode(['success' => true, 'customer' => ['id' => $new_customer_id, 'name' => $name, 'phone' => $phone]]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>