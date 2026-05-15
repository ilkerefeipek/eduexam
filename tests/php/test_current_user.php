<?php
declare(strict_types=1);
session_start();
require __DIR__ . '/../../includes/helpers.php';

$pass = 0; $fail = 0;
$check = function(string $name, bool $ok) use (&$pass, &$fail) {
    if ($ok) { echo "OK   $name\n"; $pass++; }
    else      { echo "FAIL $name\n"; $fail++; }
};

// Logout durumu
$_SESSION = []; // temiz session
$check('is_logged_in() false when no session',  is_logged_in() === false);
$check('current_user() null when no session',   current_user() === null);

// Login simülasyonu
$_SESSION['user'] = ['id' => 42, 'full_name' => 'Test User', 'email' => 't@e.com', 'role' => 'user'];
$check('is_logged_in() true after session set', is_logged_in() === true);

$u = current_user();
$check('current_user() returns array',    is_array($u));
$check('current_user()[id] == 42',         ($u['id'] ?? null) === 42);
$check('current_user()[role] == "user"',   ($u['role'] ?? null) === 'user');

echo "---\nPASS=$pass FAIL=$fail\n";
exit($fail === 0 ? 0 : 1);
