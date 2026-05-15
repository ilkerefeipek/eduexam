<?php
require_once __DIR__ . '/../config/db.php';
$pageTitle = 'EduExam · Tüm Sonuçlar';

require_once __DIR__ . '/../includes/admin_header.php';

$user = current_user();
$pdo  = db();

$examId = (int)($_GET['exam_id'] ?? 0);
$q      = trim((string)($_GET['q'] ?? ''));

$where  = ['e.created_by = ?', 'a.status IN ("completed","timeout")'];
$params = [$user['id']];
if ($examId > 0) {
    $where[] = 'a.exam_id = ?';
    $params[] = $examId;
}
if ($q !== '') {
    $where[] = 'u.full_name LIKE ?';
    $params[] = '%' . $q . '%';
}

$sql = 'SELECT a.id, a.score, a.finished_at, a.status,
               e.title AS exam_title, e.pass_score,
               u.full_name, u.email
          FROM exam_attempts a
          JOIN exams e ON e.id = a.exam_id
          JOIN users u ON u.id = a.user_id
         WHERE ' . implode(' AND ', $where) . '
         ORDER BY a.finished_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$results = $stmt->fetchAll();

$exams = $pdo->prepare('SELECT id, title FROM exams WHERE created_by = ? ORDER BY title');
$exams->execute([$user['id']]);
$examOptions = $exams->fetchAll();
?>

<header class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="mb-0">Tüm Sonuçlar</h1>
</header>

<form method="get" action="<?= e(BASE_URL) ?>/admin/results_overview.php" class="row g-2 mb-4" novalidate>
    <div class="col-md-4">
        <label class="form-label small" for="exam_id">Sınav</label>
        <select id="exam_id" name="exam_id" class="form-control form-control-sm">
            <option value="">Hepsi</option>
            <?php foreach ($examOptions as $ex): ?>
                <option value="<?= (int)$ex['id'] ?>" <?= $examId === (int)$ex['id'] ? 'selected' : '' ?>>
                    <?= e($ex['title']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label small" for="q">Öğrenci adı</label>
        <input type="text" id="q" name="q" class="form-control form-control-sm" placeholder="Ad ara" value="<?= e($q) ?>">
    </div>
    <div class="col-md-4 d-flex align-items-end gap-2">
        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-filter" aria-hidden="true"></i> Filtrele</button>
        <a class="btn btn-outline-secondary btn-sm" href="<?= e(BASE_URL) ?>/admin/results_overview.php">Sıfırla</a>
    </div>
</form>

<?php if (empty($results)): ?>
    <div class="alert alert-info" role="status">Bu kriterde sonuç bulunmuyor.</div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-borderless align-middle results-table" aria-label="Tüm sonuçlar">
            <thead>
                <tr>
                    <th scope="col">Sınav</th>
                    <th scope="col">Öğrenci</th>
                    <th scope="col">E-posta</th>
                    <th scope="col">Tarih</th>
                    <th scope="col">Durum</th>
                    <th scope="col">Puan</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($results as $r):
                $passed = (int)$r['score'] >= (int)$r['pass_score'];
            ?>
                <tr>
                    <td><strong><?= e($r['exam_title']) ?></strong></td>
                    <td><?= e($r['full_name']) ?></td>
                    <td><small class="text-muted"><?= e($r['email']) ?></small></td>
                    <td><?= e(date('d.m.Y H:i', strtotime($r['finished_at']))) ?></td>
                    <td><?= e($r['status'] === 'timeout' ? 'Süre doldu' : 'Tamamlandı') ?></td>
                    <td><strong class="<?= $passed ? 'text-success' : 'text-danger' ?>"><?= (int)$r['score'] ?></strong></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
