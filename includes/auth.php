<?php
// EduExam — oturum ve yetkilendirme katmanı
// güvenli session başlatma + role-guard fonksiyonları.
// auth/login.php session_regenerate_id(true) ekleyecektir.

declare(strict_types=1);

require_once __DIR__. '/../config/constants.php';
require_once __DIR__. '/helpers.php';
require_once __DIR__. '/security_headers.php';

// Output buffering — header() çağrılarının POST handler'lardan sonra
// güvenle çalışması için sınırsız buffer ekle. php.ini default 4096 byte;
// sidebar HTML'i bunu aşınca header auto-flush oluyordu.
ob_start();

// Session güvenli cookie ayarları — start'tan ÖNCE set edilmeli
if (session_status() === PHP_SESSION_NONE) {
 $isHttps = (
 (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
 || (($_SERVER['SERVER_PORT'] ?? 0) == 443)
 );
 session_set_cookie_params([
 'lifetime' => SESSION_LIFETIME,
 'path' => BASE_URL. '/',
 'domain' => '',
 'secure' => $isHttps,
 'httponly' => true,
 'samesite' => 'Lax',
 ]);
 session_name('EDUEXAMSESS');
 session_start();
}

/**
 * Oturum yoksa login sayfasına yönlendir + flash error.
 */
function require_login(): void
{
 if (!is_logged_in()) {
 flash('error', 'Bu sayfayı görmek için giriş yapmalısın.');
 redirect('/auth/login.php');
 exit;
 }
}

/**
 * Yalnız admin rolü; diğer durumlar 403 + flash + user dashboard'a yönlendir.
 */
function require_admin(): void
{
 require_login();
 $u = current_user();
 if (($u['role'] ?? '') !== 'admin') {
 http_response_code(403);
 flash('error', 'Bu sayfa yalnız eğitmenler içindir.');
 redirect('/user/dashboard.php');
 exit;
 }
}

/**
 * Yalnız öğrenci rolü.
 */
function require_user(): void
{
 require_login();
 $u = current_user();
 if (($u['role'] ?? '') !== 'user') {
 http_response_code(403);
 flash('error', 'Bu sayfa yalnız öğrenciler içindir.');
 redirect('/admin/dashboard.php');
 exit;
 }
}
