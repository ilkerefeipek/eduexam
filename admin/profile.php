<?php
require_once __DIR__ . '/../config/db.php';
$pageTitle = 'EduExam · Profil';

require_once __DIR__ . '/../includes/admin_header.php';
require_once __DIR__ . '/../includes/profile_handler.php';

$user = current_user();
$errors = $GLOBALS['profile_errors'];
?>

<h1>Profilim</h1>

<div class="row g-4 mt-2">
    <div class="col-lg-6">
        <article class="profile-card">
            <h2 class="h6">Hesap Bilgisi</h2>
            <dl class="row">
                <dt class="col-sm-4">Ad Soyad</dt>
                <dd class="col-sm-8"><?= e($user['full_name']) ?></dd>
                <dt class="col-sm-4">E-posta</dt>
                <dd class="col-sm-8"><?= e($user['email']) ?></dd>
                <dt class="col-sm-4">Rol</dt>
                <dd class="col-sm-8">Eğitmen</dd>
            </dl>
        </article>
    </div>

    <div class="col-lg-6">
        <article class="profile-card">
            <h2 class="h6">Şifre Değiştir</h2>
            <?php foreach ($errors as $err): ?>
                <div class="alert alert-error" role="alert"><?= e($err) ?></div>
            <?php endforeach; ?>
            <form method="post" action="<?= e(BASE_URL) ?>/admin/profile.php" novalidate>
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <div class="mb-3">
                    <label for="current_password" class="form-label">Mevcut Şifre</label>
                    <input type="password" id="current_password" name="current_password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="new_password" class="form-label">Yeni Şifre <small>(≥8 karakter, 1 büyük harf, 1 rakam)</small></label>
                    <input type="password" id="new_password" name="new_password" class="form-control" required minlength="8">
                </div>
                <div class="mb-3">
                    <label for="new_password_confirm" class="form-label">Yeni Şifre Tekrar</label>
                    <input type="password" id="new_password_confirm" name="new_password_confirm" class="form-control" required minlength="8">
                </div>
                <button type="submit" class="btn btn-primary">Şifreyi Güncelle</button>
            </form>
        </article>
    </div>
</div>

<style>
.profile-card {
    background: var(--c-surface);
    border: 1px solid var(--c-border);
    border-radius: 8px;
    padding: var(--space-5);
    box-shadow: var(--shadow-1);
}
.profile-card h2 { color: var(--c-primary); margin-top: 0; }
</style>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
