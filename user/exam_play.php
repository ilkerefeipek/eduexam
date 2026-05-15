<?php
require_once __DIR__ . '/../config/db.php';
$pageTitle = 'EduExam · Sınav';

require_once __DIR__ . '/../includes/user_header.php';

$user = current_user();
$pdo  = db();

$attemptId = (int)($_GET['attempt_id'] ?? 0);
if ($attemptId <= 0) {
    flash('error', 'Geçersiz sınav oturumu.');
    redirect('/user/available_exams.php');
    exit;
}

// IDOR + status + time
$stmt = $pdo->prepare(
    'SELECT a.id, a.exam_id, a.status, a.started_at,
            UNIX_TIMESTAMP(a.started_at) AS started_ts,
            UNIX_TIMESTAMP(NOW()) AS now_ts,
            e.title, e.duration_minutes, e.pass_score
       FROM exam_attempts a
       JOIN exams e ON e.id = a.exam_id
      WHERE a.id = ? AND a.user_id = ?'
);
$stmt->execute([$attemptId, $user['id']]);
$attempt = $stmt->fetch();

if (!$attempt) {
    flash('error', 'Sınav oturumu bulunamadı.');
    redirect('/user/available_exams.php');
    exit;
}

if ($attempt['status'] !== 'in_progress') {
    flash('info', 'Bu sınav zaten tamamlanmış.');
    redirect('/user/exam_result.php?attempt_id=' . $attemptId);
    exit;
}

// Süre kontrolü server-side
$elapsed   = (int)$attempt['now_ts'] - (int)$attempt['started_ts'];
$duration  = (int)$attempt['duration_minutes'] * 60;
$remaining = $duration - $elapsed;
if ($remaining <= 0) {
    $pdo->prepare('UPDATE exam_attempts SET status = "timeout", finished_at = NOW() WHERE id = ?')->execute([$attemptId]);
    flash('error', 'Sınav süresi doldu.');
    redirect('/user/exam_result.php?attempt_id=' . $attemptId);
    exit;
}

// Sorular + mevcut cevaplar
$qStmt = $pdo->prepare('SELECT id, question_text, option_a, option_b, option_c, option_d FROM questions WHERE exam_id = ? ORDER BY id ASC');
$qStmt->execute([(int)$attempt['exam_id']]);
$questions = $qStmt->fetchAll();

$aStmt = $pdo->prepare('SELECT question_id, selected_option FROM attempt_answers WHERE attempt_id = ?');
$aStmt->execute([$attemptId]);
$existingAnswers = [];
foreach ($aStmt->fetchAll() as $row) {
    $existingAnswers[(int)$row['question_id']] = $row['selected_option'];
}

$jsState = [
    'attempt_id'        => (int)$attempt['id'],
    'csrf'              => csrf_token(),
    'remaining_seconds' => $remaining,
    'duration_seconds'  => $duration,
    'questions'         => array_map(fn($q) => [
        'id' => (int)$q['id'],
        'text' => $q['question_text'],
        'options' => ['A' => $q['option_a'], 'B' => $q['option_b'], 'C' => $q['option_c'], 'D' => $q['option_d']],
    ], $questions),
    'answers'           => $existingAnswers,
    'base_url'          => BASE_URL,
];
?>

<link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/exam.css">

<div class="exam-shell" data-attempt-id="<?= (int)$attempt['id'] ?>">
    <header class="exam-bar">
        <div class="exam-bar__title">
            <h1 class="h5 mb-0"><?= e($attempt['title']) ?></h1>
        </div>
        <div class="exam-bar__timer" id="exam-timer" aria-live="polite" aria-atomic="true">
            <i class="bi bi-clock" aria-hidden="true"></i>
            <span id="exam-timer-display">--:--</span>
        </div>
        <div class="exam-bar__actions">
            <button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#finishExamModal">
                <i class="bi bi-check-circle" aria-hidden="true"></i> Sınavı Bitir
            </button>
        </div>
    </header>

    <div class="exam-body">
        <aside class="exam-navigator" aria-label="Soru navigatörü">
            <h2 class="h6 mb-2">Sorular</h2>
            <ol class="exam-navigator__grid" id="exam-navigator-grid">
                <?php foreach ($questions as $i => $q):
                    $idx = $i + 1;
                    $answered = isset($existingAnswers[(int)$q['id']]) && $existingAnswers[(int)$q['id']] !== null;
                ?>
                <li>
                    <button type="button"
                            class="exam-nav-btn<?= $i === 0 ? ' is-current' : '' ?><?= $answered ? ' is-answered' : '' ?>"
                            data-question-index="<?= $i ?>"
                            data-question-id="<?= (int)$q['id'] ?>"
                            aria-label="Soru <?= $idx ?><?= $answered ? ' (cevaplandı)' : '' ?>">
                        <?= $idx ?>
                    </button>
                </li>
                <?php endforeach; ?>
            </ol>
            <div class="exam-navigator__legend" aria-hidden="true">
                <span class="legend-item legend-item--current">Mevcut</span>
                <span class="legend-item legend-item--answered">Cevaplandı</span>
                <span class="legend-item">Cevaplanmadı</span>
            </div>
        </aside>

        <section class="exam-question" id="exam-question-panel" aria-live="polite">
            <!-- Soru içeriği JS ile render edilir -->
        </section>
    </div>

    <!-- Finish onay modalı -->
    <div class="modal fade" id="finishExamModal" tabindex="-1" aria-labelledby="finishExamModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="finishExamModalLabel">Sınavı bitir</h2>
                </div>
                <div class="modal-body">
                    <p>Sınavı bitirmek üzeresin. Cevaplarını sonradan değiştiremezsin. <span id="finishUnansweredHint" class="text-muted small d-block mt-2"></span></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">İptal</button>
                    <button type="button" class="btn btn-danger" id="finishExamConfirm">Evet, bitir</button>
                </div>
            </div>
        </div>
    </div>

    <div class="exam-toast-region" id="exam-toast-region" aria-live="assertive" aria-atomic="true"></div>
</div>

<script>
window.EDUEXAM_STATE = <?= json_encode($jsState, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
<script src="<?= e(BASE_URL) ?>/assets/js/ajax.js" defer></script>
<script src="<?= e(BASE_URL) ?>/assets/js/exam-navigator.js" defer></script>
<script src="<?= e(BASE_URL) ?>/assets/js/exam-timer.js" defer></script>

<?php require_once __DIR__ . '/../includes/user_footer.php'; ?>
