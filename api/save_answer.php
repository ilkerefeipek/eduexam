<?php
require_once __DIR__. '/../includes/auth.php';
require_once __DIR__. '/../includes/helpers.php';
require_once __DIR__. '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
 json_error('method_not_allowed', 405);
}
if (!is_logged_in()) {
 json_error('unauthorized', 401);
}

$input = get_json_input();
$token = (string)($input['csrf'] ?? '');
if (!csrf_verify($token)) {
 json_error('csrf_invalid', 403);
}

// rate limit — saniyede çok fazla istek atmayı engelle.
// Normal akış: 60 dk sınav, max 50 soru → pencere başına 30 bol bol yeter.
if (rate_limit_hit('save_answer', 30, 10)) {
 json_error('rate_limited', 429);
}

$attemptId = (int)($input['attempt_id'] ?? 0);
$questionId = (int)($input['question_id'] ?? 0);
$selected = $input['selected_option'] ?? null;

if ($attemptId <= 0 || $questionId <= 0) {
 json_error('invalid_input', 422);
}
if ($selected !== null && !in_array($selected, ['A','B','C','D'], true)) {
 json_error('invalid_option', 422);
}

$user = current_user();
$pdo = db();

// IDOR + status check
$stmt = $pdo->prepare(
 'SELECT a.status, e.duration_minutes,
 TIMESTAMPDIFF(SECOND, a.started_at, NOW()) AS elapsed
 FROM exam_attempts a
 JOIN exams e ON e.id = a.exam_id
 WHERE a.id = ? AND a.user_id = ?'
);
$stmt->execute([$attemptId, $user['id']]);
$attempt = $stmt->fetch();

if (!$attempt) {
 json_error('attempt_not_found', 403);
}
if ($attempt['status'] !== 'in_progress') {
 json_error('attempt_closed', 409);
}
$remaining = ((int)$attempt['duration_minutes'] * 60) - (int)$attempt['elapsed'];
if ($remaining <= 0) {
 $pdo->prepare('UPDATE exam_attempts SET status = "timeout", finished_at = NOW() WHERE id = ?')
 ->execute([$attemptId]);
 json_error('attempt_timeout', 409, ['remaining' => 0]);
}

// Soru bu sınava ait mi?
$qCheck = $pdo->prepare(
 'SELECT q.id FROM questions q JOIN exam_attempts a ON a.exam_id = q.exam_id WHERE q.id = ? AND a.id = ?'
);
$qCheck->execute([$questionId, $attemptId]);
if (!$qCheck->fetchColumn()) {
 json_error('question_not_in_exam', 422);
}

// Upsert (UNIQUE attempt_id+question_id)
$upsert = $pdo->prepare(
 'INSERT INTO attempt_answers (attempt_id, question_id, selected_option, is_correct, answered_at)
 VALUES (?, ?, ?, 0, NOW())
 ON DUPLICATE KEY UPDATE
 selected_option = VALUES(selected_option),
 answered_at = NOW()'
);
$upsert->execute([$attemptId, $questionId, $selected]);

json_response([
 'success' => true,
 'remaining' => $remaining,
]);
