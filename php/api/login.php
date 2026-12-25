<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

post_guard();

$in       = read_json();
$email    = strtolower(trim((string)($in['email'] ?? '')));
$password = (string)($in['password'] ?? '');
$errors   = [];

if ($email === '') {
    $errors['email'] = 'E-posta adresi zorunludur.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Geçerli bir e-posta adresi giriniz.';
}
if ($password === '') {
    $errors['password'] = 'Şifre zorunludur.';
}
if ($errors) {
    json_error('Formu kontrol edin.', 422, $errors);
}

$st = db()->prepare('SELECT id, password, role, is_approved FROM users WHERE email = ?');
$st->execute([$email]);
$user = $st->fetch();

if (!$user) {
    // Zamanlama farkını azaltmak için sahte doğrulama
    password_verify($password, '$2y$10$abcdefghijklmnopqrstuuYhGqQ6mO7fVwzq1sYb5Zl2Zl0E5xk0e');
    json_error('Formu kontrol edin.', 422, ['email' => 'Bu e-posta ile kayıtlı bir hesap bulunamadı.']);
}
if (!password_verify($password, (string)$user['password'])) {
    log_action('login_failed', $email, (int)$user['id']);
    json_error('Formu kontrol edin.', 422, ['password' => 'Şifre hatalı.']);
}
if ((int)$user['is_approved'] !== 1) {
    json_error('Formu kontrol edin.', 422, ['email' => 'Hesabınız henüz süper admin tarafından onaylanmadı.']);
}

session_regenerate_id(true);
$_SESSION['user_id']       = (int)$user['id'];
$_SESSION['last_activity'] = time();
unset($_SESSION['csrf']); // yeni oturum için yeni belirteç

if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
    db()->prepare('UPDATE users SET password = ? WHERE id = ?')
        ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
}
log_action('login', null, (int)$user['id']);

json_out([
    'ok'       => true,
    'role'     => $user['role'],
    'redirect' => home_for_role($user['role']),
    'csrf'     => csrf_token(),
]);
