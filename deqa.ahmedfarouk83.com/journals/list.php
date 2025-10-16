<?php
// يمكنك الآن حذف أسطر إظهار الأخطاء لأن الصفحة تعمل
// ini_set('display_errors', '1');
// ini_set('display_startup_errors', '1');
// error_reporting(E_ALL);

$page_title = 'القيود اليومية';
require_once __DIR__ . '/../config/connect.php'; 
require_once __DIR__ . '/../templates/header.php'; 

// ... (منطق جلب البيانات يبقى كما هو بدون تغيير) ...
$from_date = $_GET['from'] ?? date('Y-m-01');
$to_date   = $_GET['to']   ?? date('Y-m-d');
$source    = $_GET['src']  ?? '';

try {
    $params = [$from_date, $to_date];
    $query = "
        SELECT je.id, je.entry_date, je.memo, je.source, je.source_id,
               SUM(jl.debit)  AS total_debit, 
               SUM(jl.credit) AS total_credit
        FROM journal_entries je
        JOIN journal_lines jl ON jl.entry_id = je.id
        WHERE je.entry_date BETWEEN ? AND ?
    ";
    if ($source) {
        $query .= " AND je.source = ?";
        $params[] = $source;
    }
    $query .= "
        GROUP BY je.id, je.entry_date, je.memo, je.source, je.source_id
        ORDER BY je.entry_date DESC, je.id DESC
    ";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $main_entries = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $entry_ids = array_column($main_entries, 'id');
    $lines = [];
    if (!empty($entry_ids)) {
        $in_placeholders = implode(',', array_fill(0, count($entry_ids), '?'));
        
        $query_lines = "
            SELECT jl.entry_id, a.code, a.name, jl.description, jl.debit, jl.credit
            FROM journal_lines jl
            JOIN accounts a ON a.id = jl.account_id
            WHERE jl.entry_id IN ($in_placeholders)
            ORDER BY jl.id ASC
        ";
        $stmt_lines = $pdo->prepare($query_lines);
        $stmt_lines->execute($entry_ids);
        
        while ($row = $stmt_lines->fetch(PDO::FETCH_ASSOC)) {
            $lines[$row['entry_id']][] = $row;
        }
    }
} catch (PDOException $e) {
    die("<h1>خطأ في الاستعلام من قاعدة البيانات</h1><p>حدث خطأ غير متوقع. الرجاء المحاولة مرة أخرى لاحقًا.</p>");
}
?>

<div class="container">
    <div class="toolbar">
        <h2>القيود اليومية</h2>
        <div class="spacer"></div>
        <a href="/journals/add.php" class="btn">إضافة قيد يدوي +</a>
    </div>
    
<?php // --- مقطع عرض رسائل النجاح --- ?>
    <?php if (isset($_GET['status'])): ?>
        <?php if ($_GET['status'] == 'deleted_ok'): ?>
            <div class="alert success mb-3">تم حذف القيد بنجاح.</div>
        <?php elseif ($_GET['status'] == 'updated_ok'): ?>
            <div class="alert success mb-3">تم تعديل القيد بنجاح.</div>
        <?php endif; ?>
    <?php endif; ?>
    
    <div class="card mb-3">
        <form class="toolbar" method="get" action="">
            <input class="input" type="date" name="from" value="<?php echo htmlspecialchars($from_date); ?>">
            <input class="input" type="date" name="to" value="<?php echo htmlspecialchars($to_date); ?>">
            <select class="input" name="src">
                <option value="">كل المصادر</option>
                <?php foreach (['invoice'=>'فاتورة','receipt'=>'سند قبض','expense'=>'سند صرف','manual'=>'قيد يدوي'] as $key => $value): ?>
                    <option value="<?php echo $key; ?>" <?php if ($source === $key) echo 'selected'; ?>>
                        <?php echo $value; ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-outline">بحث</button>
        </form>
    </div>

    <div class="card">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>التاريخ</th>
                        <th>البيان</th>
                        <th>المصدر</th>
                        <th class="text-right">الإجمالي المدين</th>
                        <th class="text-right">الإجمالي الدائن</th>
                        <!--<th>إجراءات</th>-->
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($main_entries)): ?>
                        <tr><td colspan="7" class="text-center text-muted">لا توجد قيود لعرضها في هذه الفترة.</td></tr>
                    <?php else: ?>
                        <?php foreach ($main_entries as $entry): ?>
                            <tr style="font-weight: bold; background-color: #f9f9f9;">
                                <td><?php echo $entry['id']; ?></td>
                                <td><?php echo $entry['entry_date']; ?></td>
                                <td><?php echo htmlspecialchars($entry['memo']); ?></td>
                                <td>
                                    <span class="badge"><?php echo htmlspecialchars($entry['source'] . '#' . $entry['source_id']); ?></span>
                                </td>
                                <td class="text-right"><?php echo number_format((float)$entry['total_debit'], 2); ?></td>
                                <td class="text-right"><?php echo number_format((float)$entry['total_credit'], 2); ?></td>
                               <!-- <td>
                                    <?php if ($entry['source'] === 'manual'): // الشرط لعرض الأزرار ?>
                                        <a href="/journals/edit.php?id=<?php echo $entry['id']; ?>" class="btn btn-sm btn-outline">تعديل</a>
                                        <a href="/journals/delete.php?id=<?php echo $entry['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('هل أنت متأكد من حذف هذا القيد نهائيًا؟');">حذف</a>
                                    <?php endif; ?>
                                </td>-->
                            </tr>
                            <?php if (!empty($lines[$entry['id']])): ?>
                                <tr>
                                    <td></td>
                                    <td colspan="6" style="padding: 0 20px 20px 20px;">
                                        <table class="table table-nested">
                                           </table>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>