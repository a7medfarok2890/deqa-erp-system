<?php
// --- بداية المنطق البرمجي ---
require_once __DIR__ . '/../config/connect.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('<div style="text-align: center; padding: 2rem; font-family: sans-serif;">رقم بطاقة العمل غير صحيح.</div>');
}
$job_id = $_GET['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt_old = $pdo->prepare("SELECT status FROM job_cards WHERE id = ?");
    $stmt_old->execute([$job_id]);
    $old_status = $stmt_old->fetchColumn();

    $new_status = $_POST['status'];
    $technician_notes = $_POST['technician_notes'];
    $date_delivery_expected = !empty($_POST['date_delivery_expected']) ? $_POST['date_delivery_expected'] : null;
    $date_delivered = ($new_status === 'تم التسليم') ? date('Y-m-d H:i:s') : null;

    $pdo->beginTransaction();
    try {
        $stmt_update = $pdo->prepare(
            "UPDATE job_cards SET status = ?, technician_notes = ?, date_delivery_expected = ?, date_delivered = ? WHERE id = ?"
        );
        $stmt_update->execute([$new_status, $technician_notes, $date_delivery_expected, $date_delivered, $job_id]);

        if ($new_status !== $old_status) {
            $stmt_history = $pdo->prepare("INSERT INTO job_card_history (job_card_id, status, notes, changed_by_user_id) VALUES (?, ?, ?, ?)");
            $note_for_history = "تم تغيير الحالة من '{$old_status}' إلى '{$new_status}'.";
            $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
            $stmt_history->execute([$job_id, $new_status, $note_for_history, $user_id]);
        }
        $pdo->commit();
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'تم تحديث بطاقة العمل بنجاح.'];
        
        // --- التعديل هنا: إضافة متغير جديد للـ URL لتحديد التبويب ---
        $tab_map = [
            'مستلمة' => 'tab-received',
            'تحت الفحص' => 'tab-inspection',
            'قيد العمل' => 'tab-wip',
            'بانتظار قطع الغيار' => 'tab-parts',
            'جاهزة للتسليم' => 'tab-ready',
            'تم التسليم' => 'tab-delivered',
            'سيارات عائدة' => 'tab-comebacks'
        ];
        $target_tab = $tab_map[$new_status] ?? 'tab-received';
        header("Location: /supervisor_dashboard.php?tab=" . $target_tab);
        exit();

    } catch (Exception $e) {
        $pdo->rollBack();
        die("حدث خطأ أثناء التحديث: " . $e->getMessage());
    }
}

// ... باقي الكود يبقى كما هو بدون تغيير ...
$page_title = 'تحديث بطاقة عمل';
$header_file = (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'supervisor') ? 'header_supervisor.php' : 'header.php';
require_once __DIR__ . '/../templates/' . $header_file;
$stmt = $pdo->prepare("SELECT * FROM job_cards WHERE id = ?");
$stmt->execute([$job_id]);
$job = $stmt->fetch();
if (!$job) { die('<div class="container"><div class="alert danger">بطاقة العمل غير موجودة.</div></div>'); }
$history_stmt = $pdo->prepare("SELECT h.*, u.username FROM job_card_history h LEFT JOIN users u ON h.changed_by_user_id = u.id WHERE h.job_card_id = ? ORDER BY h.created_at DESC");
$history_stmt->execute([$job_id]);
$history = $history_stmt->fetchAll();
?>

<div class="toolbar">
    <h2>تحديث بطاقة عمل #<?php echo $job['id']; ?></h2>
</div>

<div class="grid grid-2">
    <div class="card">
        <form action="update.php?id=<?php echo $job_id; ?>" method="POST">
            <div class="job-info-header">
                <div><strong>العميل/السيارة:</strong> <?php echo htmlspecialchars($job['vehicle_info']); ?></div>
                <div><strong>شكوى العميل:</strong> <?php echo nl2br(htmlspecialchars($job['reported_faults'])); ?></div>
            </div>
            <hr>
            <div class="form-row">
                <div class="form-group">
                    <label for="status">تغيير حالة السيارة</label>
                    <select name="status" id="status" class="input" required>
                        <?php 
                        $statuses = ['مستلمة','تحت الفحص','قيد العمل','بانتظار قطع الغيار','جاهزة للتسليم','تم التسليم','سيارات عائدة'];
                        foreach ($statuses as $status_option): ?>
                            <option value="<?php echo $status_option; ?>" <?php if ($job['status'] == $status_option) echo 'selected'; ?>>
                                <?php echo $status_option; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="date_delivery_expected">تاريخ التسليم المتوقع</label>
                    <input type="date" name="date_delivery_expected" class="input" value="<?php echo htmlspecialchars($job['date_delivery_expected']); ?>">
                </div>
            </div>
            <div class="form-group">
                <label for="technician_notes">ملاحظات الفني</label>
                <textarea name="technician_notes" id="technician_notes" class="input" rows="5"><?php echo htmlspecialchars($job['technician_notes']); ?></textarea>
            </div>
            <hr>
            <button type="submit" class="btn">حفظ التحديثات</button>
        </form>
    </div>
    
    <div class="card">
        <h3 class="card-title">سجل تحديثات بطاقة العمل</h3>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>التاريخ</th><th>الحالة</th><th>المستخدم</th></tr></thead>
                <tbody>
                    <?php if ($history): ?>
                        <?php foreach($history as $entry): ?>
                            <tr>
                                <td><?php echo $entry['created_at']; ?></td>
                                <td><span class="badge"><?php echo htmlspecialchars($entry['status']); ?></span></td>
                                <td><?php echo htmlspecialchars($entry['username'] ?? 'N/A'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="3" class="text-center text-muted">لا يوجد سجل تحديثات.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.job-info-header { background-color: var(--color-bg-light); padding: var(--space-md); border-radius: var(--radius-sm); line-height: 1.8; }
.badge { font-size: 0.8rem; padding: 0.2rem 0.6rem; border-radius: 999px; background-color: #e9ecef; }
</style>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>