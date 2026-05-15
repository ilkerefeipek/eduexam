<?php
/**
 * EduExam — SQL dosyası uygulayıcısı (PDO tabanlı).
 *
 * Neden bu helper var?
 *   XAMPP MariaDB 10.4 istemcisi MySQL 8 sunucusunun caching_sha2_password
 *   auth plugin'ini yükleyemiyor; bu yüzden `mysql.exe < file.sql` çalışmıyor.
 *   PHP mysqlnd protokolü auth'u kendisi handle ettiği için PDO sorunsuz
 *   çalışıyor. Bu helper SQL dosyalarını PDO üzerinden uygular.
 *
 * Kullanım:
 *   php apply_sql.php data/schema.sql
 *   php apply_sql.php data/seed.sql                     # otomatik bcrypt substitution
 *   php apply_sql.php data/seed.sql --no-substitute     # placeholder'ları bırak
 */

declare(strict_types=1);

if ($argc < 2) {
    fwrite(STDERR, "USAGE: php apply_sql.php <file.sql> [--no-substitute]\n");
    exit(1);
}

$file = $argv[1];
$noSubstitute = in_array('--no-substitute', array_slice($argv, 2), true);

if (!is_file($file)) {
    fwrite(STDERR, "FILE_NOT_FOUND: $file\n");
    exit(2);
}

$sql = file_get_contents($file);
if ($sql === false) {
    fwrite(STDERR, "READ_FAILED: $file\n");
    exit(3);
}

// Bcrypt placeholder substitution — seed.sql için
if (!$noSubstitute) {
    if (str_contains($sql, '__ADMIN_HASH__')) {
        $adminHash = password_hash('Egitmen123!', PASSWORD_BCRYPT);
        $sql = str_replace('__ADMIN_HASH__', $adminHash, $sql);
        fwrite(STDOUT, "SUBSTITUTED __ADMIN_HASH__\n");
    }
    if (str_contains($sql, '__USER_HASH__')) {
        $userHash = password_hash('Ogrenci123!', PASSWORD_BCRYPT);
        $sql = str_replace('__USER_HASH__', $userHash, $sql);
        fwrite(STDOUT, "SUBSTITUTED __USER_HASH__\n");
    }
}

// PDO bağlantısı — XAMPP varsayılan
$pdo = new PDO(
    'mysql:host=127.0.0.1;charset=utf8mb4',
    'root',
    '',
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => true, // multi-statement için
    ]
);

// Hedef DB seç (varsa)
try {
    $pdo->exec('USE edu_exam');
} catch (Throwable $e) {
    // edu_exam yok olabilir, schema.sql DB oluşturmaz; CREATE DATABASE root komutuyla
    // veya phpMyAdmin'le önceden yapılmış olmalı. Bu noktada PDO->exec ile yarat:
    $pdo->exec("CREATE DATABASE IF NOT EXISTS edu_exam CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec('USE edu_exam');
    fwrite(STDOUT, "CREATED edu_exam database\n");
}

/**
 * SQL dosyasını mantıklı statement'lara böl.
 * - `--` ile başlayan satırlar yorum.
 * - Tek-tırnak içindeki noktalı virgülleri pas geç.
 * - Statement sınırı: tırnak dışı `;`.
 */
function splitSqlStatements(string $sql): array
{
    $statements = [];
    $buf = '';
    $inSingle = false;
    $inDouble = false;
    $len = strlen($sql);
    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        $prev = $i > 0 ? $sql[$i - 1] : '';

        // -- yorum (satır sonuna kadar)
        if (!$inSingle && !$inDouble && $ch === '-' && ($i + 1 < $len) && $sql[$i + 1] === '-') {
            while ($i < $len && $sql[$i] !== "\n") { $i++; }
            continue;
        }
        if ($ch === "'" && $prev !== '\\' && !$inDouble) {
            $inSingle = !$inSingle;
        } elseif ($ch === '"' && $prev !== '\\' && !$inSingle) {
            $inDouble = !$inDouble;
        }

        if ($ch === ';' && !$inSingle && !$inDouble) {
            $trim = trim($buf);
            if ($trim !== '') {
                $statements[] = $trim;
            }
            $buf = '';
            continue;
        }
        $buf .= $ch;
    }
    $trim = trim($buf);
    if ($trim !== '') {
        $statements[] = $trim;
    }
    return $statements;
}

$statements = splitSqlStatements($sql);
$count = count($statements);
fwrite(STDOUT, "STATEMENTS=$count\n");

$start = microtime(true);
$executed = 0;
foreach ($statements as $i => $stmt) {
    try {
        $pdo->exec($stmt);
        $executed++;
    } catch (Throwable $e) {
        $head = substr($stmt, 0, 80);
        fwrite(STDERR, "FAILED at statement #" . ($i + 1) . ": " . $e->getMessage() . "\n  near: $head...\n");
        exit(4);
    }
}
$elapsed = round(microtime(true) - $start, 2);
fwrite(STDOUT, "EXECUTED=$executed of $count in {$elapsed}s\n");
fwrite(STDOUT, "OK\n");
