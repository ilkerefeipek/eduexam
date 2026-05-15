<?php
// CSRF helper smoke test
declare(strict_types=1);

// Session başlatmak gerekiyor (helpers içinde $_SESSION kullanılır)
session_start();
require __DIR__ . '/../../includes/helpers.php';

$pass = 0; $fail = 0;
$check = function(string $name, bool $ok) use (&$pass, &$fail) {
    if ($ok) { echo "OK   $name\n"; $pass++; }
    else      { echo "FAIL $name\n"; $fail++; }
};

// 1) İlk csrf_token() çağrısı 64-hex string döndürür
$t1 = csrf_token();
$check('csrf_token() returns 64-char hex string', is_string($t1) && strlen($t1) === 64 && ctype_xdigit($t1));

// 2) İkinci çağrıda aynı token gelir (oturum başına stabil)
$t2 = csrf_token();
$check('csrf_token() stable within session', $t1 === $t2);

// 3) csrf_verify($t1) true döner
$check('csrf_verify(valid token) true', csrf_verify($t1) === true);

// 4) Yanlış token false döner
$check('csrf_verify(wrong) false', csrf_verify(str_repeat('0', 64)) === false);

// 5) Boş string false döner
$check('csrf_verify("") false', csrf_verify('') === false);

echo "---\nPASS=$pass FAIL=$fail\n";
exit($fail === 0 ? 0 : 1);
