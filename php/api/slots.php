<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

// Kat bazlı boş slot listesi (sürücü için)
require_method('GET');
$user = require_role('driver');
$pdo  = db();

$st = $pdo->prepare('SELECT 1 FROM park_sessions WHERE user_id = ? AND exit_time IS NULL');
$st->execute([$user['id']]);
$hasActive = (bool)$st->fetch();

$rows = $pdo->query(
    "SELECT u.id AS pid, COALESCE(u.parking_name, u.name) AS parking, u.city, u.district, u.latitude, u.longitude,
            f.id AS floor_id, f.floor_name, f.hourly_rate, s.id AS slot_id, s.slot_number
     FROM users u
     JOIN parking_floors f ON f.manager_id = u.id
     JOIN parking_slots s ON s.floor_id = f.id AND s.status = 'empty'
     WHERE u.is_approved = 1
     ORDER BY parking, f.floor_name, s.slot_number"
)->fetchAll();

$parks = [];
foreach ($rows as $r) {
    $p = (int)$r['pid']; $f = (int)$r['floor_id'];
    $parks[$p] ??= ['name' => $r['parking'], 'city' => $r['city'], 'district' => $r['district'],
        'lat' => $r['latitude'], 'lng' => $r['longitude'], 'floors' => []];
    $parks[$p]['floors'][$f] ??= ['name' => $r['floor_name'], 'rate' => (float)$r['hourly_rate'], 'slots' => []];
    $parks[$p]['floors'][$f]['slots'][] = ['id' => (int)$r['slot_id'], 'number' => $r['slot_number']];
}
foreach ($parks as &$x) $x['floors'] = array_values($x['floors']);
unset($x);

json_out(['has_active' => $hasActive, 'parkings' => array_values($parks)]);
