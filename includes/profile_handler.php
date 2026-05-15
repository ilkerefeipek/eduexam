<?php
// Profil POST handler — admin ve user'da ortak.
// Kullanım: header.php require edildikten sonra include et.

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    if (!csrf_verify((string)($_POST['csrf'] ?? ''))) {
        $errors[] = 'Oturum doğrulanamadı.';
    } else {
        $currentPwd = (string)($_POST['current_password'] ?? '');
        $newPwd     = (string)($_POST['new_password'] ?? '');
        $newConfirm = (string)($_POST['new_password_confirm'] ?? '');

        if ($currentPwd === '') {
            $errors[] = 'Mevcut şifre boş olamaz.';
        }
        if (!password_strength_ok($newPwd)) {
            $errors[] = 'Yeni şifre en az 8 karakter, 1 büyük harf ve 1 rakam içermeli.';
        }
        if ($newPwd !== $newConfirm) {
            $errors[] = 'Yeni şifreler eşleşmiyor.';
        }
        if (empty($errors)) {
            $pdo = db();
            $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
            $stmt->execute([current_user()['id']]);
            $hash = $stmt->fetchColumn();
            if (!$hash || !password_verify($currentPwd, $hash)) {
                $errors[] = 'Mevcut şifre yanlış.';
            } else {
                $newHash = password_hash($newPwd, PASSWORD_BCRYPT);
                $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $upd->execute([$newHash, current_user()['id']]);
                flash('success', 'Şifren güncellendi.');
                $back = $_SERVER['REQUEST_URI'] ?: '/';
                $path = preg_replace('#^' . preg_quote(BASE_URL) . '#', '', $back);
                redirect($path ?: '/');
                exit;
            }
        }
    }
    $GLOBALS['profile_errors'] = $errors;
}
$GLOBALS['profile_errors'] = $GLOBALS['profile_errors'] ?? [];
