<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/guard.php';
require_once __DIR__.'/../lib/csrf.php';

/* فحص وجود عمود في جدول بدون information_schema */
function has_col(mysqli $conn, string $tbl, string $col): bool {
    $tbl = $conn->real_escape_string($tbl);
    $col = $conn->real_escape_string($col);
    $rs  = $conn->query("SHOW COLUMNS FROM `$tbl` LIKE '$col'");
    return $rs && $rs->num_rows > 0;
}
$HAS_SOFT_DELETE = has_col($conn,'accounts','deleted_at');

$typesMap = [
  'asset'     => 'أصول',
  'liability' => 'التزامات',
  'equity'    => 'حقوق ملكية',
  'revenue'   => 'إيرادات',
  'expense'   => 'مصروفات',
];

$q = trim((string)($_GET['q'] ?? ''));

/* جلب الحسابات */
$where = $HAS_SOFT_DELETE ? "WHERE deleted_at IS NULL" : "";
$sql = "SELECT id, code, name, type, is_active, parent_id
        FROM accounts
        $where
        ORDER BY CAST(code AS UNSIGNED), code";
$res = $conn->query($sql);
$all = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];

/* فلترة البحث */
if ($q !== '') {
    $needle = mb_strtolower($q,'UTF-8');
    $all = array_values(array_filter($all, function($r) use($needle){
        return (mb_stripos($r['name']??'', $needle, 0, 'UTF-8') !== false)
            || (mb_stripos($r['code']??'', $needle, 0, 'UTF-8') !== false);
    }));
}

/* بناء الشجرة */
$byId=[]; $children=[]; $roots=[];
foreach ($all as $r) { $r['parent_id'] = $r['parent_id']? (int)$r['parent_id']:null; $byId[(int)$r['id']]=$r; }
foreach ($all as $r) {
    $id=(int)$r['id']; $pid=$r['parent_id'];
    if ($pid && isset($byId[$pid])) $children[$pid][]=$id; else $roots[]=$id;
}
$sortByCode=function(array &$ids)use(&$byId){
  usort($ids,function($a,$b)use(&$byId){
    $ca=(int)$byId[$a]['code']; $cb=(int)$byId[$b]['code'];
    return $ca<=>$cb ?: strcmp($byId[$a]['code'],$byId[$b]['code']);
  });
};
$sortByCode($roots);
foreach($children as $pid=>&$arr){ $sortByCode($arr);} unset($arr);

$rows=[];
$visit=function(int $id,int $depth)use(&$visit,&$rows,&$children,&$byId){
  $rows[]=['depth'=>$depth]+$byId[$id];
  if(!empty($children[$id])) foreach($children[$id] as $cid) $visit($cid,$depth+1);
};
foreach($roots as $rid){ $visit($rid,0); }

/* معلومات الأب */
$parentInfo=[];
foreach($byId as $id=>$r){
  $pid=$r['parent_id'];
  $parentInfo[$id]=($pid && isset($byId[$pid]))?($byId[$pid]['name'].' — '.$byId[$pid]['code']):'—';
}
?>
<!doctype html><html lang="ar" dir="rtl"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>شجرة الحسابات</title>
<link rel="stylesheet" href="/style.css">
<style>.tree-cell{white-space:nowrap}.tree-indent{display:inline-block;width:18px}.muted{opacity:.65}.nowrap{white-space:nowrap}</style>
</head><body>
<div class="navbar">
  <span class="brand">Garage<span class="dot">•</span>ERP</span>
  <span class="spacer"></span>
  <a class="btn" href="/accounts/edit.php">+ حساب جديد</a>
  <a class="btn" href="/index.php">لوحة التحكم</a>
</div>

<div class="container"><div class="card">
  <div class="card-header"><div class="card-title">شجرة الحسابات — بحث/تعديل/حذف</div></div>

  <form class="toolbar" method="get">
    <input class="input" name="q" value="<?=h($q)?>" placeholder="...اسم الحساب أو الكود" style="max-width:320px">
    <button class="btn btn-outline">بحث</button>
    <span class="spacer"></span><div class="badge">إجمالي: <?=h((string)count($rows))?></div>
  </form>

  <div class="table-wrap"><table class="table">
    <thead><tr><th>نشط؟</th><th>تابع لـ</th><th>النوع</th><th>اسم الحساب</th><th>الكود</th><th>إجراءات</th></tr></thead>
    <tbody>
      <?php if(empty($rows)): ?>
        <tr><td colspan="6" class="muted">لا توجد نتائج.</td></tr>
      <?php else: foreach($rows as $r): ?>
        <tr>
          <td><?= ((int)$r['is_active']===1?'✅':'❌') ?></td>
          <td><?= h($parentInfo[(int)$r['id']]??'—') ?></td>
          <td><?= h($typesMap[$r['type']]??$r['type']) ?></td>
          <td class="tree-cell"><?php for($i=0;$i<$r['depth'];$i++):?><span class="tree-indent"></span><?php endfor; ?><?=h($r['name'])?></td>
          <td><?= h($r['code']) ?></td>
          <td class="nowrap">
            <a class="btn btn-outline" href="/accounts/edit.php?id=<?=$r['id']?>">تعديل</a>
            <form action="/accounts/delete.php" method="post" style="display:inline" onsubmit="return confirm('حذف هذا الحساب؟');">
              <input type="hidden" name="csrf" value="<?=h(csrf_token())?>">
              <input type="hidden" name="id" value="<?=$r['id']?>">
              <button class="btn red">حذف</button>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table></div>
</div></div>
</body></html>
