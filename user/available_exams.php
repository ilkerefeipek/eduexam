<?php
require_once __DIR__ . '/../config/db.php';
$pageTitle = 'EduExam · Aktif Sınavlar';

require_once __DIR__ . '/../includes/user_header.php';

$user = current_user();
$pdo  = db();

$selectedCategory = (int)($_GET['category'] ?? 0);

$where = ['e.status = "active"', 'NOW() BETWEEN e.start_at AND e.end_at'];
$params = [];
if ($selectedCategory > 0) {
    $where[] = 'e.category_id = ?';
    $params[] = $selectedCategory;
}

$sql = 'SELECT e.id, e.title, e.duration_minutes, e.pass_score, e.end_at, c.name AS category_name,
               (SELECT COUNT(*) FROM questions q WHERE q.exam_id = e.id) AS question_count,
               (SELECT id FROM exam_attempts WHERE user_id = ? AND exam_id = e.id AND status = "completed" LIMIT 1) AS completed_attempt_id
          FROM exams e
          LEFT JOIN categories c ON c.id = e.category_id
         WHERE ' . implode(' AND ', $where) . '
         ORDER BY e.end_at ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute(array_merge([$user['id']], $params));
$exams = $stmt->fetchAll();

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
?>

<header class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="mb-0">Aktif Sınavlar</h1>
    <form method="get" class="d-flex gap-2 align-items-center" action="<?= e(BASE_URL) ?>/user/available_exams.php">
        <label for="category" class="form-label mb-0">Kategori:</label>
        <select id="category" name="category" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Hepsi</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= $selectedCategory === (int)$c['id'] ? 'selected' : '' ?>>
                    <?= e($c['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
</header>

<?php if (empty($exams)): ?>
    <div class="alert alert-info" role="status">
        Bu kriterde aktif sınav bulunmuyor.
    </div>
<?php else: ?>
    <h2 class="visually-hidden">Sınav listesi</h2>
    <div class="row g-3">
        <?php foreach ($exams as $ex): ?>
            <div class="col-md-6 col-lg-4">
                <article class="exam-card <?= $ex['completed_attempt_id'] ? 'exam-card--completed' : '' ?>">
                    <span class="exam-card__category"><?= e($ex['category_name'] ?? 'Diğer') ?></span>
                    <h3 class="exam-card__title"><?= e($ex['title']) ?></h3>
                    <div class="exam-card__meta">
                        <span><i class="bi bi-clock" aria-hidden="true"></i> <?= (int)$ex['duration_minutes'] ?> dk</span>
                        <span><i class="bi bi-question-circle" aria-hidden="true"></i> <?= (int)$ex['question_count'] ?> soru</span>
                        <span><i class="bi bi-award" aria-hidden="true"></i> Geçer: <?= (int)$ex['pass_score'] ?></span>
                    </div>
                    <p class="text-muted small mb-2">
                        <i class="bi bi-calendar-event" aria-hidden="true"></i> Bitiş: <?= e(date('d.m.Y H:i', strtotime($ex['end_at']))) ?>
                    </p>
                    <div class="exam-card__actions">
                        <?php if ($ex['completed_attempt_id']): ?>
                            <span class="text-muted small"><i class="bi bi-check-circle" aria-hidden="true"></i> Tamamlandı</span>
                        <?php else: ?>
                            <a class="btn btn-primary btn-sm w-100" href="<?= e(BASE_URL) ?>/user/exam_start.php?exam_id=<?= (int)$ex['id'] ?>">
                                Başla <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/user_footer.php'; ?>
