<?php
$page_title = 'تقرير حركة الورشة';
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../templates/header.php';

// --- ابدأ: الدالة المفقودة ---
/**
 * دالة لإنشاء وعرض جدول بطاقات العمل
 * @param array $jobs مصفوفة تحتوي على بيانات بطاقات العمل
 */
function render_job_table(array $jobs) {
    echo '<div class="table-wrap">';
    echo '<table class="table">';
    echo '<thead>';
    echo '<tr>';
    echo '<th>رقم الطلب</th>';
    echo '<th>العميل والسيارة</th>';
    echo '<th>تاريخ الاستلام</th>';
    echo '<th>شكوى العميل</th>';
    echo '<th>الحالة</th>';
    echo '<th>المبلغ المتوقع</th>';
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';

    if (empty($jobs)) {
        echo '<tr><td colspan="6" class="text-center text-muted">لا توجد نتائج تطابق معايير البحث.</td></tr>';
    } else {
        foreach ($jobs as $job) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($job['id']) . '</td>';
            // قد تحتاج لتعديل هذا الحقل بناءً على اسم العمود في جدولك
            echo '<td>' . htmlspecialchars($job['vehicle_info'] ?? 'غير محدد') . '</td>';
            echo '<td>' . htmlspecialchars($job['date_received']) . '</td>';
            echo '<td>' . htmlspecialchars($job['reported_faults']) . '</td>';
            echo '<td><span class="badge">' . htmlspecialchars($job['status']) . '</span></td>';
            echo '<td>' . number_format($job['expected_amount'] ?? 0, 2) . ' درهم</td>';
            echo '</tr>';
        }
    }

    echo '</tbody>';
    echo '</table>';
    echo '</div>';
}
// --- انتهى: الدالة المفقودة ---


// الفلاتر
$from_date = $_GET['from_date'] ?? date('Y-m-01');
$to_date = $_GET['to_date'] ?? date('Y-m-d');
$status_filter = $_GET['status'] ?? '';

// بناء الاستعلام
$query = "SELECT * FROM job_cards WHERE date_received BETWEEN ? AND ?";
$params = [$from_date, $to_date];

if (!empty($status_filter)) {
    $query .= " AND status = ?";
    $params[] = $status_filter;
}

$query .= " ORDER BY date_received DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$jobs = $stmt->fetchAll();

// قائمة الحالات للفلتر
$statuses = ['تحت الفحص','قيد العمل','بانتظار قطع الغيار','جاهزة للتسليم','تم التسليم'];
?>

<div class="container">
    <div class="toolbar">
        <h2>تقرير حركة الورشة</h2>
    </div>

    <div class="card mb-3">
        <form method="GET" action="">
            <div class="form-row">
                <div class="form-group">
                    <label for="from_date">من تاريخ</label>
                    <input type="date" id="from_date" name="from_date" class="input" value="<?php echo htmlspecialchars($from_date); ?>">
                </div>
                <div class="form-group">
                    <label for="to_date">إلى تاريخ</label>
                    <input type="date" id="to_date" name="to_date" class="input" value="<?php echo htmlspecialchars($to_date); ?>">
                </div>
                <div class="form-group">
                    <label for="status">الحالة</label>
                    <select id="status" name="status" class="input">
                        <option value="">كل الحالات</option>
                        <?php foreach($statuses as $s): ?>
                            <option value="<?php echo $s; ?>" <?php if($s == $status_filter) echo 'selected'; ?>>
                                <?php echo $s; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn" style="margin-top: 25px;">بحث</button>
                </div>
            </div>
        </form>
    </div>

    <div class="card">
        <?php
        // الآن عند استدعاء الدالة، ستكون موجودة وسيتم عرض الجدول
        render_job_table($jobs);
        ?>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>