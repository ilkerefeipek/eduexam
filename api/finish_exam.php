<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('method_not_allowed', 405);
}
if (!is_logged_in()) {
    json_error('unauthorized', 401);
}

$input = get_json_input();
if (!csrf_verify((string)($input['csrf'] ?? ''))) {
    json_error('csrf_invalid', 403);
}
$attemptId = (int)($input['attempt_id'] ?? 0);
if ($attemptId <= 0) {
    json_error('invalid_input', 422);
}

$user = current_user();
$pdo  = db();

// IDOR + ownership + status
$stmt = $pdo->prepare(
    'SELECT a.status, a.exam_id, e.pass_score
       FROM exam_attempts a
       JOIN exams e ON e.id = a.exam_id
      WHERE a.id = ? AND a.user_id = ?'
);
$stmt->execute([$attemptId, $user['id']]);
$row = $stmt->fetch();
if (!$row) {
    json_error('attempt_not_found', 403);
}
if ($row['status'] !== 'in_progress') {
    json_error('attempt_already_finished', 409, ['status' => $row['status']]);
}
$examId    = (int)$row['exam_id'];
$passScore = (int)$row['pass_score'];

$pdo->beginTransaction();
try {
    // is_correct alanını SQL'de toplu güncelle
    $pdo->prepare(
        'UPDATE attempt_answers a
           JOIN questions q ON q.id = a.question_id
            SET a.is_correct = (a.selected_option IS NOT NULL AND a.selected_option = q.correct_option)
          WHERE a.attempt_id = ?'
    )->execute([$attemptId]);

    $stmt = $pdo->prepare(
        'SELECT
            (SELECT COUNT(*) FROM questions WHERE exam_id = ?) AS total,
            (SELECT COUNT(*) FROM attempt_answers WHERE attempt_id = ? AND is_correct = 1) AS correct,
            (SELECT COUNT(*) FROM attempt_answers WHERE attempt_id = ? AND selected_option IS NOT NULL AND is_correct = 0) AS wrong'
    );
    $stmt->execute([$examId, $attemptId, $attemptId]);
    $tally = $stmt->fetch();

    $total   = (int)$tally['total'];
    $correct = (int)$tally['correct'];
    $wrong   = (int)$tally['wrong'];
    $empty   = $total - $correct - $wrong;
    $score   = $total > 0 ? (int)round(($correct / $total) * 100) : 0;
    $passed  = $score >= $passScore;

    $pdo->prepare(
        'UPDATE exam_attempts SET status = "completed", finished_at = NOW(), score = ? WHERE id = ?'
    )->execute([$score, $attemptId]);

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    json_error('finish_failed', 500);
}

json_response([
    'success'    => true,
    'score'      => $score,
    'correct'    => $correct,
    'wrong'      => $wrong,
    'empty'      => $empty,
    'total'      => $total,
    'passed'     => $passed,
    'pass_score' => $passScore,
]);
