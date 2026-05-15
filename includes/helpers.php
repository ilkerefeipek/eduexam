<?php
// EduExam — yardımcı fonksiyonlar
// e (escape) + CSRF + flash + redirect + validation + session helper'ları.

declare(strict_types=1);

if (!function_exists('e')) {
 /**
 * HTML-safe escape. Tüm template çıktıları bu fonksiyondan geçer.
 */
 function e(?string $s): string
 {
 return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
 }
}

/**
 * Oturum başına bir kez üretilen CSRF token'ı döndürür.
 * 32 byte rastgele veriden 64-hex string.
 */
if (!function_exists('csrf_token')) {
 function csrf_token(): string
 {
 if (empty($_SESSION['_csrf'])) {
 $_SESSION['_csrf'] = bin2hex(random_bytes(32));
 }
 return $_SESSION['_csrf'];
 }
}

/**
 * Sabit-zamanlı (timing-safe) karşılaştırma ile CSRF token doğrulama.
 */
if (!function_exists('csrf_verify')) {
 function csrf_verify(?string $candidate): bool
 {
 if ($candidate === null || $candidate === '') {
 return false;
 }
 $expected = $_SESSION['_csrf'] ?? '';
 if ($expected === '') {
 return false;
 }
 return hash_equals($expected, $candidate);
 }
}

/**
 * Tarayıcıyı verilen relative path'e yönlendirir.
 * BASE_URL'i otomatik baş ekler. Çağıran exit() çalıştırmalı.
 */
if (!function_exists('redirect')) {
 function redirect(string $path): void
 {
 $base = defined('BASE_URL') ? BASE_URL : '';
 $url = (str_starts_with($path, 'http') ? $path : $base. $path);
 header('Location: '. $url);
 }
}

/**
 * Flash mesajı set eder (tür: 'success'|'error'|'info'|'warning').
 * flash_get() ile bir kez okunup tüketilir.
 */
if (!function_exists('flash')) {
 function flash(string $type, string $message): void
 {
 $_SESSION['_flash'][$type] = $message;
 }
}

/**
 * Flash mesajı okur ve tüketir (oturumdan siler). Olmayan tip için null.
 */
if (!function_exists('flash_get')) {
 function flash_get(string $type): ?string
 {
 $msg = $_SESSION['_flash'][$type] ?? null;
 if ($msg !== null) {
 unset($_SESSION['_flash'][$type]);
 }
 return $msg;
 }
}

/**
 * RFC 5321 uyumlu e-posta doğrulama.
 */
if (!function_exists('validate_email')) {
 function validate_email(?string $email): bool
 {
 if ($email === null || $email === '') {
 return false;
 }
 return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
 }
}

/**
 * EduExam şifre politikası: ≥8 karakter + ≥1 büyük harf + ≥1 rakam.
 * JS ön doğrulamada aynı kural uygulanır.
 */
if (!function_exists('password_strength_ok')) {
 function password_strength_ok(?string $pwd): bool
 {
 if ($pwd === null || strlen($pwd) < 8) {
 return false;
 }
 if (!preg_match('/[A-Z]/', $pwd)) return false;
 if (!preg_match('/[0-9]/', $pwd)) return false;
 return true;
 }
}

/**
 * Oturumda kullanıcı var mı?
 */
if (!function_exists('is_logged_in')) {
 function is_logged_in(): bool
 {
 return !empty($_SESSION['user']['id']);
 }
}

/**
 * Mevcut oturum sahibi: array['id','full_name','email','role'] veya null.
 */
if (!function_exists('current_user')) {
 function current_user(): ?array
 {
 return $_SESSION['user'] ?? null;
 }
}

/**
 * Başarısız login denemesini failed_logins tablosuna kaydeder.
 * Email + IP bazlı kayıt; brute-force lockout sayacı bunlara dayanır.
 */
if (!function_exists('record_failed_login')) {
 function record_failed_login(string $email, string $ip): void
 {
 $stmt = db()->prepare(
 'INSERT INTO failed_logins (email, ip, attempted_at) VALUES (?, ?, NOW())'
 );
 $stmt->execute([$email, $ip]);
 }
}

/**
 * Verilen (email, ip) çifti için son LOGIN_LOCKOUT_WINDOW saniyesi içinde
 * LOGIN_MAX_ATTEMPTS ve üzeri başarısız deneme varsa true döner.
 * Mantık: hem email hem IP eşleşmeli; saldırgan tek tarafı bilerek
 * başkasını kilitleyemez.
 */
if (!function_exists('is_locked_out')) {
 function is_locked_out(string $email, string $ip): bool
 {
 $stmt = db()->prepare(
 'SELECT COUNT(*) FROM failed_logins
 WHERE email = ? AND ip = ?
 AND attempted_at >= DATE_SUB(NOW(), INTERVAL ? SECOND)'
 );
 $stmt->execute([$email, $ip, LOGIN_LOCKOUT_WINDOW]);
 $count = (int)$stmt->fetchColumn();
 return $count >= LOGIN_MAX_ATTEMPTS;
 }
}

/**
 * JSON yanıt gönderir; çağıran kod ardından exit() çağrılır.
 * $exit=false yalnız testlerden çağrılır.
 */
if (!function_exists('json_response')) {
 function json_response(array $payload, int $status = 200, bool $exit = true): void
 {
 if (!headers_sent()) {
 http_response_code($status);
 header('Content-Type: application/json; charset=utf-8');
 header('Cache-Control: no-store');
 }
 echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
 if ($exit) { exit; }
 }
}

/**
 * JSON hata yanıtı. $extras success/error dışındaki alanlar.
 */
if (!function_exists('json_error')) {
 function json_error(string $code, int $status = 400, array $extras = [], bool $exit = true): void
 {
 $payload = array_merge(['success' => false, 'error' => $code], $extras);
 json_response($payload, $status, $exit);
 }
}

/**
 * php://input gövdesini JSON olarak decode eder. Boş veya invalid → fallback $_POST.
 */
if (!function_exists('get_json_input')) {
 function get_json_input(): array
 {
 $raw = file_get_contents('php://input');
 $arr = _decode_json_string((string)$raw);
 if (!empty($arr)) {
 return $arr;
 }
 return $_POST ?: [];
 }
}

/**
 * Internal: JSON string'i array'e decode et; hata durumlarında [].
 */
if (!function_exists('_decode_json_string')) {
 function _decode_json_string(string $s): array
 {
 if ($s === '') return [];
 $d = json_decode($s, true);
 return is_array($d) ? $d : [];
 }
}

/**
 * Session bazlı rate limit. Verilen key için belirtilen pencerede
 * limit aşıldıysa true döndürür (çağıran 429 vermeli).
 * Storage: $_SESSION['_ratelimit'][$key] = [timestamp1, timestamp2,...]
 * API endpoint'leri için temel koruma. Multi-server için Redis'e taşınır.
 */
if (!function_exists('rate_limit_hit')) {
 function rate_limit_hit(string $key, int $limit, int $windowSeconds): bool
 {
 if (session_status() !== PHP_SESSION_ACTIVE) {
 return false;
 }
 $now = time();
 $bucket = $_SESSION['_ratelimit'][$key] ?? [];
 $bucket = array_values(array_filter(
 $bucket,
 static fn($ts) => ($now - (int)$ts) < $windowSeconds
 ));
 if (count($bucket) >= $limit) {
 $_SESSION['_ratelimit'][$key] = $bucket;
 return true;
 }
 $bucket[] = $now;
 $_SESSION['_ratelimit'][$key] = $bucket;
 return false;
 }
}
