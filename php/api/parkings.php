<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

require_method('GET');
$rows = db()->query(
    "SELECT u.id AS pid, COALESCE(u.parking_name, u.name) AS name, u.latitude, u.longitude,
            f.floor_name, f.hourly_rate, s.slot_number
     FROM users u
     LEFT JOIN parking_floors f ON f.manager_id = u.id
     LEFT JOIN parking_slots s ON s.floor_id = f.id AND s.status = 'empty'
     WHERE u.role = 'manager' AND u.is_approved = 1 AND u.latitude IS NOT NULL
     ORDER BY name, f.floor_name, s.slot_number"
)->fetchAll();
$out = [];
foreach ($rows as $r) {
    $id = (int)$r['pid'];
    $out[$id] ??= ['id' => $id, 'name' => $r['name'], 'lat' => (float)$r['latitude'],
                   'lng' => (float)$r['longitude'], 'empty' => 0, 'floors' => []];
    if ($r['slot_number'] !== null) {
        $out[$id]['empty']++;
        $out[$id]['floors'][$r['floor_name']][] = $r['slot_number'];
    }
}
json_out(['parkings' => array_values($out)]);
