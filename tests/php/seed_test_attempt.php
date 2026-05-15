<?php
// Test için in_progress attempt yarat veya mevcudunu döndür.
// Kullanım: php seed_test_attempt.php <user_email> <exam_id>

declare(strict_types=1);

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }
if ($argc < 3) {
    fwrite(STDERR, "USAGE: php seed_test_attempt.php <user_email> <exam_id>\n");
    exit(1);
}
$email = $argv[1];
$examId = (int)$argv[2];

require __DIR__ . '/../../config/db.php';
$pdo = db();

$u = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$u->execute([$email]);
$userId = (int)$u->fetchColumn();
if ($userId <= 0) { fwrite(STDERR, "user not found\n"); exit(2); }

// Idempotent: mevcut in_progress varsa onu kullan
$find = $pdo->prepare('SELECT id FROM exam_attempts WHERE user_id = ? AND exam_id = ? AND status = "in_progress" ORDER BY id DESC LIMIT 1');
$find->execute([$userId, $examId]);
$existing = (int)$find->fetchColumn();
if ($existing > 0) {
    echo $existing . PHP_EOL;
    exit(0);
}

$ins = $pdo->prepare('INSERT INTO exam_attempts (user_id, exam_id, started_at, status) VALUES (?, ?, NOW(), "in_progress")');
$ins->execute([$userId, $examId]);
$id = (int)$pdo->lastInsertId();
// Boş placeholder attempt_answers (her soru için bir satır)
$qStmt = $pdo->prepare('SELECT id FROM questions WHERE exam_id = ?');
$qStmt->execute([$examId]);
foreach ($qStmt->fetchAll(PDO::FETCH_COLUMN) as $qid) {
    $pdo->prepare('INSERT INTO attempt_answers (attempt_id, question_id, selected_option, is_correct) VALUES (?, ?, NULL, 0)')
        ->execute([$id, $qid]);
}
echo $id . PHP_EOL;
