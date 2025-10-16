<?php
// 1. تضمين الملفات الأساسية والتحقق من تسجيل الدخول
require_once __DIR__ . '/config/connect.php';
require_once __DIR__ . '/lib/auth.php';
if (!is_logged_in()) {
    header('Location: /auth/login.php');
    exit();
}
$page_title = 'لوحة التحكم الرئيسية'; // تحديد عنوان الصفحة

// --- 2. جلب البيانات الديناميكية للوحة التحكم ---
try {
    // KPIs - المؤشرات الرئيسية
    $kpis = [];
    $kpis['revenue_monthly'] = $pdo->query("SELECT SUM(total) FROM invoices WHERE status != 'void' AND MONTH(invoice_date) = MONTH(CURDATE()) AND YEAR(invoice_date) = YEAR(CURDATE())")->fetchColumn();
    $kpis['open_invoices'] = $pdo->query("SELECT COUNT(id) FROM invoices WHERE status = 'posted'")->fetchColumn();
    $kpis['new_customers'] = $pdo->query("SELECT COUNT(id) FROM customers WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())")->fetchColumn();
    
    // KPIs الجديدة الخاصة بالورشة
    $kpis['cars_received'] = $pdo->query("SELECT COUNT(id) FROM job_cards WHERE status = 'مستلمة'")->fetchColumn();
    $kpis['cars_under_inspection'] = $pdo->query("SELECT COUNT(id) FROM job_cards WHERE status = 'تحت الفحص'")->fetchColumn();
    $kpis['cars_ready_for_delivery'] = $pdo->query("SELECT COUNT(id) FROM job_cards WHERE status = 'جاهزة للتسليم'")->fetchColumn();

    // بيانات الرسم البياني (إيرادات آخر 7 أيام)
    $chart_data_stmt = $pdo->prepare("
        SELECT DATE_FORMAT(invoice_date, '%Y-%m-%d') as day, SUM(total) as daily_total
        FROM invoices
        WHERE invoice_date >= CURDATE() - INTERVAL 6 DAY AND status != 'void'
        GROUP BY DATE(invoice_date)
        ORDER BY day ASC
    ");
    $chart_data_stmt->execute();
    $revenue_last_7_days = $chart_data_stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // تجهيز البيانات للغة JavaScript
    $chart_labels = [];
    $chart_values = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $chart_labels[] = date('D', strtotime($date)); // اسم اليوم (e.g., Sat)
        $chart_values[] = $revenue_last_7_days[$date] ?? 0;
    }

    // جدول تحديثات الورشة المباشرة
    $live_feed_stmt = $pdo->prepare("
        SELECT jc.id, jc.vehicle_info, jc.status, c.name as customer_name
        FROM job_cards jc
        JOIN customers c ON jc.customer_id = c.id
        ORDER BY jc.created_at DESC 
        LIMIT 5
    ");
    $live_feed_stmt->execute();
    $workshop_live_feed = $live_feed_stmt->fetchAll();

} catch (PDOException $e) {
    $dashboard_error = "حدث خطأ أثناء تحميل بيانات لوحة التحكم: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - نظام إدارة الكراج</title>
    <link rel="stylesheet" href="/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <?php include_once __DIR__ . '/templates/header.php'; ?>
    <main class="container">
        <div class="toolbar">
            <h2>لوحة التحكم الرئيسية</h2>
            <div class="spacer"></div>
            <a href="/invoices/add_new.php" class="btn">فاتورة جديدة +</a>
        </div>

        <?php if (isset($dashboard_error)): ?><div class="alert danger"><?php echo $dashboard_error; ?></div><?php endif; ?>

<div class="grid grid-3">
            <div class="card stat-card">
                <div class="stat-icon-wrapper"><i class="fas fa-dollar-sign stat-icon icon-revenue"></i></div>
                <div class="stat-info">
                    <h4>إجمالي الإيرادات (شهري)</h4>
                    <p class="stat-number"><?php echo number_format($kpis['revenue_monthly'] ?? 0, 2) . ' درهم'; ?></p>
                </div>
            </div>

            <div class="card stat-card">
                <div class="stat-icon-wrapper"><i class="fas fa-file-invoice stat-icon icon-invoice"></i></div>
                <div class="stat-info">
                    <h4>الفواتير المفتوحة</h4>
                    <p class="stat-number"><?php echo $kpis['open_invoices'] ?? 0; ?></p>
                </div>
            </div>

            <div class="card stat-card">
                <div class="stat-icon-wrapper"><i class="fas fa-inbox stat-icon icon-received"></i></div>
                <div class="stat-info">
                    <h4>سيارات مستلمة</h4>
                    <p class="stat-number"><?php echo $kpis['cars_received'] ?? 0; ?></p>
                </div>
            </div>

            <div class="card stat-card">
                <div class="stat-icon-wrapper"><i class="fas fa-search stat-icon icon-inspection"></i></div>
                <div class="stat-info">
                    <h4>سيارات تحت الفحص</h4>
                    <p class="stat-number"><?php echo $kpis['cars_under_inspection'] ?? 0; ?></p>
                </div>
            </div>

            <div class="card stat-card">
                <div class="stat-icon-wrapper"><i class="fas fa-check-circle stat-icon icon-ready"></i></div>
                <div class="stat-info">
                    <h4>جاهزة للتسليم</h4>
                    <p class="stat-number"><?php echo $kpis['cars_ready_for_delivery'] ?? 0; ?></p>
                </div>
            </div>

            <div class="card stat-card">
                <div class="stat-icon-wrapper"><i class="fas fa-user-plus stat-icon icon-customer"></i></div>
                <div class="stat-info">
                    <h4>عملاء جدد (شهري)</h4>
                    <p class="stat-number"><?php echo $kpis['new_customers'] ?? 0; ?></p>
                </div>
            </div>
        </div>
        <div class="card mt-3">
            <h3 class="card-title">إيرادات آخر 7 أيام</h3>
            <canvas id="revenueChart"></canvas>
        </div>
        
        <div class="card mt-3">
            <h3 class="card-title">آخر تحديثات الورشة</h3>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>رقم الطلب</th><th>العميل</th><th>السيارة</th><th>الحالة</th></tr></thead>
                    <tbody>
                        <?php if (empty($workshop_live_feed)): ?>
                            <tr><td colspan="4" class="text-center text-muted">لا توجد تحديثات لعرضها.</td></tr>
                        <?php else: ?>
                            <?php foreach ($workshop_live_feed as $feed): ?>
                                <tr>
                                    <td>#<?php echo htmlspecialchars($feed['id']); ?></td>
                                    <td><?php echo htmlspecialchars($feed['customer_name']); ?></td>
                                    <td><?php echo htmlspecialchars($feed['vehicle_info']); ?></td>
                                    <td><span class="badge"><?php echo htmlspecialchars($feed['status']); ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
    <?php include_once __DIR__ . '/templates/footer.php'; ?>
    
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const ctx = document.getElementById('revenueChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($chart_labels); ?>,
                datasets: [{
                    label: 'الإيرادات اليومية',
                    data: <?php echo json_encode($chart_values); ?>,
                    backgroundColor: 'rgba(225, 6, 0, 0.6)',
                    borderColor: 'rgba(225, 6, 0, 1)',
                    borderWidth: 1,
                    borderRadius: 5,
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: { beginAtZero: true, ticks: { callback: function(value) { return value + ' درهم'; } } },
                    x: { grid: { display: false } }
                },
                plugins: { legend: { display: false }, tooltip: { displayColors: false } }
            }
        });
    });
    </script>
</body>
</html>