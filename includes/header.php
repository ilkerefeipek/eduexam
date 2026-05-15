<?php
require_once __DIR__. '/../config/constants.php';
require_once __DIR__. '/auth.php';
require_once __DIR__. '/helpers.php';

$role = $_SESSION['user']['role'] ?? null; // sonrası anlamlı olur
?><!doctype html>
<html lang="tr">
<head>
 <meta charset="utf-8">
 <meta name="viewport" content="width=device-width, initial-scale=1">
 <title><?= e(APP_NAME) ?></title>
 <!-- Vendor CSS'ler -->
 <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css">
</head>
<body class="<?= $role ? 'role-'. e($role) : 'role-anon' ?>">
<header class="app-header">
 <strong><?= e(APP_NAME) ?></strong>
</header>
<main class="app-main">
