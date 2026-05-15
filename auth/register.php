<?php
// EduExam — Kullanıcı kayıt sayfası (öğrenci self-register).
// gerçek form + handler. JS ön + PHP arka iki katmanlı doğrulama.

require_once __DIR__. '/../includes/auth.php';
require_once __DIR__. '/../config/db.php';

if (is_logged_in()) {
 redirect('/user/dashboard.php');
 exit;
}

$errors = [];
$old = ['full_name' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
 $old['full_name'] = trim((string)($_POST['full_name'] ?? ''));
 $old['email'] = trim((string)($_POST['email'] ?? ''));
 $password = (string)($_POST['password'] ?? '');
 $passwordConfirm = (string)($_POST['password_confirm'] ?? '');
 $token = (string)($_POST['csrf'] ?? '');

 if (!csrf_verify($token)) {
 $errors[] = 'Oturum doğrulanamadı. Sayfayı yenileyip tekrar deneyin.';
 } else {
 if ($old['full_name'] === '' || mb_strlen($old['full_name']) < 2) {
 $errors[] = 'Ad Soyad en az 2 karakter olmalı.';
 }
 if (!validate_email($old['email'])) {
 $errors[] = 'Geçerli bir e-posta adresi girin.';
 }
 if (!password_strength_ok($password)) {
 $errors[] = 'Şifre en az 8 karakter, 1 büyük harf ve 1 rakam içermeli.';
 }
 if ($password !== $passwordConfirm) {
 $errors[] = 'Şifreler eşleşmiyor.';
 }
 // E-posta tekrarsızlığı
 if (empty($errors)) {
 $stmt = db()->prepare('SELECT id FROM users WHERE email = ?');
 $stmt->execute([$old['email']]);
 if ($stmt->fetchColumn()) {
 $errors[] = 'Bu e-posta adresi zaten kayıtlı.';
 }
 }
 // Tüm kontroller geçtiyse insert
 if (empty($errors)) {
 $hash = password_hash($password, PASSWORD_BCRYPT);
 $stmt = db()->prepare(
 'INSERT INTO users (full_name, email, password_hash, role, status, created_at)
 VALUES (?, ?, ?, "user", 1, NOW())'
 );
 $stmt->execute([$old['full_name'], $old['email'], $hash]);
 flash('success', 'Kayıt başarılı! Şimdi giriş yapabilirsin.');
 redirect('/auth/login.php');
 exit;
 }
 }
}

require_once __DIR__. '/../includes/header.php';
?>
<section class="auth-page">
 <h1>Kayıt Ol</h1>
 <?php foreach ($errors as $err): ?>
 <div class="alert alert-error"><?= e($err) ?></div>
 <?php endforeach; ?>

 <form method="post" action="<?= e(BASE_URL) ?>/auth/register.php" novalidate id="register-form">
 <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

 <label for="full_name">Ad Soyad</label>
 <input type="text" id="full_name" name="full_name" required minlength="2"
 value="<?= e($old['full_name']) ?>">

 <label for="email">E-posta</label>
 <input type="email" id="email" name="email" required
 value="<?= e($old['email']) ?>">

 <label for="password">Şifre <small>(≥8 karakter, 1 büyük harf, 1 rakam)</small></label>
 <input type="password" id="password" name="password" required minlength="8">

 <label for="password_confirm">Şifre Tekrar</label>
 <input type="password" id="password_confirm" name="password_confirm" required minlength="8">

 <button type="submit">Kayıt Ol</button>
 <p>Zaten hesabın var mı? <a href="<?= e(BASE_URL) ?>/auth/login.php">Giriş Yap</a></p>
 </form>
</section>
<script src="<?= e(BASE_URL) ?>/assets/js/auth.js" defer></script>
<?php require_once __DIR__. '/../includes/footer.php'; ?>
