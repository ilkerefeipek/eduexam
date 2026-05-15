<?php
// Brute-force lockout helper'ları smoke test
declare(strict_types=1);

require __DIR__ . '/../../config/constants.php';
require __DIR__ . '/../../config/db.php';
require __DIR__ . '/../../includes/helpers.php';

$pass = 0; $fail = 0;
$check = function(string $name, bool $ok) use (&$pass, &$fail) {
    if ($ok) { echo "OK   $name\n"; $pass++; }
    else      { echo "FAIL $name\n"; $fail++; }
};

// Test izolasyonu: bu test e-postası seed'de YOK
$testEmail = 'lockout-test-' . bin2hex(random_bytes(4)) . '@eduexam.local';
$testIp    = '203.0.113.42';

// Temiz başlangıç
db()->prepare('DELETE FROM failed_logins WHERE email = ?')->execute([$testEmail]);

// 1) Hiç deneme yok → kilit yok
$check('is_locked_out before any attempts is false', is_locked_out($testEmail, $testIp) === false);

// 2) 4 başarısız deneme → henüz kilitlenmez (5 ile kilitlenir)
for ($i = 0; $i < 4; $i++) {
    record_failed_login($testEmail, $testIp);
}
$check('after 4 attempts not locked', is_locked_out($testEmail, $testIp) === false);

// 3) 5. başarısız deneme → kilit
record_failed_login($testEmail, $testIp);
$check('after 5 attempts locked', is_locked_out($testEmail, $testIp) === true);

// 4) Farklı IP'den aynı e-posta → kilit yok (IP+email bazlı)
$check('different IP same email not locked', is_locked_out($testEmail, '10.0.0.1') === false);

// 5) Aynı IP farklı e-posta → kilit yok
$otherEmail = 'other-' . bin2hex(random_bytes(4)) . '@eduexam.local';
$check('same IP different email not locked', is_locked_out($otherEmail, $testIp) === false);

// 6) Window dışındaki kayıt sayılmaz (manuel olarak eskiye çek)
db()->prepare('UPDATE failed_logins SET attempted_at = DATE_SUB(NOW(), INTERVAL 1 HOUR) WHERE email = ?')
    ->execute([$testEmail]);
$check('old attempts beyond window not counted', is_locked_out($testEmail, $testIp) === false);

// Temizlik
db()->prepare('DELETE FROM failed_logins WHERE email = ?')->execute([$testEmail]);

echo "---\nPASS=$pass FAIL=$fail\n";
exit($fail === 0 ? 0 : 1);
