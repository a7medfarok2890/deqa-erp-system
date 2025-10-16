<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/guard.php';
require_once __DIR__.'/../lib/csrf.php';

header('Content-Type: application/json; charset=utf-8');

try {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    throw new Exception('Invalid method');
  }

  // 1) استقبل البيانات سواء JSON أو x-www-form-urlencoded
  $token = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
  $child = $_POST['child_id'] ?? null;
  $parent = $_POST['new_parent_id'] ?? null;

  if ($child === null || $parent === null) {
    $raw = file_get_contents('php://input');
    if ($raw) {
      $data = json_decode($raw, true);
      if (json_last_error() === JSON_ERROR_NONE) {
        $token  = $data['csrf'] ?? $token;
        $child  = $data['child_id'] ?? $child;
        $parent = $data['new_parent_id'] ?? $parent;
      }
    }
  }

  // 2) CSRF
  if (!csrf_validate($token ?? '')) {
    throw new Exception('CSRF failed');
  }

  $child  = (int)$child;
  $parent = (int)$parent;
  if ($child <= 0) throw new Exception('Invalid child id');
  if ($parent < 0) throw new Exception('Invalid parent id');

  // 3) تحقق من وجود الحسابات
  $st = $conn->prepare("SELECT id,parent_id FROM accounts WHERE id=?");
  $st->bind_param('i',$child); $st->execute();
  $crow = $st->get_result()->fetch_assoc();
  if (!$crow) throw new Exception('Child not found');

  if ($parent !== 0) {
    $st = $conn->prepare("SELECT id,parent_id FROM accounts WHERE id=?");
    $st->bind_param('i',$parent); $st->execute();
    $prow = $st->get_result()->fetch_assoc();
    if (!$prow) throw new Exception('Parent not found');
  }

  if ($child === $parent) throw new Exception('Cannot move under itself');

  // 4) امنع الحلقة (child داخل أحفاده)
  if ($parent !== 0) {
    $walker = $parent;
    while ($walker) {
      if ($walker === $child) throw new Exception('Cycle detected');
      $q = $conn->prepare("SELECT parent_id FROM accounts WHERE id=?");
      $q->bind_param('i',$walker); $q->execute();
      $r = $q->get_result()->fetch_assoc();
      $walker = $r ? (int)$r['parent_id'] : 0;
    }
  }

  // 5) حدّث الأب
  $q = $conn->prepare("UPDATE accounts SET parent_id=? WHERE id=?");
  $p = $parent ?: null;  // NULL للجذر
  $q->bind_param('ii', $p, $child);
  $q->execute();

  echo json_encode(['ok'=>true], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  http_response_code(400);
  echo json_encode(['ok'=>false,'error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
