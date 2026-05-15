<?php
// EduExam — PDO veritabanı bağlantısı (singleton)
// gerçek bağlantı. ini_set'ler yalnız bu dosyaya bağlıdır
// ve production hardening sırasında kapatılacaktır.

declare(strict_types=1);

require_once __DIR__. '/constants.php';

// Geliştirme ortamı için (XAMPP varsayılan)
const DB_HOST = '127.0.0.1';
const DB_NAME = 'edu_exam';
const DB_USER = 'root';
const DB_PASS = '';
const DB_CHARSET = 'utf8mb4';

// APP_ENV'e bağlı hata gösterimi.
// Production'da display_errors=0 (kullanıcıya stack trace sızdırmaz),
// log_errors=1 ile dosyaya yazar; development'ta tam ekran error.
if (APP_ENV === 'production') {
 ini_set('display_errors', '0');
 ini_set('log_errors', '1');
 error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
} else {
 ini_set('display_errors', '1');
 error_reporting(E_ALL);
}

/**
 * PDO singleton. Tüm sayfalar bu fonksiyon üzerinden DB'ye erişir.
 * Prepared statements zorunlu (EMULATE_PREPARES = false).
 */
function db(): PDO
{
 static $pdo = null;
 if ($pdo instanceof PDO) {
 return $pdo;
 }
 $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
 $pdo = new PDO($dsn, DB_USER, DB_PASS, [
 PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
 PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
 PDO::ATTR_EMULATE_PREPARES => false,
 PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci, time_zone = '+03:00'",
 ]);
 return $pdo;
}
