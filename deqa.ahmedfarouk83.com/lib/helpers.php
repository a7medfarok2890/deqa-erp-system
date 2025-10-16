<?php
/**
 * دالة لجلب جميع الحسابات الفرعية (الأبناء) لحساب رئيسي معين
 *
 * @param PDO $pdo كائن الاتصال بقاعدة البيانات
 * @param int $parent_id رقم الحساب الرئيسي
 * @return array مصفوفة تحتوي على أرقام (IDs) جميع الحسابات الفرعية
 */
function get_account_descendants(PDO $pdo, int $parent_id): array
{
    // جلب كل الحسابات مرة واحدة لتجنب الاستعلامات المتكررة
    $all_accounts = $pdo->query("SELECT id, parent_id FROM accounts")->fetchAll(PDO::FETCH_ASSOC);
    
    // بناء مصفوفة هرمية لتسهيل البحث
    $children_map = [];
    foreach ($all_accounts as $account) {
        $children_map[$account['parent_id']][] = $account['id'];
    }

    $descendants = [];
    $queue = new SplQueue(); // استخدام طابور للبحث
    
    if (isset($children_map[$parent_id])) {
        foreach ($children_map[$parent_id] as $child_id) {
            $queue->enqueue($child_id);
        }
    }

    while (!$queue->isEmpty()) {
        $current_id = $queue->dequeue();
        $descendants[] = $current_id;
        if (isset($children_map[$current_id])) {
            foreach ($children_map[$current_id] as $child_id) {
                $queue->enqueue($child_id);
            }
        }
    }

    return $descendants;
}