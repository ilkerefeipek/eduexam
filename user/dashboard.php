<?php
require_once __DIR__ . '/../config/db.php';
$pageTitle = 'EduExam · Anasayfa';

require_once __DIR__ . '/../includes/user_header.php';

$user = current_user();
$pdo  = db();

// Yaklaşan / aktif sınavlar
$stmt = $pdo->prepare(
    'SELECT e.id, e.title, e.duration_minutes, e.pass_score, e.end_at, c.name AS category_name,
            (SELECT id FROM exam_attempts WHERE user_id = ? AND exam_id = e.id AND status = "completed" LIMIT 1) AS completed_attempt_id
       FROM exams e
       LEFT JOIN categories c ON c.id = e.category_id
      WHERE e.status = "active"
        AND NOW() BETWEEN e.start_at AND e.end_at
      ORDER BY e.end_at ASC
      LIMIT 3'
);
$stmt->execute([$user['id']]);
$upcomingExams = $stmt->fetchAll();

// Son 5 sonuç
$stmt = $pdo->prepare(
    'SELECT a.id, a.score, a.finished_at, a.status, e.title, e.pass_score
       FROM exam_attempts a
       JOIN exams e ON e.id = a.exam_id
      WHERE a.user_id = ? AND a.status = "completed"
      ORDER BY a.finished_at DESC
      LIMIT 5'
);
$stmt->execute([$user['id']]);
$recentResults = $stmt->fetchAll();

// Ortalama puan
$stmt = $pdo->prepare(
    'SELECT AVG(score) AS avg, COUNT(*) AS cnt
       FROM exam_attempts WHERE user_id = ? AND status = "completed"'
);
$stmt->execute([$user['id']]);
$avgRow = $stmt->fetch();
$average = $avgRow['avg'] !== null ? (int)round((float)$avgRow['avg']) : 0;
$completedCount = (int)$avgRow['cnt'];
?>

<section class="user-hero">
    <h1>Hoş geldin, <?= e($user['full_name']) ?></h1>
    <p>Aktif sınavlarını gör, sonuçlarını incele, başarımını takip et.</p>
    <a class="btn" href="<?= e(BASE_URL) ?>/user/available_exams.php">
        <i class="bi bi-arrow-right" aria-hidden="true"></i> Sınavlara Git
    </a>
</section>

<div class="row g-4">
    <div class="col-lg-8">
        <h2>Yaklaşan Sınavlar</h2>
        <?php if (empty($upcomingExams)): ?>
            <div class="alert alert-info" role="status">
                Şu an aktif bir sınav yok. <a href="<?= e(BASE_URL) ?>/user/available_exams.php">Tüm sınavlar</a>.
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($upcomingExams as $ex): ?>
                    <div class="col-md-6">
                        <article class="exam-card <?= $ex['completed_attempt_id'] ? 'exam-card--completed' : '' ?>">
                            <span class="exam-card__category"><?= e($ex['category_name'] ?? 'Diğer') ?></span>
                            <h3 class="exam-card__title"><?= e($ex['title']) ?></h3>
                            <div class="exam-card__meta">
                                <span><i class="bi bi-clock" aria-hidden="true"></i> <?= (int)$ex['duration_minutes'] ?> dk</span>
                                <span><i class="bi bi-award" aria-hidden="true"></i> Geçer: <?= (int)$ex['pass_score'] ?></span>
                            </div>
                            <div class="exam-card__actions">
                                <?php if ($ex['completed_attempt_id']): ?>
                                    <span class="text-muted small"><i class="bi bi-check-circle" aria-hidden="true"></i> Tamamlandı</span>
                                <?php else: ?>
                                    <a class="btn btn-primary btn-sm" href="<?= e(BASE_URL) ?>/user/exam_start.php?exam_id=<?= (int)$ex['id'] ?>">
                                        Başla <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <h2>Son Sonuçlar</h2>
        <?php if (empty($recentResults)): ?>
            <p class="text-muted">Henüz tamamlanmış bir sınavın yok.</p>
        <?php else: ?>
            <div class="bg-white border rounded">
                <?php foreach ($recentResults as $r):
                    $passed = (int)$r['score'] >= (int)$r['pass_score'];
                ?>
                <div class="result-row">
                    <div>
                        <div><strong><?= e($r['title']) ?></strong></div>
                        <small class="text-muted"><?= e(date('d.m.Y H:i', strtotime($r['finished_at']))) ?></small>
                    </div>
                    <div class="result-row__score result-row__score--<?= $passed ? 'pass' : 'fail' ?>">
                        <?= (int)$r['score'] ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <aside class="col-lg-4">
        <h2 class="visually-hidden">İstatistikler</h2>
        <div class="d-grid gap-3">
            <div class="stat-tile">
                <div class="stat-tile__value"><?= e((string)$average) ?></div>
                <div class="stat-tile__label">Ortalama Puan</div>
            </div>
            <div class="stat-tile">
                <div class="stat-tile__value"><?= e((string)$completedCount) ?></div>
                <div class="stat-tile__label">Tamamlanan Sınav</div>
            </div>
        </div>
    </aside>
</div>

<?php require_once __DIR__ . '/../includes/user_footer.php'; ?>
