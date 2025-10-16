<?php
// /lib/security.php
declare(strict_types=1);

// رؤوس أمان خفيفة
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

// جلسة آمنة
if (session_status() !== PHP_SESSION_ACTIVE) {
  ini_set('session.use_strict_mode', '1');
  ini_set('session.cookie_httponly', '1');
  ini_set('session.cookie_samesite', 'Strict'); // غيّرها Lax لو عندك عودة من بوابة دفع
  // إن كان الموقع HTTPS فعِّل:
  // ini_set('session.cookie_secure', '1');
  session_start();
}
