<?php
// EduExam — Çıkış işlemi (POST + CSRF).
// GET çıkışı CSRF açığı (kötü siteden img src). Sadece POST + token.

require_once __DIR__. '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
 http_response_code(405);
 header('Allow: POST');
 exit('Method Not Allowed');
}

if (!csrf_verify((string)($_POST['csrf'] ?? ''))) {
 flash('error', 'Oturum doğrulanamadı.');
 redirect('/auth/login.php');
 exit;
}

// Sırası: önce session verisini temizle + storage destroy, sonra yeni session
// ID üret (browser yeni cookie alır), flash yaz.
// Explicit cookie expire çağrısı KULLANILMAZ — session_regenerate_id ile
// gelen yeni Set-Cookie üzerine yazılırdı (browser eski/expired'i tutuyordu).
$_SESSION = [];
session_destroy();
session_start();
session_regenerate_id(true);
flash('success', 'Çıkış yapıldı.');
redirect('/auth/login.php');
exit;
