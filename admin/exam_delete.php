<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    flash('error', 'Geçersiz istek.');
    redirect('/admin/exams_list.php');
    exit;
}

$user  = current_user();
$token = (string)($_POST['csrf'] ?? '');
$examId = (int)($_POST['exam_id'] ?? 0);

if (!csrf_verify($token)) {
    flash('error', 'Oturum doğrulanamadı.');
    redirect('/admin/exams_list.php');
    exit;
}
if ($examId <= 0) {
    flash('error', 'Geçersiz sınav.');
    redirect('/admin/exams_list.php');
    exit;
}

// IDOR: yalnız kendi sınavını silebilir
$stmt = db()->prepare('DELETE FROM exams WHERE id = ? AND created_by = ?');
$stmt->execute([$examId, $user['id']]);

if ($stmt->rowCount() > 0) {
    flash('success', 'Sınav silindi.');
} else {
    flash('error', 'Silinecek sınav bulunamadı veya yetki yok.');
}
redirect('/admin/exams_list.php');
exit;
