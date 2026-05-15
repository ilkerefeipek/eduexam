<?php
// EduExam — rate_limit_hit smoke test
require_once __DIR__ . '/../../includes/helpers.php';

// Session simulation
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
$_SESSION['_ratelimit'] = []; // sıfırla

$pass = 0; $fail = 0;
function check(bool $c, string $n): void {
    global $pass, $fail;
    if ($c) { echo "OK   $n\n"; $pass++; } else { echo "FAIL $n\n"; $fail++; }
}

// 5 hız limiti / 10 saniye penceresi
$key = 'test_endpoint';
$limit = 5;
$window = 10;

for ($i = 1; $i <= 5; $i++) {
    check(!rate_limit_hit($key, $limit, $window), "deneme $i limit altinda");
}
// 6. deneme limiti aşmalı
check(rate_limit_hit($key, $limit, $window), '6. deneme limit asti');

// Farklı key etkilenmemeli
check(!rate_limit_hit('other_key', $limit, $window), 'farkli key bagimsiz');

echo "---\nPASS=$pass FAIL=$fail\n";
exit($fail > 0 ? 1 : 0);
