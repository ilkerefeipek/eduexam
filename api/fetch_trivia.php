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
$u = current_user();
if (($u['role'] ?? '') !== 'admin') {
    json_error('forbidden', 403);
}

$input = get_json_input();
if (!csrf_verify((string)($input['csrf'] ?? ''))) {
    json_error('csrf_invalid', 403);
}

$examId    = (int)($input['exam_id'] ?? 0);
$amount    = max(1, min(50, (int)($input['amount'] ?? 10)));
$category  = (int)($input['category'] ?? 0);
$difficulty = $input['difficulty'] ?? '';

// IDOR
$stmt = db()->prepare('SELECT id FROM exams WHERE id = ? AND created_by = ?');
$stmt->execute([$examId, $u['id']]);
if (!$stmt->fetchColumn()) {
    json_error('exam_not_found', 404);
}

$url = TRIVIA_API_ENDPOINT . '?amount=' . $amount . '&type=multiple';
if ($category > 0) {
    $url .= '&category=' . $category;
}
if (in_array($difficulty, ['easy', 'medium', 'hard'], true)) {
    $url .= '&difficulty=' . $difficulty;
}

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 10,
    CURLOPT_USERAGENT      => 'EduExam/0.1 (academic project)',
    CURLOPT_FOLLOWLOCATION => true,
]);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr  = curl_error($ch);
curl_close($ch);

if ($response === false || $httpCode !== 200) {
    json_error('trivia_unavailable', 503, ['detail' => $curlErr ?: ('http ' . $httpCode)]);
}

$data = json_decode($response, true);
if (!is_array($data) || !isset($data['response_code'])) {
    json_error('trivia_invalid_response', 503);
}
if ((int)$data['response_code'] !== 0) {
    json_error('trivia_no_results', 503, ['response_code' => $data['response_code']]);
}

$inserted = 0;
$pdo = db();
$ins = $pdo->prepare(
    'INSERT INTO questions (exam_id, question_text, option_a, option_b, option_c, option_d, correct_option, source, created_at)
     VALUES (?, ?, ?, ?, ?, ?, ?, "api", NOW())'
);

foreach ($data['results'] as $q) {
    $questionText = html_entity_decode((string)$q['question'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $correct      = html_entity_decode((string)$q['correct_answer'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $incorrect    = array_map(
        fn($s) => html_entity_decode((string)$s, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        (array)$q['incorrect_answers']
    );
    if (count($incorrect) < 3) continue;

    // Fisher-Yates shuffle (doğru + 3 yanlış)
    $options = [$correct, $incorrect[0], $incorrect[1], $incorrect[2]];
    for ($i = count($options) - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        [$options[$i], $options[$j]] = [$options[$j], $options[$i]];
    }
    $correctIdx = array_search($correct, $options, true);
    $letters = ['A','B','C','D'];
    $correctLetter = $letters[$correctIdx];

    $ins->execute([
        $examId, $questionText,
        $options[0], $options[1], $options[2], $options[3],
        $correctLetter,
    ]);
    $inserted++;
}

json_response([
    'success'  => true,
    'inserted' => $inserted,
    'requested' => $amount,
]);
