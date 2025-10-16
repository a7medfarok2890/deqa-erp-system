<?php
$page_title = 'التقارير المالية';
require_once __DIR__ . '/../templates/header.php';

// --- كود الحماية الجديد ---
if (!has_permission('customer.view')) {
    echo '<div class="container"><div class="alert danger">وصول مرفوض. ليس لديك صلاحية عرض العملاء.</div></div>';
    require_once __DIR__ . '/../templates/footer.php';
    exit();
}
// -------------------------


?>


<div class="toolbar">
    <h2>التقارير المالية</h2>
</div>

<div class="grid grid-3">
    <a href="/reports/ledger.php" class="card report-card">
        <h4>كشف الحساب (دفتر الأستاذ)</h4>
        <p class="text-muted">لعرض الحركات التفصيلية لأي حساب خلال فترة محددة.</p>
    </a>
    <a href="/reports/trial_balance.php" class="card report-card">
        <h4>ميزان المراجعة</h4>
        <p class="text-muted">للتأكد من توازن الأرصدة المدينة والدائنة في دفتر الأستاذ.</p>
    </a>
    
    
    <a href="/reports/income.php" class="card report-card">
        <h4>قائمة الدخل</h4>
        <p class="text-muted">لمعرفة صافي الربح أو الخسارة خلال فترة محددة.</p>
    </a>
    <a href="/reports/balance.php" class="card report-card">
        <h4>الميزانية العمومية</h4>
        <p class="text-muted">لعرض المركز المالي للشركة في تاريخ معين.</p>
    </a>
</div>

<style>
    .report-card { text-decoration: none; color: inherit; }
    .report-card h4 { color: var(--color-primary); }
</style>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>