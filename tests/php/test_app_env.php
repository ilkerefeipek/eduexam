<?php
// EduExam — APP_ENV sabiti smoke test
require_once __DIR__ . '/../../config/constants.php';

$pass = 0;
$fail = 0;
function check(bool $cond, string $name): void {
    global $pass, $fail;
    if ($cond) { echo "OK   $name\n"; $pass++; }
    else       { echo "FAIL $name\n"; $fail++; }
}

check(defined('APP_ENV'), 'APP_ENV constant tanımlı');
check(defined('APP_ENV') && in_array(APP_ENV, ['development', 'production'], true), 'APP_ENV development veya production');

echo "---\nPASS=$pass FAIL=$fail\n";
exit($fail > 0 ? 1 : 0);
