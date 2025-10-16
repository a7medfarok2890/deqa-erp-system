<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/** إنشاء/إرجاع رمز CSRF مخزن في السيشن */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** التحقق من CSRF لطلبات POST وإيقاف التنفيذ إن فشل */
function csrf_validate_or_die(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        exit('Method Not Allowed');
    }
    $sent  = $_POST['csrf'] ?? '';
    $saved = $_SESSION['csrf'] ?? '';
    if (!$sent || !$saved || !hash_equals($saved, $sent)) {
        http_response_code(419);
        exit('CSRF validation failed');
    }
}

declare(strict_types=1);

// تأكد أن السيشن شغّالة
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/**
 * توليد/إرجاع رمز CSRF وتخزينه في السيشن.
 */
if (!function_exists('csrf_token')) {
    function csrf_token(): string {
        if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }
}

/**
 * فحص CSRF وإرجاع true/false (لا يخرج من التنفيذ).
 */
if (!function_exists('csrf_validate')) {
    function csrf_validate(?string $token): bool {
        if (!isset($_SESSION['csrf']) || !is_string($token)) {
            return false;
        }
        return hash_equals($_SESSION['csrf'], $token);
    }
}

/**
 * فحص CSRF والخروج برسالة خطأ عند الفشل (متوافق مع صفحات قديمة).
 */
if (!function_exists('csrf_validate_or_die')) {
    function csrf_validate_or_die(?string $token): void {
        if (!csrf_validate($token)) {
            http_response_code(400);
            exit('CSRF');
        }
    }
}
