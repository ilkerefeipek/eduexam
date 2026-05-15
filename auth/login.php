<?php
// EduExam — Giriş sayfası.
// gerçek form + password_verify + session_regenerate_id + brute-force lockout.

require_once __DIR__. '/../includes/auth.php';
require_once __DIR__. '/../config/db.php';

// Zaten girişliyse role'üne göre redirect
if (is_logged_in()) {
 $u = current_user();
 redirect($u['role'] === 'admin' ? '/admin/dashboard.php' : '/user/dashboard.php');
 exit;
}

$errors = [];
$old = ['email' => ''];
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
 $old['email'] = trim((string)($_POST['email'] ?? ''));
 $password = (string)($_POST['password'] ?? '');
 $token = (string)($_POST['csrf'] ?? '');

 if (!csrf_verify($token)) {
 $errors[] = 'Oturum doğrulanamadı. Sayfayı yenileyip tekrar deneyin.';
 } elseif ($old['email'] === '' || $password === '') {
 $errors[] = 'E-posta ve şifre zorunlu.';
 } elseif (is_locked_out($old['email'], $ip)) {
 // Lockout aktif: doğru parola olsa bile kabul etme
 $errors[] = 'Çok fazla başarısız deneme. Hesap geçici olarak kilitli. 15 dakika sonra tekrar deneyin.';
 } else {
 $stmt = db()->prepare(
 'SELECT id, full_name, email, password_hash, role
 FROM users
 WHERE email = ? AND status = 1'
 );
 $stmt->execute([$old['email']]);
 $user = $stmt->fetch();

 if ($user && password_verify($password, $user['password_hash'])) {
 // Session fixation koruması
 session_regenerate_id(true);
 $_SESSION['user'] = [
 'id' => (int)$user['id'],
 'full_name' => $user['full_name'],
 'email' => $user['email'],
 'role' => $user['role'],
 ];
 flash('success', 'Hoş geldin, '. $user['full_name']. '!');
 redirect($user['role'] === 'admin' ? '/admin/dashboard.php' : '/user/dashboard.php');
 exit;
 }

 // Başarısız: kayıt at ve generic hata
 record_failed_login($old['email'], $ip);
 $errors[] = 'E-posta veya şifre hatalı.';
 }
}

require_once __DIR__. '/../includes/header.php';
$flashError = flash_get('error');
$flashSuccess = flash_get('success');
?>
<section class="auth-page">
 <h1>Giriş Yap</h1>

 <?php if ($flashSuccess): ?>
 <div class="alert alert-success"><?= e($flashSuccess) ?></div>
 <?php endif; ?>
 <?php if ($flashError): ?>
 <div class="alert alert-error"><?= e($flashError) ?></div>
 <?php endif; ?>
 <?php foreach ($errors as $err): ?>
 <div class="alert alert-error"><?= e($err) ?></div>
 <?php endforeach; ?>

 <form method="post" action="<?= e(BASE_URL) ?>/auth/login.php" novalidate id="login-form">
 <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

 <label for="email">E-posta</label>
 <input type="email" id="email" name="email" required autofocus
 value="<?= e($old['email']) ?>">

 <label for="password">Şifre</label>
 <input type="password" id="password" name="password" required>

 <button type="submit">Giriş Yap</button>
 <p>Hesabın yok mu? <a href="<?= e(BASE_URL) ?>/auth/register.php">Kayıt Ol</a></p>
 </form>
</section>
<script src="<?= e(BASE_URL) ?>/assets/js/auth.js" defer></script>
<?php require_once __DIR__. '/../includes/footer.php'; ?>
