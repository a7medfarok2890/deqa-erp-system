<?php
declare(strict_types=1);

/**
 * دوال CRUD عامة بـ mysqli (تستقبل Whitelist للأعمدة)
 * تعتمد على $conn من guard.php
 */

function crud_list(mysqli $conn, string $table, array $columns, array $opts = []): array {
    $where  = $opts['where'] ?? 'deleted_at IS NULL';
    $params = $opts['params'] ?? [];
    $types  = $opts['types']  ?? '';
    $order  = $opts['order']  ?? 'id DESC';
    $limit  = $opts['limit']  ?? 20;
    $offset = $opts['offset'] ?? 0;

    $colsSql = '`'.implode('`,`', $columns).'`';
    $sql = "SELECT $colsSql FROM `$table` WHERE $where ORDER BY $order LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($sql);
    if ($types) {
        $types .= 'ii';
        $params[] = $limit; $params[] = $offset;
        $stmt->bind_param($types, ...$params);
    } else {
        $stmt->bind_param('ii', $limit, $offset);
    }
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function crud_count(mysqli $conn, string $table, string $where='deleted_at IS NULL', string $types='', array $params=[]): int {
    $sql = "SELECT COUNT(*) FROM `$table` WHERE $where";
    $stmt = $conn->prepare($sql);
    if ($types) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    return (int)$stmt->get_result()->fetch_row()[0];
}

/** إدراج */
function crud_insert(mysqli $conn, string $table, array $whitelist, array $data): int {
    $fields = []; $place = []; $vals = []; $types='';
    foreach ($whitelist as $f=>$t) {
        if (array_key_exists($f, $data)) { $fields[]="`$f`"; $place[]='?'; $vals[]=$data[$f]; $types.=$t; }
    }
    if (!$fields) throw new RuntimeException('No insertable fields');
    $sql = "INSERT INTO `$table` (".implode(',',$fields).") VALUES (".implode(',',$place).")";
    $stmt=$conn->prepare($sql);
    $stmt->bind_param($types, ...$vals);
    $stmt->execute();
    return (int)$conn->insert_id;
}

/** تعديل */
function crud_update(mysqli $conn, string $table, array $whitelist, array $data, int $id): void {
    $sets = []; $vals = []; $types='';
    foreach ($whitelist as $f=>$t) {
        if (array_key_exists($f, $data)) { $sets[]="`$f`=?"; $vals[]=$data[$f]; $types.=$t; }
    }
    if (!$sets) return;
    $sql = "UPDATE `$table` SET ".implode(',',$sets)." WHERE `id`=?";
    $stmt=$conn->prepare($sql);
    $types .= 'i'; $vals[]=$id;
    $stmt->bind_param($types, ...$vals);
    $stmt->execute();
}

/** حذف منطقي */
function crud_soft_delete(mysqli $conn, string $table, int $id): void {
    $stmt=$conn->prepare("UPDATE `$table` SET `deleted_at`=NOW() WHERE `id`=?");
    $stmt->bind_param('i', $id); $stmt->execute();
}

/** استرجاع بعد الحذف (اختياري) */
function crud_restore(mysqli $conn, string $table, int $id): void {
    $stmt=$conn->prepare("UPDATE `$table` SET `deleted_at`=NULL WHERE `id`=?");
    $stmt->bind_param('i', $id); $stmt->execute();
}

/** جلب سجل واحد */
function crud_get(mysqli $conn, string $table, int $id, array $columns=['*']): ?array {
    $colsSql = implode(',', array_map(fn($c)=>$c==='*'?'*':"`$c`", $columns));
    $stmt=$conn->prepare("SELECT $colsSql FROM `$table` WHERE `id`=? AND deleted_at IS NULL");
    $stmt->bind_param('i',$id); $stmt->execute();
    $row=$stmt->get_result()->fetch_assoc();
    return $row ?: null;
}
