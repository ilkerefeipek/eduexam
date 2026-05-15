<?php
require_once __DIR__ . '/../config/db.php';
$pageTitle = 'EduExam · Soru Yönetimi';

require_once __DIR__ . '/../includes/admin_header.php';

$user = current_user();
$pdo  = db();
$errors = [];
$old = ['question_text' => '', 'option_a' => '', 'option_b' => '', 'option_c' => '', 'option_d' => '', 'correct_option' => 'A'];

$examId = (int)($_GET['exam_id'] ?? $_POST['exam_id'] ?? 0);
if ($examId <= 0) {
    flash('error', 'Sınav seçilmedi.');
    redirect('/admin/exams_list.php');
    exit;
}

// IDOR: sınav bu eğitmenin mi?
$stmt = $pdo->prepare('SELECT id, title FROM exams WHERE id = ? AND created_by = ?');
$stmt->execute([$examId, $user['id']]);
$exam = $stmt->fetch();
if (!$exam) {
    flash('error', 'Bu sınava erişimin yok.');
    redirect('/admin/exams_list.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf'] ?? '');
    if (!csrf_verify($token)) {
        $errors[] = 'Oturum doğrulanamadı.';
    } elseif (isset($_POST['action']) && $_POST['action'] === 'delete') {
        $qid = (int)($_POST['question_id'] ?? 0);
        $delStmt = $pdo->prepare(
            'DELETE q FROM questions q
              JOIN exams e ON e.id = q.exam_id
             WHERE q.id = ? AND e.created_by = ?'
        );
        $delStmt->execute([$qid, $user['id']]);
        flash('success', 'Soru silindi.');
        redirect('/admin/question_manager.php?exam_id=' . $examId);
        exit;
    } else {
        foreach (array_keys($old) as $k) {
            $old[$k] = trim((string)($_POST[$k] ?? ''));
        }
        if (mb_strlen($old['question_text']) < 5) {
            $errors[] = 'Soru metni en az 5 karakter olmalı.';
        }
        foreach (['option_a', 'option_b', 'option_c', 'option_d'] as $opt) {
            if ($old[$opt] === '') {
                $errors[] = 'Tüm şıklar doldurulmalı.';
                break;
            }
        }
        if (!in_array($old['correct_option'], ['A', 'B', 'C', 'D'], true)) {
            $errors[] = 'Doğru şık geçersiz.';
        }
        if (empty($errors)) {
            $insStmt = $pdo->prepare(
                'INSERT INTO questions (exam_id, question_text, option_a, option_b, option_c, option_d, correct_option, source, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, "manual", NOW())'
            );
            $insStmt->execute([
                $examId, $old['question_text'],
                $old['option_a'], $old['option_b'], $old['option_c'], $old['option_d'],
                $old['correct_option'],
            ]);
            flash('success', 'Soru eklendi.');
            redirect('/admin/question_manager.php?exam_id=' . $examId);
            exit;
        }
    }
}

$stmt = $pdo->prepare('SELECT * FROM questions WHERE exam_id = ? ORDER BY id ASC');
$stmt->execute([$examId]);
$questions = $stmt->fetchAll();
?>

<header class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1>Sorular</h1>
        <p class="text-muted mb-0"><strong><?= e($exam['title']) ?></strong> sınavı için soru ekle ve düzenle.</p>
    </div>
    <a class="btn btn-outline-secondary" href="<?= e(BASE_URL) ?>/admin/exams_list.php">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Sınavlara dön
    </a>
</header>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-error" role="alert"><?= e($err) ?></div>
<?php endforeach; ?>

<section class="mb-5">
    <h2>Yeni Soru Ekle</h2>
    <form method="post" action="<?= e(BASE_URL) ?>/admin/question_manager.php?exam_id=<?= (int)$examId ?>" class="row g-3" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

        <div class="col-12">
            <label for="question_text" class="form-label">Soru Metni</label>
            <textarea id="question_text" name="question_text" class="form-control" rows="2" required minlength="5"><?= e($old['question_text']) ?></textarea>
        </div>

        <?php foreach (['a','b','c','d'] as $letter): ?>
        <div class="col-md-6">
            <label for="option_<?= $letter ?>" class="form-label"><?= strtoupper($letter) ?> Şıkkı</label>
            <input type="text" id="option_<?= $letter ?>" name="option_<?= $letter ?>" class="form-control" required value="<?= e($old["option_$letter"]) ?>">
        </div>
        <?php endforeach; ?>

        <fieldset class="col-12">
            <legend class="h6">Doğru Cevap</legend>
            <?php foreach (['A','B','C','D'] as $letter): ?>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="correct_option" id="correct_<?= $letter ?>" value="<?= $letter ?>" <?= $old['correct_option'] === $letter ? 'checked' : '' ?>>
                    <label class="form-check-label" for="correct_<?= $letter ?>"><?= $letter ?></label>
                </div>
            <?php endforeach; ?>
        </fieldset>

        <div class="col-12">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> Soru Ekle
            </button>
        </div>
    </form>
</section>

<section>
    <h2>Mevcut Sorular (<?= count($questions) ?>)</h2>
    <?php if (empty($questions)): ?>
        <div class="alert alert-info" role="status">Henüz soru yok. Yukarıdaki formu kullanarak ilk soruyu ekle.</div>
    <?php else: ?>
        <ol class="list-unstyled">
            <?php foreach ($questions as $i => $q): ?>
                <li class="question-item mb-3">
                    <div class="d-flex justify-content-between">
                        <strong><?= ($i + 1) . '. ' . e($q['question_text']) ?></strong>
                        <form method="post" action="<?= e(BASE_URL) ?>/admin/question_manager.php?exam_id=<?= (int)$examId ?>" class="d-inline">
                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="question_id" value="<?= (int)$q['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Bu soruyu silmek istediğine emin misin?')" aria-label="Soruyu sil">
                                <i class="bi bi-trash" aria-hidden="true"></i>
                            </button>
                        </form>
                    </div>
                    <ul class="list-unstyled mt-2 mb-0">
                        <?php foreach (['A','B','C','D'] as $letter): ?>
                            <?php $key = 'option_' . strtolower($letter); ?>
                            <li class="<?= $q['correct_option'] === $letter ? 'fw-bold text-success' : 'text-muted' ?>">
                                <?= $letter ?>) <?= e($q[$key]) ?>
                                <?php if ($q['correct_option'] === $letter): ?>
                                    <i class="bi bi-check-circle-fill" aria-label="doğru cevap"></i>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if ($q['source'] === 'api'): ?>
                        <small class="text-muted"><i class="bi bi-cloud-download" aria-hidden="true"></i> Trivia DB'den</small>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
