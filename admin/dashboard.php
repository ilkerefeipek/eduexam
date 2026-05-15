<?php
require_once __DIR__ . '/../config/db.php';
$pageTitle = 'EduExam · Dashboard';

require_once __DIR__ . '/../includes/admin_header.php';

$user = current_user();
$pdo  = db();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM exams WHERE created_by = ?');
$stmt->execute([$user['id']]);
$totalExams = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM exams WHERE created_by = ? AND status = "active"');
$stmt->execute([$user['id']]);
$activeExams = (int)$stmt->fetchColumn();

$studentCount = (int)$pdo->query('SELECT COUNT(*) FROM users WHERE role = "user" AND status = 1')->fetchColumn();

$recentAttempts = (int)$pdo->query(
    'SELECT COUNT(*) FROM exam_attempts WHERE started_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)'
)->fetchColumn();
?>

<header class="content-header">
    <h1>Hoş geldin, <?= e($user['full_name']) ?></h1>
    <p class="text-muted">Sınavlarını yönet, sonuçları gözden geçir.</p>
</header>

<section class="summary-grid" aria-label="Özet metrikler">
    <article class="summary-card">
        <div class="summary-card__icon" aria-hidden="true"><i class="bi bi-file-text"></i></div>
        <div>
            <div class="summary-card__value"><?= e((string)$totalExams) ?></div>
            <div class="summary-card__label">Toplam Sınav</div>
        </div>
    </article>

    <article class="summary-card">
        <div class="summary-card__icon" aria-hidden="true"><i class="bi bi-play-circle"></i></div>
        <div>
            <div class="summary-card__value"><?= e((string)$activeExams) ?></div>
            <div class="summary-card__label">Aktif Sınav</div>
        </div>
    </article>

    <article class="summary-card">
        <div class="summary-card__icon" aria-hidden="true"><i class="bi bi-people"></i></div>
        <div>
            <div class="summary-card__value"><?= e((string)$studentCount) ?></div>
            <div class="summary-card__label">Kayıtlı Öğrenci</div>
        </div>
    </article>

    <article class="summary-card">
        <div class="summary-card__icon" aria-hidden="true"><i class="bi bi-graph-up"></i></div>
        <div>
            <div class="summary-card__value"><?= e((string)$recentAttempts) ?></div>
            <div class="summary-card__label">Son 7 Günde Alınan</div>
        </div>
    </article>
</section>

<section>
    <h2>Hızlı Erişim</h2>
    <p>
        <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/admin/exam_create.php">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Yeni Sınav
        </a>
        <a class="btn btn-outline-secondary" href="<?= e(BASE_URL) ?>/admin/exams_list.php">
            <i class="bi bi-list-ul" aria-hidden="true"></i> Tüm Sınavlar
        </a>
    </p>
</section>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
