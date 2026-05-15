<?php
// Test attempt'lerini temizler (id > 2 olanlar; seed'in 1 ve 2 kalır)
declare(strict_types=1);
if (php_sapi_name() !== 'cli') { exit('CLI only'); }
require __DIR__ . '/../../config/db.php';
$n = db()->exec('DELETE FROM exam_attempts WHERE id > 2');
echo "DELETED=$n test attempts\n";
