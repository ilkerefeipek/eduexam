<?php
require_once __DIR__ . '/auth.php';
require_admin();

$user = current_user();
$cur = basename($_SERVER['PHP_SELF'] ?? '');

function admin_nav_active(string $page, string $cur): string {
    return $page === $cur ? ' active' : '';
}

$pageTitle = $pageTitle ?? 'EduExam · Eğitmen';
?><!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/vendor/adminlte-3/css/adminlte.min.css">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/vendor/bootstrap-icons/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/vendor/fontawesome-6/css/all.min.css">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/fonts/fonts.css">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/admin.css">
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

    <!-- Top navbar -->
    <nav class="main-header navbar navbar-expand navbar-white navbar-light" aria-label="Üst menü">
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#" role="button" aria-label="Yan menüyü aç/kapat">
                    <i class="bi bi-list" aria-hidden="true"></i>
                </a>
            </li>
        </ul>
        <ul class="navbar-nav ms-auto">
            <li class="nav-item dropdown">
                <a class="nav-link" data-toggle="dropdown" href="#" role="button" aria-haspopup="true" aria-expanded="false">
                    <i class="bi bi-person-circle" aria-hidden="true"></i>
                    <span><?= e($user['full_name']) ?></span>
                </a>
                <div class="dropdown-menu dropdown-menu-right">
                    <form method="post" action="<?= e(BASE_URL) ?>/auth/logout.php" class="m-0">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <!-- type="button" + onclick: form[type=submit] selector'larina takilmasin diye -->
                        <button type="button" class="dropdown-item" onclick="this.form.submit()">
                            <i class="bi bi-box-arrow-right" aria-hidden="true"></i> Çıkış
                        </button>
                    </form>
                </div>
            </li>
        </ul>
    </nav>

    <!-- Sidebar -->
    <aside class="main-sidebar sidebar-dark-primary elevation-4">
        <a href="<?= e(BASE_URL) ?>/admin/dashboard.php" class="brand-link">
            <span class="brand-text font-weight-bold">EduExam</span>
        </a>
        <div class="sidebar">
            <nav class="mt-2" aria-label="Yan menü">
                <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" data-accordion="false">
                    <li class="nav-item">
                        <a class="nav-link<?= admin_nav_active('dashboard.php', $cur) ?>" href="<?= e(BASE_URL) ?>/admin/dashboard.php">
                            <i class="nav-icon bi bi-speedometer2" aria-hidden="true"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?= admin_nav_active('exams_list.php', $cur) . admin_nav_active('exam_create.php', $cur) . admin_nav_active('exam_edit.php', $cur) . admin_nav_active('question_manager.php', $cur) ?>" href="<?= e(BASE_URL) ?>/admin/exams_list.php">
                            <i class="nav-icon bi bi-file-text" aria-hidden="true"></i>
                            <p>Sınavlar</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?= admin_nav_active('results_overview.php', $cur) ?>" href="<?= e(BASE_URL) ?>/admin/results_overview.php">
                            <i class="nav-icon bi bi-table" aria-hidden="true"></i>
                            <p>Sonuçlar</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?= admin_nav_active('statistics.php', $cur) ?>" href="<?= e(BASE_URL) ?>/admin/statistics.php">
                            <i class="nav-icon bi bi-bar-chart" aria-hidden="true"></i>
                            <p>İstatistikler</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?= admin_nav_active('users_manage.php', $cur) ?>" href="<?= e(BASE_URL) ?>/admin/users_manage.php">
                            <i class="nav-icon bi bi-people" aria-hidden="true"></i>
                            <p>Öğrenciler</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?= admin_nav_active('profile.php', $cur) ?>" href="<?= e(BASE_URL) ?>/admin/profile.php">
                            <i class="nav-icon bi bi-person-gear" aria-hidden="true"></i>
                            <p>Profil</p>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    </aside>

    <div class="content-wrapper">
        <?php
        $flashSuccess = flash_get('success');
        $flashError   = flash_get('error');
        if ($flashSuccess || $flashError):
        ?>
        <section class="content-header pt-3">
            <div class="container-fluid">
                <?php if ($flashSuccess): ?>
                    <div class="alert alert-success" role="status"><?= e($flashSuccess) ?></div>
                <?php endif; ?>
                <?php if ($flashError): ?>
                    <div class="alert alert-error" role="alert"><?= e($flashError) ?></div>
                <?php endif; ?>
            </div>
        </section>
        <?php endif; ?>
        <main class="content">
            <div class="container-fluid">
