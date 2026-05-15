<?php
require_once __DIR__ . '/../config/db.php';
$pageTitle = 'EduExam · Sınav Sonucu';

require_once __DIR__ . '/../includes/user_header.php';

$user = current_user();
$pdo  = db();
$attemptId = (int)($_GET['attempt_id'] ?? 0);
if ($attemptId <= 0) {
    flash('error', 'Geçersiz sınav.');
    redirect('/user/dashboard.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT a.id, a.user_id, a.exam_id, a.started_at, a.finished_at, a.score, a.status,
            UNIX_TIMESTAMP(a.started_at) AS started_ts,
            UNIX_TIMESTAMP(a.finished_at) AS finished_ts,
            e.title, e.pass_score, e.duration_minutes, c.name AS category_name
       FROM exam_attempts a
       JOIN exams e ON e.id = a.exam_id
       LEFT JOIN categories c ON c.id = e.category_id
      WHERE a.id = ? AND a.user_id = ?'
);
$stmt->execute([$attemptId, $user['id']]);
$attempt = $stmt->fetch();

if (!$attempt) {
    flash('error', 'Sınav sonucu bulunamadı.');
    redirect('/user/dashboard.php');
    exit;
}

if ($attempt['status'] === 'in_progress') {
    redirect('/user/exam_play.php?attempt_id=' . $attemptId);
    exit;
}

$passed = (int)$attempt['score'] >= (int)$attempt['pass_score'];

$qStmt = $pdo->prepare(
    'SELECT q.id, q.question_text,
            q.option_a, q.option_b, q.option_c, q.option_d, q.correct_option,
            a.selected_option, a.is_correct
       FROM questions q
       LEFT JOIN attempt_answers a ON a.question_id = q.id AND a.attempt_id = ?
      WHERE q.exam_id = ?
      ORDER BY q.id ASC'
);
$qStmt->execute([$attemptId, (int)$attempt['exam_id']]);
$reviewQuestions = $qStmt->fetchAll();

$total   = count($reviewQuestions);
$correct = 0;
$wrong   = 0;
$empty   = 0;
foreach ($reviewQuestions as $rq) {
    if ($rq['selected_option'] === null) $empty++;
    elseif ((int)$rq['is_correct'] === 1) $correct++;
    else $wrong++;
}

$durationSec = ($attempt['finished_ts'] && $attempt['started_ts'])
    ? max(0, (int)$attempt['finished_ts'] - (int)$attempt['started_ts'])
    : 0;
$durationMin = (int)round($durationSec / 60);

$statusLabel = [
    'completed' => 'Tamamlandı',
    'timeout'   => 'Süre doldu',
];
?>

<link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/result.css">

<header class="mb-4">
    <h1><?= e($attempt['title']) ?></h1>
    <p class="text-muted">
        <span class="badge text-bg-light"><?= e($attempt['category_name'] ?? 'Diğer') ?></span>
        <span class="ms-2"><?= e($statusLabel[$attempt['status']] ?? $attempt['status']) ?></span>
        <span class="ms-2 text-muted">· <?= e(date('d.m.Y H:i', (int)$attempt['finished_ts'])) ?></span>
    </p>
</header>

<section class="result-card result-card--<?= $passed ? 'pass' : 'fail' ?>" aria-label="Sınav sonucu">
    <div class="result-card__score" aria-label="Puan">
        <?= (int)$attempt['score'] ?>
        <span class="result-card__score-max">/ 100</span>
    </div>
    <div class="result-card__badge result-card__badge--<?= $passed ? 'pass' : 'fail' ?>">
        <?= $passed ? 'Geçtin' : 'Geçemedin' ?>
    </div>
    <div class="result-card__hint">
        Geçer notu: <strong><?= (int)$attempt['pass_score'] ?></strong>
    </div>
</section>

<section class="result-stats" aria-label="Detaylı istatistikler">
    <div class="result-stat result-stat--correct">
        <div class="result-stat__value"><?= $correct ?></div>
        <div class="result-stat__label">Doğru</div>
    </div>
    <div class="result-stat result-stat--wrong">
        <div class="result-stat__value"><?= $wrong ?></div>
        <div class="result-stat__label">Yanlış</div>
    </div>
    <div class="result-stat result-stat--empty">
        <div class="result-stat__value"><?= $empty ?></div>
        <div class="result-stat__label">Boş</div>
    </div>
    <div class="result-stat result-stat--duration">
        <div class="result-stat__value result-duration"><?= $durationMin ?> dk</div>
        <div class="result-stat__label">Süre kullanımı</div>
    </div>
</section>

<section class="mb-5">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="mb-0">Soruları İncele</h2>
        <button class="btn btn-outline-secondary btn-sm review-toggle" type="button"
                data-bs-toggle="collapse" data-bs-target="#questionReview"
                aria-expanded="false" aria-controls="questionReview">
            <i class="bi bi-chevron-down" aria-hidden="true"></i> Aç / Kapat
        </button>
    </div>
    <div class="collapse" id="questionReview">
        <ol class="review-list">
        <?php foreach ($reviewQuestions as $i => $rq):
            $isCorrect = (int)$rq['is_correct'] === 1;
            $isEmpty   = $rq['selected_option'] === null;
        ?>
            <li class="review-question <?= $isCorrect ? 'review-question--correct' : ($isEmpty ? 'review-question--empty' : 'review-question--wrong') ?>">
                <div class="review-question__head">
                    <span class="review-question__num"><?= $i + 1 ?>.</span>
                    <span class="review-question__text"><?= e($rq['question_text']) ?></span>
                </div>
                <ul class="review-options list-unstyled">
                <?php foreach (['A','B','C','D'] as $letter):
                    $key = 'option_' . strtolower($letter);
                    $isThisCorrect = $rq['correct_option'] === $letter;
                    $isThisSelected = $rq['selected_option'] === $letter;
                    $cls = '';
                    if ($isThisCorrect) $cls = 'review-option--correct';
                    elseif ($isThisSelected) $cls = 'review-option--wrong';
                ?>
                    <li class="review-option <?= $cls ?>">
                        <span class="review-option__letter"><?= $letter ?></span>
                        <span class="review-option__text"><?= e($rq[$key]) ?></span>
                        <?php if ($isThisCorrect): ?>
                            <i class="bi bi-check-circle-fill" aria-label="doğru cevap"></i>
                        <?php elseif ($isThisSelected): ?>
                            <i class="bi bi-x-circle-fill" aria-label="seçtiğin yanlış cevap"></i>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
                </ul>
                <?php if ($isEmpty): ?>
                    <p class="text-muted small mb-0"><i class="bi bi-dash-circle" aria-hidden="true"></i> Bu soruyu cevaplamadın.</p>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
        </ol>
    </div>
</section>

<div class="d-flex gap-2 flex-wrap mb-4">
    <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/user/dashboard.php">
        <i class="bi bi-house" aria-hidden="true"></i> Anasayfa
    </a>
    <a class="btn btn-outline-secondary" href="<?= e(BASE_URL) ?>/user/history.php">
        <i class="bi bi-clock-history" aria-hidden="true"></i> Geçmişim
    </a>
</div>

<?php require_once __DIR__ . '/../includes/user_footer.php'; ?>
