<?php
require_once __DIR__ . '/../config/db.php';
$pageTitle = 'EduExam · Sınav Başlat';

require_once __DIR__ . '/../includes/user_header.php';

$user = current_user();
$pdo  = db();

$examId = (int)($_GET['exam_id'] ?? $_POST['exam_id'] ?? 0);
if ($examId <= 0) {
    flash('error', 'Sınav bulunamadı.');
    redirect('/user/available_exams.php');
    exit;
}

// Sınav aktif ve zaman penceresinde mi?
$stmt = $pdo->prepare(
    'SELECT e.id, e.title, e.duration_minutes, e.pass_score, e.start_at, e.end_at, c.name AS category_name,
            (SELECT COUNT(*) FROM questions q WHERE q.exam_id = e.id) AS question_count
       FROM exams e
       LEFT JOIN categories c ON c.id = e.category_id
      WHERE e.id = ? AND e.status = "active"
        AND NOW() BETWEEN e.start_at AND e.end_at'
);
$stmt->execute([$examId]);
$exam = $stmt->fetch();

if (!$exam) {
    flash('error', 'Sınav aktif değil veya bulunmuyor.');
    redirect('/user/available_exams.php');
    exit;
}

// Daha önce tamamlamış mı?
$stmt = $pdo->prepare('SELECT id FROM exam_attempts WHERE user_id = ? AND exam_id = ? AND status = "completed" LIMIT 1');
$stmt->execute([$user['id'], $examId]);
if ($stmt->fetchColumn()) {
    flash('info', 'Bu sınavı daha önce tamamladın.');
    redirect('/user/available_exams.php');
    exit;
}

// POST: Sınavı başlat
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify((string)($_POST['csrf'] ?? ''))) {
        flash('error', 'Oturum doğrulanamadı. Sayfayı yenileyip tekrar dene.');
        redirect('/user/exam_start.php?exam_id=' . $examId);
        exit;
    }

    // Idempotent: mevcut in_progress varsa onu kullan
    $stmt = $pdo->prepare('SELECT id FROM exam_attempts WHERE user_id = ? AND exam_id = ? AND status = "in_progress" LIMIT 1');
    $stmt->execute([$user['id'], $examId]);
    $attemptId = (int)$stmt->fetchColumn();

    if ($attemptId === 0) {
        $ins = $pdo->prepare('INSERT INTO exam_attempts (user_id, exam_id, started_at, status) VALUES (?, ?, NOW(), "in_progress")');
        $ins->execute([$user['id'], $examId]);
        $attemptId = (int)$pdo->lastInsertId();
        // Placeholder cevap satırları
        $qStmt = $pdo->prepare('SELECT id FROM questions WHERE exam_id = ?');
        $qStmt->execute([$examId]);
        $insAns = $pdo->prepare('INSERT INTO attempt_answers (attempt_id, question_id, selected_option, is_correct) VALUES (?, ?, NULL, 0)');
        foreach ($qStmt->fetchAll(PDO::FETCH_COLUMN) as $qid) {
            $insAns->execute([$attemptId, $qid]);
        }
    }
    redirect('/user/exam_play.php?attempt_id=' . $attemptId);
    exit;
}
?>

<h1><?= e($exam['title']) ?></h1>
<p class="text-muted"><?= e($exam['category_name'] ?? 'Diğer') ?></p>

<div class="exam-start-rules mb-4">
    <h2 class="h6 mb-3">Sınav Kuralları</h2>
    <dl>
        <dt>Süre:</dt>
        <dd><?= (int)$exam['duration_minutes'] ?> dakika (süre dolunca otomatik biter)</dd>
        <dt>Soru sayısı:</dt>
        <dd><?= (int)$exam['question_count'] ?> soru</dd>
        <dt>Geçer notu:</dt>
        <dd><?= (int)$exam['pass_score'] ?> / 100</dd>
        <dt>Bitiş tarihi:</dt>
        <dd><?= e(date('d.m.Y H:i', strtotime($exam['end_at']))) ?></dd>
        <dt>Bilmen gerekenler:</dt>
        <dd>
            Her cevabın otomatik olarak kaydedilir. Sınavı yarıda bırakırsan girdiğin cevaplar saklanır
            ama süre saatleri durmaz; bitirmek için "Sınavı Bitir" butonuna basmalısın.
        </dd>
    </dl>
</div>

<form method="post" action="<?= e(BASE_URL) ?>/user/exam_start.php">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="exam_id" value="<?= (int)$examId ?>">
    <button type="submit" class="btn btn-primary btn-lg">
        Sınavı Başlat <i class="bi bi-play-circle" aria-hidden="true"></i>
    </button>
    <a class="btn btn-outline-secondary btn-lg ms-2" href="<?= e(BASE_URL) ?>/user/available_exams.php">İptal</a>
</form>

<?php require_once __DIR__ . '/../includes/user_footer.php'; ?>
