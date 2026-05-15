<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('method_not_allowed', 405);
}
if (!is_logged_in()) {
    json_error('unauthorized', 401);
}
$u = current_user();

$pdo = db();
$type = (string)($_GET['type'] ?? 'exam_stats');

// Ogrenci kendi gecmis puanlari icin (doc Bolum 8.4 line chart)
if ($type === 'user_history') {
    $stmt = $pdo->prepare(
        'SELECT a.id, a.score, a.finished_at, e.title
           FROM exam_attempts a
           JOIN exams e ON e.id = a.exam_id
          WHERE a.user_id = ? AND a.status IN ("completed","timeout")
          ORDER BY a.finished_at ASC'
    );
    $stmt->execute([$u['id']]);
    $rows = $stmt->fetchAll();
    json_response([
        'success' => true,
        'type'    => 'user_history',
        'series'  => array_map(
            fn($r) => [
                'at'    => $r['finished_at'],
                'score' => (int)$r['score'],
                'title' => $r['title'],
            ],
            $rows
        ),
    ]);
}

// Bundan sonrasi admin-only (sinav istatistikleri)
if (($u['role'] ?? '') !== 'admin') {
    json_error('forbidden', 403);
}

$examId = (int)($_GET['exam_id'] ?? 0);
if ($examId <= 0) {
    json_error('invalid_input', 422);
}

$stmt = $pdo->prepare('SELECT id, title, pass_score FROM exams WHERE id = ? AND created_by = ?');
$stmt->execute([$examId, $u['id']]);
$exam = $stmt->fetch();
if (!$exam) {
    json_error('exam_not_found', 404);
}
$passScore = (int)$exam['pass_score'];

// 1) Sınıf ortalaması + en yuksek + en dusuk + attempt sayisi
//    (doc Bolum 8.4: "Sinav bazinda ortalama, en yuksek, en dusuk puan kartlari")
$stmt = $pdo->prepare(
    'SELECT AVG(score) AS avg, MIN(score) AS min, MAX(score) AS max, COUNT(*) AS attempt_count
       FROM exam_attempts WHERE exam_id = ? AND status = "completed"'
);
$stmt->execute([$examId]);
$avgRow = $stmt->fetch();
$average = $avgRow['avg'] !== null ? round((float)$avgRow['avg'], 1) : 0.0;
$minScore = $avgRow['min'] !== null ? (int)$avgRow['min'] : 0;
$maxScore = $avgRow['max'] !== null ? (int)$avgRow['max'] : 0;
$attemptCount = (int)$avgRow['attempt_count'];

// 2) Başarı dağılımı
$stmt = $pdo->prepare(
    'SELECT
        SUM(score >= 0 AND score < 25) AS d_0_25,
        SUM(score >= 25 AND score < 50) AS d_25_50,
        SUM(score >= 50 AND score < 75) AS d_50_75,
        SUM(score >= 75 AND score <= 100) AS d_75_100
       FROM exam_attempts WHERE exam_id = ? AND status = "completed"'
);
$stmt->execute([$examId]);
$dist = $stmt->fetch();

// 3) En çok yanlış cevaplanan 5 soru
$stmt = $pdo->prepare(
    'SELECT q.id, q.question_text,
            SUM(a.selected_option IS NOT NULL AND a.is_correct = 0) AS wrong_count,
            SUM(a.selected_option IS NULL) AS empty_count
       FROM questions q
       LEFT JOIN attempt_answers a ON a.question_id = q.id
       LEFT JOIN exam_attempts ea ON ea.id = a.attempt_id AND ea.status = "completed"
      WHERE q.exam_id = ?
      GROUP BY q.id, q.question_text
      ORDER BY wrong_count DESC, empty_count DESC
      LIMIT 5'
);
$stmt->execute([$examId]);
$hardest = $stmt->fetchAll();

// 4) Zaman trendi
$stmt = $pdo->prepare(
    'SELECT DATE_FORMAT(finished_at, "%Y-%m-%d %H:%i") AS at, score
       FROM exam_attempts
      WHERE exam_id = ? AND status = "completed"
      ORDER BY finished_at ASC'
);
$stmt->execute([$examId]);
$timeSeries = $stmt->fetchAll();

// 5) Geçen / kalan
$stmt = $pdo->prepare(
    'SELECT SUM(score >= ?) AS pass_count, SUM(score < ?) AS fail_count
       FROM exam_attempts WHERE exam_id = ? AND status = "completed"'
);
$stmt->execute([$passScore, $passScore, $examId]);
$pfRow = $stmt->fetch();

json_response([
    'success' => true,
    'exam'    => ['id' => (int)$exam['id'], 'title' => $exam['title'], 'pass_score' => $passScore],
    'average' => $average,
    'min_score' => $minScore,
    'max_score' => $maxScore,
    'attempt_count' => $attemptCount,
    'distribution' => [
        '0_25'   => (int)($dist['d_0_25'] ?? 0),
        '25_50'  => (int)($dist['d_25_50'] ?? 0),
        '50_75'  => (int)($dist['d_50_75'] ?? 0),
        '75_100' => (int)($dist['d_75_100'] ?? 0),
    ],
    'hardest_questions' => array_map(
        fn($r) => [
            'id'          => (int)$r['id'],
            'text'        => $r['question_text'],
            'wrong_count' => (int)$r['wrong_count'],
            'empty_count' => (int)$r['empty_count'],
        ],
        $hardest
    ),
    'time_series' => array_map(
        fn($r) => ['at' => $r['at'], 'score' => (int)$r['score']],
        $timeSeries
    ),
    'pass_fail' => [
        'pass' => (int)($pfRow['pass_count'] ?? 0),
        'fail' => (int)($pfRow['fail_count'] ?? 0),
    ],
]);
