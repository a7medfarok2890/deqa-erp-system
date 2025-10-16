<?php
// --- التعديل 1: إضافة هيدرز لمنع التخزين المؤقت (يجب أن تكون أول شيء في الملف) ---
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

$page_title = 'لوحة تحكم الورشة';
require_once __DIR__ . '/config/connect.php';

if (session_status() === PHP_SESSION_NONE) session_start();
$header_file = (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'supervisor' && file_exists(__DIR__ . '/templates/header_supervisor.php')) 
    ? 'header_supervisor.php' 
    : 'header.php';
require_once __DIR__ . '/templates/' . $header_file;

// ... باقي كود PHP لجلب البيانات يبقى كما هو ...
$all_jobs = $pdo->query("SELECT * FROM job_cards ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$jobs_by_status = [];
foreach ($all_jobs as $job) {
    $status = $job['status'];
    if (!isset($jobs_by_status[$status])) {
        $jobs_by_status[$status] = [];
    }
    $jobs_by_status[$status][] = $job;
}
$possible_statuses = ['مستلمة','تحت الفحص','قيد العمل','بانتظار قطع الغيار','جاهزة للتسليم','تم التسليم','سيارات عائدة'];
foreach ($possible_statuses as $status) {
    if (!isset($jobs_by_status[$status])) {
        $jobs_by_status[$status] = [];
    }
}
function render_job_table($jobs) {
    if (empty($jobs)) {
        echo '<p class="text-center text-muted p-3">لا توجد بطاقات عمل في هذه المرحلة حاليًا.</p>';
        return;
    }
    echo '<div class="table-wrap"><table class="table">';
    echo '<thead><tr><th>#</th><th>العميل / السيارة</th><th>تاريخ الاستلام</th><th>شكوى العميل</th><th>الحالة</th><th>الإجراءات</th></tr></thead><tbody>';
    foreach ($jobs as $job) {
        echo '<tr>';
        echo '<td>' . $job['id'] . '</td>';
        echo '<td>' . htmlspecialchars($job['vehicle_info']) . '</td>';
        echo '<td>' . $job['date_received'] . '</td>';
        echo '<td>' . nl2br(htmlspecialchars($job['reported_faults'])) . '</td>';
        echo '<td><span class="badge">' . htmlspecialchars($job['status']) . '</span></td>';
        echo '<td><a href="/job_cards/update.php?id=' . $job['id'] . '" class="btn btn-sm btn-outline">تحديث</a></td>';
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}
?>

<?php
if (isset($_SESSION['flash'])): ?>
    <div class="alert alert-<?php echo $_SESSION['flash']['type']; ?>">
        <?php echo $_SESSION['flash']['msg']; ?>
    </div>
<?php 
    unset($_SESSION['flash']);
endif;
?>

<div class="toolbar">
    <h2>لوحة تحكم الورشة</h2>
    <div class="spacer"></div>
    <a href="/reports/workshop_report.php" class="btn btn-outline">تقارير الورشة</a>
    <a href="/job_cards/add.php" class="btn">فتح بطاقة عمل جديدة +</a>
</div>

<div class="tabs">
    <button class="tab-link" onclick="openTab(event, 'tab-received')">مستلمة (<?php echo count($jobs_by_status['مستلمة']); ?>)</button>
    <button class="tab-link" onclick="openTab(event, 'tab-inspection')">تحت الفحص (<?php echo count($jobs_by_status['تحت الفحص']); ?>)</button>
    <button class="tab-link" onclick="openTab(event, 'tab-wip')">قيد العمل (<?php echo count($jobs_by_status['قيد العمل']); ?>)</button>
    <button class="tab-link" onclick="openTab(event, 'tab-parts')">بانتظار قطع (<?php echo count($jobs_by_status['بانتظار قطع الغيار']); ?>)</button>
    <button class="tab-link" onclick="openTab(event, 'tab-ready')">جاهزة للتسليم (<?php echo count($jobs_by_status['جاهزة للتسليم']); ?>)</button>
    <button class="tab-link" onclick="openTab(event, 'tab-delivered')">الأرشيف (<?php echo count($jobs_by_status['تم التسليم']); ?>)</button>
    <button class="tab-link" onclick="openTab(event, 'tab-comebacks')" style="color: var(--color-primary);">سيارات عائدة (<?php echo count($jobs_by_status['سيارات عائدة']); ?>)</button>
</div>

<div id="tab-received" class="tab-content">
    <?php render_job_table($jobs_by_status['مستلمة']); ?>
</div>
<div id="tab-inspection" class="tab-content">
    <?php render_job_table($jobs_by_status['تحت الفحص']); ?>
</div>
<div id="tab-wip" class="tab-content">
    <?php render_job_table($jobs_by_status['قيد العمل']); ?>
</div>
<div id="tab-parts" class="tab-content">
    <?php render_job_table($jobs_by_status['بانتظار قطع الغيار']); ?>
</div>
<div id="tab-ready" class="tab-content">
    <?php render_job_table($jobs_by_status['جاهزة للتسليم']); ?>
</div>
<div id="tab-delivered" class="tab-content">
    <?php render_job_table($jobs_by_status['تم التسليم']); ?>
</div>
<div id="tab-comebacks" class="tab-content">
    <?php render_job_table($jobs_by_status['سيارات عائدة']); ?>
</div>

<style>
/* ... كل التنسيقات السابقة تبقى كما هي ... */
.tabs { overflow: hidden; border-bottom: 1px solid var(--color-border); margin-bottom: 1rem; }
.tab-link { background-color: inherit; float: right; border: none; outline: none; cursor: pointer; padding: 14px 16px; transition: 0.3s; font-size: 1rem; }
html[dir="rtl"] .tab-link { float: right; }
.tab-link:hover { background-color: var(--color-bg-light); }
.tab-link.active { background-color: var(--color-card); border: 1px solid var(--color-border); border-bottom: 1px solid var(--color-card); border-radius: var(--radius-sm) var(--radius-sm) 0 0; transform: translateY(1px); font-weight: bold; }
.tab-content { display: none; }
.tab-content.active { display: block; }
.badge { font-size: 0.8rem; padding: 0.2rem 0.6rem; border-radius: 999px; background-color: #e9ecef; }
.alert { padding: 1rem; margin-bottom: 1rem; border: 1px solid transparent; border-radius: var(--radius-sm, 4px); font-weight: bold; }
.alert-success { color: #0f5132; background-color: #d1e7dd; border-color: #badbcc; }
.alert-danger { color: #842029; background-color: #f8d7da; border-color: #f5c2c7; }

/* --- التعديل 2: إضافة تنسيقات لإخفاء الرسالة بسلاسة --- */
.alert {
    transition: opacity 0.5s ease-out;
}
.alert.fade-out {
    opacity: 0;
}
</style>

<script>
function openTab(evt, tabName) {
    let i, tabcontent, tablinks;
    tabcontent = document.getElementsByClassName("tab-content");
    for (i = 0; i < tabcontent.length; i++) {
        tabcontent[i].style.display = "none";
        tabcontent[i].classList.remove("active");
    }
    tablinks = document.getElementsByClassName("tab-link");
    for (i = 0; i < tablinks.length; i++) {
        tablinks[i].classList.remove("active");
    }
    document.getElementById(tabName).style.display = "block";
    document.getElementById(tabName).classList.add("active");
    
    // evt قد يكون null عند استدعائه تلقائياً، لذلك نضع شرطاً
    if(evt) {
        evt.currentTarget.classList.add("active");
    } else {
        // إذا لم يكن هناك حدث، قم بالبحث عن الزر الصحيح وأضف له الكلاس
        const correctButton = document.querySelector(`.tab-link[onclick*="'${tabName}'"]`);
        if (correctButton) {
            correctButton.classList.add("active");
        }
    }
}

// --- التعديل 3: كود جديد ومحسّن للتعامل مع كل شيء عند تحميل الصفحة ---
document.addEventListener('DOMContentLoaded', function() {
    // الجزء الخاص بإخفاء رسالة النجاح
    const alertBox = document.querySelector('.alert');
    if (alertBox) {
        setTimeout(() => {
            alertBox.classList.add('fade-out');
            // بعد انتهاء التأثير، يمكن إزالة العنصر بالكامل
            setTimeout(() => { alertBox.style.display = 'none'; }, 500); 
        }, 5000); // 5000 ميلي ثانية = 5 ثوان
    }

    // الجزء الخاص بفتح التبويب الصحيح
    const urlParams = new URLSearchParams(window.location.search);
    const tabToShow = urlParams.get('tab');

    if (tabToShow) {
        // إذا وجدنا تبويب في الرابط، افتحه
        openTab(null, tabToShow);
    } else {
        // وإلا، افتح التبويب الأول كافتراضي
        openTab(null, 'tab-received');
    }
});
</script>

<?php require_once __DIR__ . '/templates/footer.php'; ?>