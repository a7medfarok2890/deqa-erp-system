<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// -- New: Define default pages for each role --
const ROLE_DEFAULT_PAGES = [
    'admin'           => '/index.php',
    'accountant'      => '/reports/index.php',
    'service_advisor' => '/supervisor_dashboard.php', // The supervisor's main page
    'cashier'         => '/receipts/list.php'
];
// ---------------------------------------------

function attempt_login(PDO $pdo, string $identifier, string $password): bool
{
    $stmt = $pdo->prepare("SELECT * FROM users WHERE (email = ? OR username = ?) AND is_active = 1 AND deleted_at IS NULL");
    $stmt->execute([$identifier, $identifier]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['branch_id'] = $user['branch_id'];

        $permissions_stmt = $pdo->prepare("
            SELECT p.code FROM permissions p
            JOIN role_permissions rp ON p.id = rp.permission_id
            JOIN roles r ON r.id = rp.role_id
            WHERE r.name = ?
        ");
        $permissions_stmt->execute([$user['role']]);
        $_SESSION['permissions'] = $permissions_stmt->fetchAll(PDO::FETCH_COLUMN, 0);
        
        return true;
    }
    return false;
}

// --- New helper function to get the user's default page ---
function get_user_default_page(): string
{
    $role = $_SESSION['user_role'] ?? '';
    // Return the role's default page, or the login page if not found
    return ROLE_DEFAULT_PAGES[$role] ?? '/auth/login.php';
}
// --------------------------------------------------------

function has_permission(string $permission_code): bool
{
    if (!is_logged_in()) return false;
    if ($_SESSION['user_role'] === 'admin') return true;
    return in_array($permission_code, $_SESSION['permissions'] ?? []);
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

function logout(): void
{
    $_SESSION = [];
    session_unset();
    session_destroy();
    header("Location: /auth/login.php");
    exit();
}