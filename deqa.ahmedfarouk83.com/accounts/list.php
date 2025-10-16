<?php
$page_title = 'شجرة الحسابات';
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../templates/header.php';

// --- تعديل: تم تصحيح الصلاحية المطلوبة ---
if (!has_permission('chart_of_accounts.view')) { // صلاحية افتراضية، يمكنك تغييرها
    echo '<div class="container"><div class="alert danger">وصول مرفوض. ليس لديك صلاحية عرض شجرة الحسابات.</div></div>';
    require_once __DIR__ . '/../templates/footer.php';
    exit();
}

// --- منطق البحث (تم الإبقاء عليه كما هو لأنه ممتاز) ---
$search_term = $_GET['search'] ?? '';

$stmt = $pdo->query("SELECT * FROM accounts WHERE deleted_at IS NULL ORDER BY code ASC");
$all_accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);

$accounts_by_id = [];
foreach ($all_accounts as $account) {
    $accounts_by_id[$account['id']] = $account;
}

$accounts_to_display = $all_accounts;

if (!empty($search_term)) {
    $ids_to_show = [];
    $search_term_lower = strtolower($search_term);

    foreach ($all_accounts as $account) {
        if (str_contains(strtolower($account['name']), $search_term_lower) || str_contains($account['code'], $search_term)) {
            $current = $account;
            while ($current) {
                $ids_to_show[$current['id']] = true;
                $current = isset($accounts_by_id[$current['parent_id']]) ? $accounts_by_id[$current['parent_id']] : null;
            }
        }
    }

    $accounts_to_display = array_filter($all_accounts, function($account) use ($ids_to_show) {
        return isset($ids_to_show[$account['id']]);
    });
}

$accounts_tree = [];
foreach ($accounts_to_display as $account) {
    $accounts_tree[$account['parent_id']][] = $account;
}

/**
 * دالة متكررة (Recursive) لبناء شجرة الحسابات
 */
function build_accounts_tree(array &$tree_data, $parent_id = NULL) {
    if (isset($tree_data[$parent_id])) {
        // إضافة كلاس للتحكم في إظهار الأبناء
        $has_children = !empty($tree_data[$parent_id]);
        echo '<ul class="accounts-tree-list">';

        foreach ($tree_data[$parent_id] as $account) {
            // التحقق مما إذا كان للحساب الحالي أبناء
            $is_parent = isset($tree_data[$account['id']]);
            // إضافة كلاس "open" للحسابات الرئيسية لتكون مفتوحة تلقائيًا
            $li_class = ($parent_id === NULL) ? 'open' : '';

            echo '<li class="' . $li_class . '">';
            echo '<div class="tree-row">';
                echo '<div class="tree-item">';
                    // إذا كان الحساب أبًا، أضف زر الطي والفتح
                    if ($is_parent) {
                        echo '<span class="tree-toggle"><i class="fas fa-plus"></i><i class="fas fa-minus"></i></span>';
                    }
                echo '<span><strong>' . htmlspecialchars($account['code']) . '</strong> - ' . htmlspecialchars($account['name']) . '</span>';
                echo '</div>'; // إغلاق tree-item
                echo '<div class="tree-actions">';
                    echo '<a href="/reports/ledger.php?account_id=' . $account['id'] . '" class="btn btn-sm btn-outline">كشف حساب</a>';
                    echo '<a href="/accounts/edit.php?id=' . $account['id'] . '" class="btn btn-sm btn-outline">تعديل</a>';
                    if ($account['id'] > 5) {
                        echo '<a href="/accounts/delete.php?id=' . $account['id'] . '" class="btn btn-sm btn-danger" onclick="return confirm(\'تحذير: الحذف نهائي. هل أنت متأكد؟\');">حذف</a>';
                    }
                echo '</div>'; // إغلاق tree-actions
            echo '</div>'; // إغلاق tree-row

            build_accounts_tree($tree_data, $account['id']);
            echo '</li>';
        }
        echo '</ul>';
    }
}?>
<div class="container">
    <div class="toolbar">
        <h2>شجرة الحسابات</h2>
        
        <div class="toolbar-actions">
            <form action="list.php" method="GET" class="search-form">
                <input type="search" name="search" placeholder="ابحث بالاسم أو الرقم..." value="<?php echo htmlspecialchars($search_term); ?>" class="input">
                <button type="submit" class="btn">بحث</button>
            </form>
            <a href="/accounts/add.php" class="btn">إضافة حساب جديد +</a>
        </div>
    </div>

    <?php // --- قسم عرض الرسائل (تم إضافته من الخطوات السابقة) --- ?>
    <?php if (isset($_GET['status']) && $_GET['status'] == 'deleted_ok'): ?>
        <div class="alert success mb-3">تم حذف الحساب بنجاح.</div>
    <?php endif; ?>
    <?php if (isset($_GET['error'])):
        $error_messages = [
            'has_children' => 'لا يمكن حذف الحساب لوجود حسابات فرعية مرتبطة به.',
            'has_transactions' => 'لا يمكن حذف الحساب لوجود حركات مالية مسجلة عليه.',
        ];
        $message = $error_messages[$_GET['error']] ?? 'حدث خطأ غير متوقع.';
    ?>
        <div class="alert danger mb-3"><?php echo $message; ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <?php if (!empty($accounts_to_display)): ?>
                <div class="accounts-tree">
                    <?php build_accounts_tree($accounts_tree); ?>
                </div>
            <?php else: ?>
                <p class="text-center text-muted p-3">
                    <?php if (!empty($search_term)): ?>
                        لا توجد نتائج تطابق بحثك.
                    <?php else: ?>
                        لا توجد حسابات لعرضها حاليًا.
                    <?php endif; ?>
                </p>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // ابحث عن كل أزرار الطي والفتح
    const toggles = document.querySelectorAll('.tree-toggle');

    toggles.forEach(toggle => {
        toggle.addEventListener('click', function() {
            // عند الضغط، قم بتبديل كلاس "open" على العنصر الأب (li)
            this.closest('li').classList.toggle('open');
        });
    });
});
</script>
<?php


// --- تعديل: تم حذف الـ STYLE المضمن من هنا ---
require_once __DIR__ . '/../templates/footer.php';
?>