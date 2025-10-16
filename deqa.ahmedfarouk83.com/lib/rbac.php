<?php
// /home/ahmedfarouk83/public_html/deqa.ahmedfarouk83.com/lib/rbac.php
declare(strict_types=1);

function current_user_id(): int {
  return (int)($_SESSION['user_id'] ?? 0);
}
function is_logged_in(): bool { return current_user_id() > 0; }

// cache permissions per request
function user_permissions(PDO $pdo, int $user_id): array {
  static $cache = [];
  if (isset($cache[$user_id])) return $cache[$user_id];
  $stmt = $pdo->prepare("SELECT permission_code FROM v_user_permissions WHERE user_id=?");
  $stmt->execute([$user_id]);
  $cache[$user_id] = array_column($stmt->fetchAll(), 'permission_code');
  return $cache[$user_id];
}
function hasPermission(PDO $pdo, string $code): bool {
  if (!is_logged_in()) return false;
  return in_array($code, user_permissions($pdo, current_user_id()), true);
}
function requireLogin(): void {
  if (!is_logged_in()) { header('Location: /deqa.ahmedfarouk83.com/auth/login.php'); exit; }
}
function requirePermission(PDO $pdo, string $code): void {
  requireLogin();
  if (!hasPermission($pdo, $code)) {
    http_response_code(403);
    exit('غير مسموح: لا تملك صلاحية الوصول لهذه الصفحة.');
  }
}
