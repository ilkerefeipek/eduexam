<?php
require_once __DIR__ . '/auth.php';
require_user();

$user = current_user();
$cur  = basename($_SERVER['PHP_SELF'] ?? '');

function user_nav_active(string $page, string $cur): string {
    return $page === $cur ? ' active' : '';
}

$pageTitle = $pageTitle ?? 'EduExam · Öğrenci';
?><!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/vendor/bootstrap-5/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/vendor/bootstrap-icons/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/vendor/fontawesome-6/css/all.min.css">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/fonts/fonts.css">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/user.css">
</head>
<body class="user-shell">

<nav class="navbar navbar-expand-lg user-navbar" aria-label="Ana menü">
    <div class="container">
        <a class="navbar-brand" href="<?= e(BASE_URL) ?>/user/dashboard.php">
            <strong>EduExam</strong>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#userNav"
                aria-controls="userNav" aria-expanded="false" aria-label="Menüyü aç/kapat">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="userNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link<?= user_nav_active('dashboard.php', $cur) ?>" href="<?= e(BASE_URL) ?>/user/dashboard.php">
                        <i class="bi bi-house" aria-hidden="true"></i> Anasayfa
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?= user_nav_active('available_exams.php', $cur) . user_nav_active('exam_start.php', $cur) ?>" href="<?= e(BASE_URL) ?>/user/available_exams.php">
                        <i class="bi bi-file-text" aria-hidden="true"></i> Sınavlar
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?= user_nav_active('history.php', $cur) . user_nav_active('exam_result.php', $cur) ?>" href="<?= e(BASE_URL) ?>/user/history.php">
                        <i class="bi bi-clock-history" aria-hidden="true"></i> Geçmişim
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?= user_nav_active('profile.php', $cur) ?>" href="<?= e(BASE_URL) ?>/user/profile.php">
                        <i class="bi bi-person-gear" aria-hidden="true"></i> Profil
                    </a>
                </li>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown" role="button" aria-expanded="false">
                        <i class="bi bi-person-circle" aria-hidden="true"></i> <?= e($user['full_name']) ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <form method="post" action="<?= e(BASE_URL) ?>/auth/logout.php" class="m-0">
                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                <button type="button" class="dropdown-item" onclick="this.form.submit()">
                                    <i class="bi bi-box-arrow-right" aria-hidden="true"></i> Çıkış
                                </button>
                            </form>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<main class="user-main container py-4">
<?php
$flashSuccess = flash_get('success');
$flashError   = flash_get('error');
$flashInfo    = flash_get('info');
if ($flashSuccess): ?><div class="alert alert-success" role="status"><?= e($flashSuccess) ?></div><?php endif;
if ($flashError):   ?><div class="alert alert-danger" role="alert"><?= e($flashError) ?></div><?php endif;
if ($flashInfo):    ?><div class="alert alert-info" role="status"><?= e($flashInfo) ?></div><?php endif;
