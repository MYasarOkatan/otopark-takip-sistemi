<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

post_guard();
$in    = read_json();
$first = trim((string)($in['first_name'] ?? ''));
$last  = trim((string)($in['last_name'] ?? ''));
$phone = normalize_phone((string)($in['phone'] ?? ''));
$plate = normalize_plate((string)($in['plate'] ?? ''));
$errors = [];
if (mb_strlen($first) < 2 || mb_strlen($first) > 49) $errors['first_name'] = 'Adınızı giriniz.';
if (mb_strlen($last) < 2 || mb_strlen($last) > 49)   $errors['last_name']  = 'Soyadınızı giriniz.';
if ($phone === null)          $errors['phone'] = 'Geçerli bir cep telefonu giriniz.';
if (!validate_plate($plate))  $errors['plate'] = 'Geçersiz plaka. Örnek: 58ABC058';
if ($errors) json_error('Formu kontrol edin.', 422, $errors);

$st = db()->prepare('SELECT id, phone, is_guest FROM users WHERE plate_number = ?');
$st->execute([$plate]);
$u = $st->fetch();
if ($u && (int)$u['is_guest'] !== 1) {
    json_error('Formu kontrol edin.', 422, ['plate' => 'Bu plaka bir üyeye ait, lütfen giriş yapın.']);
}
if ($u && $u['phone'] !== $phone) {
    json_error('Formu kontrol edin.', 422, ['phone' => 'Bu plaka farklı bir telefonla kayıtlı.']);
}
if ($u) {
    $id = (int)$u['id'];
} else {
    db()->prepare("INSERT INTO users (name, plate_number, phone, role, is_guest) VALUES (?,?,?,'driver',1)")
        ->execute(["$first $last", $plate, $phone]);
    $id = (int)db()->lastInsertId();
}
session_regenerate_id(true);
$_SESSION['user_id'] = $id;
$_SESSION['last_activity'] = time();
unset($_SESSION['csrf']);
log_action('guest_login', null, $id);
json_out(['ok' => true]);
