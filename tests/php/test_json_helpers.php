<?php
// JSON helper'ları smoke test (output capture'a dayanır)
declare(strict_types=1);

require __DIR__ . '/../../config/constants.php';
require __DIR__ . '/../../includes/helpers.php';

$pass = 0; $fail = 0;
$check = function(string $name, bool $ok) use (&$pass, &$fail) {
    if ($ok) { echo "OK   $name\n"; $pass++; }
    else      { echo "FAIL $name\n"; $fail++; }
};

// 1) json_response success çıktı
ob_start();
json_response(['success' => true, 'id' => 42], 200, false);
$out = ob_get_clean();
$dec = json_decode($out, true);
$check('json_response valid JSON', $dec !== null);
$check('json_response success field', isset($dec['success']) && $dec['success'] === true);
$check('json_response id field', isset($dec['id']) && $dec['id'] === 42);

// 2) json_error 422 çıktı
ob_start();
json_error('validation_failed', 422, ['fields' => ['title']], false);
$out = ob_get_clean();
$dec = json_decode($out, true);
$check('json_error error field', isset($dec['error']) && $dec['error'] === 'validation_failed');
$check('json_error extras merged', isset($dec['fields']) && $dec['fields'] === ['title']);

// 3) _decode_json_string parse
$data = _decode_json_string('{"foo":"bar","n":7}');
$check('json string decoded', is_array($data) && $data['foo'] === 'bar' && $data['n'] === 7);

// 4) empty body returns []
$data = _decode_json_string('');
$check('empty body returns empty array', is_array($data) && empty($data));

// 5) invalid JSON returns []
$data = _decode_json_string('not-json');
$check('invalid JSON returns empty array', is_array($data) && empty($data));

echo "---\nPASS=$pass FAIL=$fail\n";
exit($fail === 0 ? 0 : 1);
