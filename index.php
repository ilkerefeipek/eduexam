<?php
// EduExam — kök yönlendirici
// Girişliyse role'e göre dashboard'a; değilse hoş geldin sayfası.

require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    $u = current_user();
    redirect($u['role'] === 'admin' ? '/admin/dashboard.php' : '/user/dashboard.php');
    exit;
}

require_once __DIR__ . '/includes/header.php';
?>
<section class="welcome">
    <h1>EduExam</h1>
    <p>Online sınav ve değerlendirme platformu.</p>
    <p>Eğitmen veya öğrenci olarak giriş yap; öğrenci hesabın yoksa hızlıca kayıt ol.</p>
    <nav class="welcome-nav">
        <a href="<?= e(BASE_URL) ?>/auth/login.php">Giriş Yap</a>
        <a href="<?= e(BASE_URL) ?>/auth/register.php">Kayıt Ol</a>
    </nav>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
