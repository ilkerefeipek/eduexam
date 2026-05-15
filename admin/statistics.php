<?php
require_once __DIR__ . '/../config/db.php';
$pageTitle = 'EduExam · İstatistikler';

require_once __DIR__ . '/../includes/admin_header.php';

$user = current_user();
$pdo  = db();

$exams = $pdo->prepare('SELECT id, title FROM exams WHERE created_by = ? ORDER BY title');
$exams->execute([$user['id']]);
$examOptions = $exams->fetchAll();

$examId = (int)($_GET['exam_id'] ?? 0);
$validExam = false;
if ($examId > 0) {
    foreach ($examOptions as $ex) {
        if ((int)$ex['id'] === $examId) { $validExam = true; break; }
    }
}
if (!$validExam && !empty($examOptions)) {
    $examId = (int)$examOptions[0]['id'];
    $validExam = true;
}
?>

<header class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="mb-0">İstatistikler</h1>
    <?php if (!empty($examOptions)): ?>
    <form method="get" action="<?= e(BASE_URL) ?>/admin/statistics.php">
        <label for="exam-select" class="visually-hidden">Sınav seç</label>
        <select id="exam-select" name="exam_id" class="form-control form-control-sm" onchange="this.form.submit()" aria-label="Sınav seç">
            <?php foreach ($examOptions as $ex): ?>
                <option value="<?= (int)$ex['id'] ?>" <?= (int)$ex['id'] === $examId ? 'selected' : '' ?>>
                    <?= e($ex['title']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
    <?php endif; ?>
</header>

<?php if (empty($examOptions)): ?>
    <div class="alert alert-info" role="status">
        Henüz sınav oluşturmadın. <a href="<?= e(BASE_URL) ?>/admin/exam_create.php">İlk sınavı oluştur</a>.
    </div>
<?php elseif (!$validExam): ?>
    <div class="alert alert-error" role="alert">Geçersiz sınav.</div>
<?php else: ?>
    <!-- Sinav bazinda 3 KPI kart (doc Bolum 8.4: "ortalama, en yuksek, en dusuk puan kartlari") -->
    <section class="kpi-row row g-3 mb-3" aria-label="Sınav bazında özet metrikler">
        <div class="col-md-4">
            <article class="kpi-card kpi-card--avg" aria-labelledby="kpi-avg-label">
                <p class="kpi-card__label" id="kpi-avg-label">Ortalama Puan</p>
                <p class="kpi-card__value" data-kpi="average">—</p>
                <p class="kpi-card__hint"><span data-kpi="attempt-count">0</span> tamamlanan deneme</p>
            </article>
        </div>
        <div class="col-md-4">
            <article class="kpi-card kpi-card--max" aria-labelledby="kpi-max-label">
                <p class="kpi-card__label" id="kpi-max-label">En Yüksek Puan</p>
                <p class="kpi-card__value" data-kpi="max">—</p>
                <p class="kpi-card__hint">Sınıfın en iyi sonucu</p>
            </article>
        </div>
        <div class="col-md-4">
            <article class="kpi-card kpi-card--min" aria-labelledby="kpi-min-label">
                <p class="kpi-card__label" id="kpi-min-label">En Düşük Puan</p>
                <p class="kpi-card__value" data-kpi="min">—</p>
                <p class="kpi-card__hint">Sınıfın en düşük sonucu</p>
            </article>
        </div>
    </section>

    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <article class="chart-card">
                <h2 class="h6">Sınıf Başarı Dağılımı</h2>
                <p class="text-muted small">Puan aralığına göre öğrenci sayısı</p>
                <canvas id="chart-distribution" width="600" height="300" aria-label="Sınıf başarı dağılımı bar grafik"></canvas>
            </article>
        </div>
        <div class="col-lg-6">
            <article class="chart-card">
                <h2 class="h6">Zamanla Başarı Trendi</h2>
                <p class="text-muted small">Her denemenin tarihi ve puanı</p>
                <canvas id="chart-time-series" width="600" height="300" aria-label="Zaman trendi line grafik"></canvas>
            </article>
        </div>
        <div class="col-lg-6">
            <article class="chart-card">
                <h2 class="h6">Geçen / Kalan Oranı</h2>
                <p class="text-muted small">Geçer notunu aşan / aşamayan</p>
                <canvas id="chart-pass-fail" width="400" height="300" aria-label="Geçen/kalan doughnut grafik"></canvas>
            </article>
        </div>
        <div class="col-lg-6">
            <article class="chart-card">
                <h2 class="h6">En Çok Yanlış Cevaplanan Sorular</h2>
                <p class="text-muted small">İlk 5 zor soru</p>
                <canvas id="chart-hardest" width="600" height="300" aria-label="En yanlış sorular horizontal bar grafik"></canvas>
            </article>
        </div>
    </div>

    <script src="<?= e(BASE_URL) ?>/assets/vendor/chart.js-4/chart.umd.min.js"></script>
    <script>
    window.EDUEXAM_STATS = {
        exam_id: <?= (int)$examId ?>,
        base_url: <?= json_encode(BASE_URL) ?>,
    };
    </script>
    <script src="<?= e(BASE_URL) ?>/assets/js/charts.js" defer></script>
<?php endif; ?>

<style>
.chart-card {
    background: var(--c-surface);
    border: 1px solid var(--c-border);
    border-radius: 8px;
    padding: var(--space-4) var(--space-5);
    box-shadow: var(--shadow-1);
}
.chart-card h2 { margin-top: 0; color: var(--c-primary); }
.chart-card canvas { max-width: 100%; height: auto !important; }
.kpi-card {
    background: #fff;
    border: 1px solid rgba(31, 78, 121, 0.14);
    border-radius: 10px;
    padding: 16px 20px;
    box-shadow: 0 1px 4px rgba(15, 23, 42, 0.05);
    height: 100%;
}
.kpi-card__label {
    margin: 0;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: #475569;
}
.kpi-card__value {
    margin: 8px 0 4px 0;
    font-size: 36px;
    font-weight: 700;
    line-height: 1.1;
    color: #1F4E79;
    font-variant-numeric: tabular-nums;
}
.kpi-card__hint { margin: 0; font-size: 13px; color: #64748b; }
.kpi-card--max .kpi-card__value { color: #047857; }
.kpi-card--min .kpi-card__value { color: #B91C1C; }
</style>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
