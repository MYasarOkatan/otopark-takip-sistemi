<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

// Kat bazlı saatlik tarife güncelleme
post_guard();
$user = require_role('manager');

$in      = read_json();
$floorId = filter_var($in['floor_id'] ?? null, FILTER_VALIDATE_INT);
$rate    = filter_var(str_replace(',', '.', (string)($in['hourly_rate'] ?? '')), FILTER_VALIDATE_FLOAT);

if (!$floorId || $rate === false || $rate <= 0 || $rate > 10000) {
    json_error('Geçerli bir saatlik ücret giriniz (0 - 10.000 ₺ arası).', 422);
}

// Yalnızca kendi katının tarifesini değiştirebilir
$st = db()->prepare('UPDATE parking_floors SET hourly_rate = ? WHERE id = ? AND manager_id = ?');
$st->execute([round($rate, 2), $floorId, $user['id']]);

$own = db()->prepare('SELECT 1 FROM parking_floors WHERE id = ? AND manager_id = ?');
$own->execute([$floorId, $user['id']]);
if (!$own->fetch()) {
    json_error('Kat bulunamadı.', 404);
}

log_action('rate_updated', "floor_id=$floorId rate=$rate");
json_out(['ok' => true, 'message' => 'Tarife güncellendi.']);
