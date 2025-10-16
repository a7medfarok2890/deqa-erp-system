<?php
// 1. تضمين الملفات وجلب البيانات (بدون أي هيدر أو فوتر)
session_start();
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../lib/auth.php';

// حماية الصفحة
if (!is_logged_in()) {
    die('Please log in.');
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('Invalid invoice ID.');
}
$invoice_id = $_GET['id'];

try {
    $settings_stmt = $pdo->query("SELECT * FROM settings WHERE id = 1");
    $settings = $settings_stmt->fetch(PDO::FETCH_ASSOC) ?: [];

    $stmt = $pdo->prepare("SELECT i.*, c.name AS customer_name, c.phone AS customer_phone, c.address AS customer_address
                           FROM invoices i
                           JOIN customers c ON i.customer_id = c.id
                           WHERE i.id = ?");
    $stmt->execute([$invoice_id]);
    $invoice = $stmt->fetch();

    if (!$invoice) {
        die('Invoice not found.');
    }

    $items_stmt = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id = ?");
    $items_stmt->execute([$invoice_id]);
    $items = $items_stmt->fetchAll();

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>طباعة فاتورة #<?php echo $invoice['id']; ?></title>
    <link rel="stylesheet" href="/style.css"> <style>
        body { background-color: #fff !important; }
        .invoice-box {
            max-width: 850px; margin: 0 auto; padding: 20px;
            font-family: 'Cairo', sans-serif; color: #333;
            display: flex; flex-direction: column; min-height: 98vh;
        }
        .invoice-body { flex-grow: 1; }
        .invoice-header-img, .invoice-footer-img { width: 100%; object-fit: contain; flex-shrink: 0; }
        .invoice-header-img { max-height: 150px; margin-bottom: 20px; }
        .invoice-footer-img { max-height: 100px; margin-top: 20px; }
        .info-section { display: flex; justify-content: space-between; margin-bottom: 30px; padding-bottom: 20px; border-bottom: 1px solid #eee; }
        .info-block h4 { margin-top: 0; margin-bottom: 8px; font-weight: bold; }
        .info-block p { margin: 0; line-height: 1.6; }
        .invoice-main-title { text-align: center; font-size: 2.2rem; font-weight: bold; color: #000; margin-bottom: 30px; }
        .invoice-table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        .invoice-table thead th { background-color: #333 !important; color: #fff !important; padding: 12px; -webkit-print-color-adjust: exact; }
        .invoice-table tbody td { padding: 12px; border-bottom: 1px solid #eee; }
        .totals-summary { width: 50%; margin-right: auto; margin-left: 0; }
        .totals-summary table { width: 100%; }
        .totals-summary td { padding: 8px 0; }
        .totals-summary .label { font-weight: bold; }
        .totals-summary .value { text-align: left; font-weight: bold; }
        .totals-summary .grand-total .label, .totals-summary .grand-total .value { font-size: 1.3rem; color: #000; padding-top: 10px; border-top: 2px solid #333; }
    </style>
</head>
<body onload="window.print();">

<div class="invoice-box">
    <?php if (!empty($settings['header_image_path'])): ?>
        <img src="<?php echo htmlspecialchars($settings['header_image_path']); ?>" alt="Company Header" class="invoice-header-img">
    <?php endif; ?>

    <div class="invoice-body">
        <div class="info-section">
            <div class="info-block">
                <h4>فاتورة إلى:</h4>
                <p><strong><?php echo htmlspecialchars($invoice['customer_name']); ?></strong></p>
                <p><?php echo htmlspecialchars($invoice['customer_phone']); ?></p>
                <p><?php echo htmlspecialchars($invoice['customer_address']); ?></p>
            </div>
            <div class="info-block" style="text-align: left;">
                <h4><?php echo htmlspecialchars($settings['company_name'] ?? 'اسم الشركة'); ?></h4>
                <p>الرقم الضريبي: <?php echo htmlspecialchars($settings['tax_number'] ?? ''); ?></p>
                <p>رقم الفاتورة: #<?php echo $invoice['id']; ?></p>
                <p>تاريخ الفاتورة: <?php echo $invoice['invoice_date']; ?></p>
            </div>
        </div>
        <h1 class="invoice-main-title">فاتورة ضريبية</h1>
        <table class="invoice-table">
            <thead>
                <tr><th>البند/الخدمة</th><th>الكمية</th><th>سعر الوحدة</th><th>الإجمالي</th></tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['description']); ?></td>
                        <td><?php echo number_format($item['quantity'], 2); ?></td>
                        <td><?php echo number_format($item['price'], 2); ?></td>
                        <td><?php echo number_format($item['quantity'] * $item['price'], 2); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="totals-summary">
            <table>
                <tr><td class="label">المجموع الفرعي:</td><td class="value"><?php echo number_format($invoice['subtotal'], 2); ?></td></tr>
                <tr><td class="label">ضريبة القيمة المضافة (<?php echo $invoice['vat_percentage']; ?>%):</td><td class="value"><?php echo number_format($invoice['vat_amount'], 2); ?></td></tr>
                <tr class="grand-total"><td class="label">الإجمالي النهائي:</td><td class="value"><?php echo number_format($invoice['total'], 2); ?> درهم</td></tr>
            </table>
        </div>
    </div>
    
    <?php if (!empty($settings['footer_image_path'])): ?>
        <img src="<?php echo htmlspecialchars($settings['footer_image_path']); ?>" alt="Company Footer" class="invoice-footer-img">
    <?php endif; ?>
</div>

</body>
</html>