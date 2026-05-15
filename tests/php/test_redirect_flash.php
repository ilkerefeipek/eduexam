<?php
declare(strict_types=1);
session_start();
require __DIR__ . '/../../includes/helpers.php';

$pass = 0; $fail = 0;
$check = function(string $name, bool $ok) use (&$pass, &$fail) {
    if ($ok) { echo "OK   $name\n"; $pass++; }
    else      { echo "FAIL $name\n"; $fail++; }
};

// flash() set + flash_get() consume
flash('success', 'kaydedildi');
$got = flash_get('success');
$check('flash set/get value matches', $got === 'kaydedildi');

// İkinci flash_get aynı tip null döner (consume)
$check('flash_get same key consumed (null)', flash_get('success') === null);

// Olmayan key null döner
$check('flash_get missing key null', flash_get('does_not_exist') === null);

// İki tipi karıştır
flash('error', 'olmadı');
flash('info', 'bilgi');
$check('flash multiple keys: error', flash_get('error') === 'olmadı');
$check('flash multiple keys: info',  flash_get('info')  === 'bilgi');

echo "---\nPASS=$pass FAIL=$fail\n";
exit($fail === 0 ? 0 : 1);
