<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/helpers.php';

$pass = 0; $fail = 0;
$check = function(string $name, bool $ok) use (&$pass, &$fail) {
    if ($ok) { echo "OK   $name\n"; $pass++; }
    else      { echo "FAIL $name\n"; $fail++; }
};

// E-posta validasyonu
$check('validate_email basic ok',          validate_email('foo@bar.com')        === true);
$check('validate_email TR domain ok',      validate_email('a.b+1@eduexam.local') === true);
$check('validate_email missing @ fails',   validate_email('foobar.com')         === false);
$check('validate_email empty fails',       validate_email('')                   === false);
$check('validate_email null fails',        validate_email(null)                 === false);
$check('validate_email space fails',       validate_email('a @b.com')           === false);

// Şifre politikası: ≥8 karakter + ≥1 büyük harf + ≥1 rakam
$check('password Egitmen123! valid',  password_strength_ok('Egitmen123!')   === true);
$check('password short fails',        password_strength_ok('Aa1')           === false);
$check('password no uppercase fails', password_strength_ok('abcdefg1')      === false);
$check('password no digit fails',     password_strength_ok('Abcdefgh')      === false);
$check('password empty fails',        password_strength_ok('')              === false);
$check('password null fails',         password_strength_ok(null)            === false);

echo "---\nPASS=$pass FAIL=$fail\n";
exit($fail === 0 ? 0 : 1);
