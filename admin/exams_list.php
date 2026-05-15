<?php
require_once __DIR__ . '/../config/db.php';
$pageTitle = 'EduExam · Sınavlar';

require_once __DIR__ . '/../includes/admin_header.php';

$user = current_user();
$pdo  = db();

$stmt = $pdo->prepare(
    'SELECT e.id, e.title, e.duration_minutes, e.pass_score, e.start_at, e.end_at, e.status,
            c.name AS category_name,
            (SELECT COUNT(*) FROM questions q WHERE q.exam_id = e.id) AS question_count
       FROM exams e
       LEFT JOIN categories c ON c.id = e.category_id
      WHERE e.created_by = ?
      ORDER BY e.created_at DESC'
);
$stmt->execute([$user['id']]);
$exams = $stmt->fetchAll();

$statusLabel = [
    'draft'  => 'Taslak',
    'active' => 'Aktif',
    'closed' => 'Kapalı',
];
?>
<header class="d-flex justify-content-between align-items-center mb-3">
    <h1>Sınavlar</h1>
    <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/admin/exam_create.php">
        <i class="bi bi-plus-lg" aria-hidden="true"></i> Yeni Sınav
    </a>
</header>

<?php if (empty($exams)): ?>
    <div class="alert alert-info" role="status">
        Henüz sınavın yok. <a href="<?= e(BASE_URL) ?>/admin/exam_create.php">İlk sınavını oluştur</a>.
    </div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-borderless align-middle" aria-label="Sınavlar listesi">
            <thead>
                <tr>
                    <th scope="col">Sınav Adı</th>
                    <th scope="col">Kategori</th>
                    <th scope="col">Süre</th>
                    <th scope="col">Soru</th>
                    <th scope="col">Geçer Notu</th>
                    <th scope="col">Durum</th>
                    <th scope="col">İşlem</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($exams as $ex): ?>
                <tr>
                    <td><strong><?= e($ex['title']) ?></strong></td>
                    <td><?= e($ex['category_name'] ?? '-') ?></td>
                    <td><?= e((string)$ex['duration_minutes']) ?> dk</td>
                    <td><?= e((string)$ex['question_count']) ?></td>
                    <td><?= e((string)$ex['pass_score']) ?></td>
                    <td>
                        <span class="status-badge status-badge--<?= e($ex['status']) ?>">
                            <?= e($statusLabel[$ex['status']] ?? $ex['status']) ?>
                        </span>
                    </td>
                    <td>
                        <a class="btn btn-sm btn-outline-secondary"
                           href="<?= e(BASE_URL) ?>/admin/exam_edit.php?exam_id=<?= (int)$ex['id'] ?>"
                           aria-label="<?= e($ex['title']) ?> sınavını düzenle">
                            <i class="bi bi-pencil" aria-hidden="true"></i> Düzenle
                        </a>
                        <a class="btn btn-sm btn-outline-secondary"
                           href="<?= e(BASE_URL) ?>/admin/question_manager.php?exam_id=<?= (int)$ex['id'] ?>"
                           aria-label="<?= e($ex['title']) ?> sorularını yönet">
                            <i class="bi bi-question-circle" aria-hidden="true"></i> Sorular
                        </a>
                        <button type="button" class="btn btn-sm btn-danger js-delete-exam"
                                data-exam-id="<?= (int)$ex['id'] ?>"
                                data-exam-title="<?= e($ex['title']) ?>"
                                data-toggle="modal" data-target="#deleteExamModal"
                                aria-label="<?= e($ex['title']) ?> sınavını sil">
                            <i class="bi bi-trash" aria-hidden="true"></i> Sil
                        </button>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Silme onay modalı -->
    <div class="modal fade" id="deleteExamModal" tabindex="-1" aria-labelledby="deleteExamModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="post" action="<?= e(BASE_URL) ?>/admin/exam_delete.php" id="deleteExamForm">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="exam_id" id="deleteExamId" value="">
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="deleteExamModalLabel">Sınavı sil</h2>
                    </div>
                    <div class="modal-body">
                        <p><strong id="deleteExamTitle"></strong> sınavını silmek üzeresin. Bu işlem geri alınamaz; tüm sorular ve öğrenci sonuçları da silinir.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">İptal</button>
                        <button type="submit" class="btn btn-danger">Evet, sil</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.js-delete-exam');
        if (!btn) return;
        document.getElementById('deleteExamId').value = btn.dataset.examId;
        document.getElementById('deleteExamTitle').textContent = btn.dataset.examTitle;
    });
    </script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
