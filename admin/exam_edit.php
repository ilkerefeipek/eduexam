<?php
require_once __DIR__ . '/../config/db.php';
$pageTitle = 'EduExam · Sınav Düzenle';

require_once __DIR__ . '/../includes/admin_header.php';

$user = current_user();
$pdo  = db();
$errors = [];

$examId = (int)($_GET['exam_id'] ?? $_POST['exam_id'] ?? 0);
if ($examId <= 0) {
    flash('error', 'Sınav bulunamadı.');
    redirect('/admin/exams_list.php');
    exit;
}

// IDOR koruması: yalnız kendi sınavı
$stmt = $pdo->prepare('SELECT * FROM exams WHERE id = ? AND created_by = ?');
$stmt->execute([$examId, $user['id']]);
$exam = $stmt->fetch();

if (!$exam) {
    flash('error', 'Bu sınav sana ait değil veya bulunmuyor.');
    redirect('/admin/exams_list.php');
    exit;
}

$old = [
    'title'            => $exam['title'],
    'category_id'      => (string)$exam['category_id'],
    'duration_minutes' => (string)$exam['duration_minutes'],
    'pass_score'       => (string)$exam['pass_score'],
    'start_at'         => date('Y-m-d\TH:i', strtotime($exam['start_at'])),
    'end_at'           => date('Y-m-d\TH:i', strtotime($exam['end_at'])),
    'status'           => $exam['status'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($old) as $k) {
        $old[$k] = trim((string)($_POST[$k] ?? $old[$k]));
    }
    $token = (string)($_POST['csrf'] ?? '');

    if (!csrf_verify($token)) {
        $errors[] = 'Oturum doğrulanamadı.';
    } else {
        if ($old['title'] === '' || mb_strlen($old['title']) < 3) {
            $errors[] = 'Sınav adı en az 3 karakter olmalı.';
        }
        if ((int)$old['category_id'] <= 0) {
            $errors[] = 'Kategori seçmelisin.';
        }
        $dur = (int)$old['duration_minutes'];
        if ($dur < 1 || $dur > EXAM_MAX_DURATION) {
            $errors[] = 'Süre 1 ile ' . EXAM_MAX_DURATION . ' dakika arasında olmalı.';
        }
        $pass = (int)$old['pass_score'];
        if ($pass < 0 || $pass > 100) {
            $errors[] = 'Geçer notu 0-100 arasında olmalı.';
        }
        if ($old['start_at'] === '' || strtotime($old['start_at']) === false) {
            $errors[] = 'Başlangıç tarihi geçersiz.';
        }
        if ($old['end_at'] === '' || strtotime($old['end_at']) === false) {
            $errors[] = 'Bitiş tarihi geçersiz.';
        }
        if (empty($errors) && strtotime($old['end_at']) <= strtotime($old['start_at'])) {
            $errors[] = 'Bitiş tarihi başlangıçtan sonra olmalı.';
        }
        if (!in_array($old['status'], ['draft','active','closed'], true)) {
            $errors[] = 'Durum geçersiz.';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare(
                'UPDATE exams
                    SET title = ?, category_id = ?, duration_minutes = ?, pass_score = ?,
                        start_at = ?, end_at = ?, status = ?
                  WHERE id = ? AND created_by = ?'
            );
            $stmt->execute([
                $old['title'],
                (int)$old['category_id'],
                $dur,
                $pass,
                date('Y-m-d H:i:s', strtotime($old['start_at'])),
                date('Y-m-d H:i:s', strtotime($old['end_at'])),
                $old['status'],
                $examId,
                $user['id'],
            ]);
            flash('success', 'Sınav güncellendi.');
            redirect('/admin/exams_list.php');
            exit;
        }
    }
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
?>

<h1>Sınavı Düzenle</h1>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-error" role="alert"><?= e($err) ?></div>
<?php endforeach; ?>

<form method="post" action="<?= e(BASE_URL) ?>/admin/exam_edit.php?exam_id=<?= (int)$examId ?>" class="row g-3" novalidate>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="exam_id" value="<?= (int)$examId ?>">

    <div class="col-12">
        <label for="title" class="form-label">Sınav Adı</label>
        <input type="text" id="title" name="title" class="form-control" required minlength="3" value="<?= e($old['title']) ?>">
    </div>

    <div class="col-md-6">
        <label for="category_id" class="form-label">Kategori</label>
        <select id="category_id" name="category_id" class="form-control" required>
            <option value="">— Seç —</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= ((int)$old['category_id'] === (int)$c['id']) ? 'selected' : '' ?>>
                    <?= e($c['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="col-md-3">
        <label for="duration_minutes" class="form-label">Süre (dakika)</label>
        <input type="number" id="duration_minutes" name="duration_minutes" class="form-control" min="1" max="<?= (int)EXAM_MAX_DURATION ?>" required value="<?= e($old['duration_minutes']) ?>">
    </div>

    <div class="col-md-3">
        <label for="pass_score" class="form-label">Geçer Notu</label>
        <input type="number" id="pass_score" name="pass_score" class="form-control" min="0" max="100" required value="<?= e($old['pass_score']) ?>">
    </div>

    <div class="col-md-6">
        <label for="start_at" class="form-label">Başlangıç</label>
        <input type="datetime-local" id="start_at" name="start_at" class="form-control" required value="<?= e($old['start_at']) ?>">
    </div>

    <div class="col-md-6">
        <label for="end_at" class="form-label">Bitiş</label>
        <input type="datetime-local" id="end_at" name="end_at" class="form-control" required value="<?= e($old['end_at']) ?>">
    </div>

    <div class="col-md-4">
        <label for="status" class="form-label">Durum</label>
        <select id="status" name="status" class="form-control" required>
            <?php foreach (['draft' => 'Taslak', 'active' => 'Aktif', 'closed' => 'Kapalı'] as $val => $label): ?>
                <option value="<?= e($val) ?>" <?= $old['status'] === $val ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="col-12">
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-check2" aria-hidden="true"></i> Kaydet
        </button>
        <a class="btn btn-outline-secondary" href="<?= e(BASE_URL) ?>/admin/exams_list.php">İptal</a>
    </div>
</form>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
