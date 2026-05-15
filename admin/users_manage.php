<?php
require_once __DIR__ . '/../config/db.php';
$pageTitle = 'EduExam · Öğrenciler';

require_once __DIR__ . '/../includes/admin_header.php';

$user = current_user();
$pdo  = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify((string)($_POST['csrf'] ?? ''))) {
        flash('error', 'Oturum doğrulanamadı.');
        redirect('/admin/users_manage.php');
        exit;
    }
    $targetUserId = (int)($_POST['user_id'] ?? 0);
    if ($targetUserId > 0) {
        $stmt = $pdo->prepare(
            'UPDATE users SET status = 1 - status WHERE id = ? AND role = "user"'
        );
        $stmt->execute([$targetUserId]);
        if ($stmt->rowCount() > 0) {
            flash('success', 'Kullanıcı durumu güncellendi.');
        } else {
            flash('error', 'Kullanıcı bulunamadı.');
        }
    }
    redirect('/admin/users_manage.php');
    exit;
}

$stmt = $pdo->query(
    'SELECT u.id, u.full_name, u.email, u.status, u.created_at,
            (SELECT COUNT(*) FROM exam_attempts a WHERE a.user_id = u.id AND a.status = "completed") AS attempt_count,
            (SELECT AVG(a.score) FROM exam_attempts a WHERE a.user_id = u.id AND a.status = "completed") AS avg_score
       FROM users u
      WHERE u.role = "user"
      ORDER BY u.full_name ASC'
);
$students = $stmt->fetchAll();
?>

<h1>Öğrenciler</h1>
<p class="text-muted">Tüm öğrenci hesaplarını gör ve durumlarını yönet.</p>

<div class="table-responsive mt-3">
    <table class="table table-borderless align-middle users-table" aria-label="Öğrenci listesi">
        <thead>
            <tr>
                <th scope="col">Ad Soyad</th>
                <th scope="col">E-posta</th>
                <th scope="col">Katılım</th>
                <th scope="col">Sınav Sayısı</th>
                <th scope="col">Ortalama</th>
                <th scope="col">Durum</th>
                <th scope="col">İşlem</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($students as $s):
            $isActive = (int)$s['status'] === 1;
            $avg = $s['avg_score'] !== null ? (int)round((float)$s['avg_score']) : '-';
        ?>
            <tr>
                <td><strong><?= e($s['full_name']) ?></strong></td>
                <td><small class="text-muted"><?= e($s['email']) ?></small></td>
                <td><?= e(date('d.m.Y', strtotime($s['created_at']))) ?></td>
                <td><?= (int)$s['attempt_count'] ?></td>
                <td><?= e((string)$avg) ?></td>
                <td>
                    <span class="status-badge status-badge--<?= $isActive ? 'active' : 'closed' ?>">
                        <?= $isActive ? 'Aktif' : 'Pasif' ?>
                    </span>
                </td>
                <td>
                    <form method="post" action="<?= e(BASE_URL) ?>/admin/users_manage.php" class="d-inline">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="user_id" value="<?= (int)$s['id'] ?>">
                        <button type="submit"
                                class="btn btn-sm <?= $isActive ? 'btn-outline-secondary' : 'btn-primary' ?>"
                                aria-label="<?= e($s['full_name']) ?> hesabını <?= $isActive ? 'pasifleştir' : 'aktifleştir' ?>">
                            <?= $isActive ? 'Pasifleştir' : 'Aktifleştir' ?>
                        </button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
