<?php
// EduExam — tests için failed_logins temizleyici.
// Kullanım: php reset_failed_logins.php <email>
// CLI-only — Apache directory deny ile zaten web'den erişilemez.

declare(strict_types=1);

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}
if ($argc < 2) {
    fwrite(STDERR, "USAGE: php reset_failed_logins.php <email>\n");
    exit(1);
}
$email = $argv[1];

require __DIR__ . '/../../config/db.php';
$stmt = db()->prepare('DELETE FROM failed_logins WHERE email = ?');
$stmt->execute([$email]);
$count = $stmt->rowCount();
echo "DELETED=$count failed_logins for $email\n";
