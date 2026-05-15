<?php
require_once __DIR__ . '/../config/db.php';
$pageTitle = 'EduExam · Geçmişim';

require_once __DIR__ . '/../includes/user_header.php';

$user = current_user();
$pdo  = db();

$dateFrom = trim((string)($_GET['from'] ?? ''));
$dateTo   = trim((string)($_GET['to']   ?? ''));
$examId   = (int)($_GET['exam_id'] ?? 0);

$where  = ['a.user_id = ?', 'a.status IN ("completed","timeout")'];
$params = [$user['id']];
if ($dateFrom !== '' && strtotime($dateFrom) !== false) {
    $where[] = 'a.finished_at >= ?';
    $params[] = date('Y-m-d 00:00:00', strtotime($dateFrom));
}
if ($dateTo !== '' && strtotime($dateTo) !== false) {
    $where[] = 'a.finished_at <= ?';
    $params[] = date('Y-m-d 23:59:59', strtotime($dateTo));
}
if ($examId > 0) {
    $where[] = 'a.exam_id = ?';
    $params[] = $examId;
}

$sql = 'SELECT a.id, a.score, a.finished_at, a.status, e.id AS exam_id, e.title, e.pass_score
          FROM exam_attempts a
          JOIN exams e ON e.id = a.exam_id
         WHERE ' . implode(' AND ', $where) . '
         ORDER BY a.finished_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$attempts = $stmt->fetchAll();

$examList = $pdo->prepare(
    'SELECT DISTINCT e.id, e.title FROM exams e
       JOIN exam_attempts a ON a.exam_id = e.id
      WHERE a.user_id = ?
      ORDER BY e.title'
);
$examList->execute([$user['id']]);
$exams = $examList->fetchAll();
?>

<link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/result.css">

<header class="mb-3">
    <h1>Geçmiş Sınavlarım</h1>
    <p class="text-muted">Tamamladığın ve süresi dolan tüm sınavları filtrele ve detay için tıkla.</p>
</header>

<form method="get" action="<?= e(BASE_URL) ?>/user/history.php" class="history-filters" novalidate>
    <div>
        <label class="form-label small mb-1" for="hist-from">Başlangıç</label>
        <input type="date" id="hist-from" name="from" class="form-control form-control-sm"
               value="<?= e($dateFrom) ?>">
    </div>
    <div>
        <label class="form-label small mb-1" for="hist-to">Bitiş</label>
        <input type="date" id="hist-to" name="to" class="form-control form-control-sm"
               value="<?= e($dateTo) ?>">
    </div>
    <div>
        <label class="form-label small mb-1" for="hist-exam">Sınav</label>
        <select id="hist-exam" name="exam_id" class="form-select form-select-sm">
            <option value="">Hepsi</option>
            <?php foreach ($exams as $ex): ?>
                <option value="<?= (int)$ex['id'] ?>" <?= $examId === (int)$ex['id'] ? 'selected' : '' ?>>
                    <?= e($ex['title']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <button type="submit" class="btn btn-primary btn-sm">
            <i class="bi bi-filter" aria-hidden="true"></i> Filtrele
        </button>
        <a href="<?= e(BASE_URL) ?>/user/history.php" class="btn btn-outline-secondary btn-sm">Sıfırla</a>
    </div>
</form>

<?php if (empty($attempts)): ?>
    <div class="alert alert-info" role="status">
        Bu kriterde geçmiş sınav yok.
        <a href="<?= e(BASE_URL) ?>/user/available_exams.php">Yeni bir sınava başla</a>.
    </div>
<?php else: ?>
    <!-- Puan grafigi (doc Bolum 8.4: "puan grafigi line chart") -->
    <section class="history-chart-section mb-4" aria-labelledby="history-chart-heading">
        <h2 id="history-chart-heading" class="h6 text-uppercase text-muted mb-2">Puan Grafiği</h2>
        <div class="chart-card">
            <canvas id="chart-user-history" width="800" height="280"
                    aria-label="Geçmiş sınav puanlarının zaman serisi line grafik"></canvas>
        </div>
    </section>

    <h2 class="visually-hidden">Sınav geçmiş listesi</h2>
    <div class="history-table" role="table" aria-label="Geçmiş sınavlar">
        <div class="history-row history-row--head" role="row">
            <span role="columnheader">Sınav</span>
            <span role="columnheader">Tarih</span>
            <span role="columnheader">Durum</span>
            <span role="columnheader">Puan</span>
            <span role="columnheader">Detay</span>
        </div>
        <?php foreach ($attempts as $a):
            $passed = (int)$a['score'] >= (int)$a['pass_score'];
        ?>
            <div class="history-row" role="row">
                <span role="cell"><strong><?= e($a['title']) ?></strong></span>
                <span role="cell"><?= e(date('d.m.Y H:i', strtotime($a['finished_at']))) ?></span>
                <span role="cell"><?= e($a['status'] === 'timeout' ? 'Süre doldu' : 'Tamamlandı') ?></span>
                <span role="cell" class="history-row__score history-row__score--<?= $passed ? 'pass' : 'fail' ?>">
                    <?= (int)$a['score'] ?>
                </span>
                <span role="cell">
                    <a href="<?= e(BASE_URL) ?>/user/exam_result.php?attempt_id=<?= (int)$a['id'] ?>"
                       aria-label="<?= e($a['title']) ?> sınav sonucunu gör">Gör</a>
                </span>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if (!empty($attempts)): ?>
<script src="<?= e(BASE_URL) ?>/assets/vendor/chart.js-4/chart.umd.min.js"></script>
<script>
(function () {
    if (!window.Chart) return;
    const canvas = document.getElementById('chart-user-history');
    if (!canvas) return;
    const baseUrl = <?= json_encode(BASE_URL) ?>;
    fetch(baseUrl + '/api/chart_data.php?type=user_history', { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (!data || !data.success || !Array.isArray(data.series)) return;
            const labels = data.series.map(function (p) {
                const d = new Date(p.at.replace(' ', 'T'));
                return d.toLocaleDateString('tr-TR', { day: '2-digit', month: '2-digit', year: '2-digit' });
            });
            const scores = data.series.map(function (p) { return p.score; });
            const titles = data.series.map(function (p) { return p.title; });
            const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            new Chart(canvas, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Puan',
                        data: scores,
                        borderColor: '#1F4E79',
                        backgroundColor: 'rgba(46, 117, 182, 0.18)',
                        tension: 0.25,
                        fill: true,
                        pointRadius: 4,
                        pointBackgroundColor: '#2E75B6',
                    }],
                },
                options: {
                    responsive: true,
                    animation: reduceMotion ? false : { duration: 350 },
                    scales: { y: { beginAtZero: true, max: 100, ticks: { stepSize: 20 } } },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                title: function (items) { return titles[items[0].dataIndex] || ''; },
                                label: function (item) { return 'Puan: ' + item.parsed.y; },
                            },
                        },
                    },
                },
            });
        })
        .catch(function (err) { console.error('history chart load failed', err); });
})();
</script>
<style>
.history-chart-section .chart-card {
    background: #fff;
    border: 1px solid rgba(31, 78, 121, 0.12);
    border-radius: 8px;
    padding: 16px;
    box-shadow: 0 1px 4px rgba(0,0,0,0.04);
}
.history-chart-section canvas { max-width: 100%; height: auto !important; }
</style>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/user_footer.php'; ?>
