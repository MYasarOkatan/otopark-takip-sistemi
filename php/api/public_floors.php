<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

// Misafirler için herkese açık otopark / kat listesi
require_method('GET');

$floors = db()->query(
    "SELECT f.id, f.floor_name, f.hourly_rate, u.name AS manager_name,
            COUNT(s.id) AS total,
            COALESCE(SUM(s.status = 'empty'), 0) AS empty_count
     FROM parking_floors f
     JOIN users u ON u.id = f.manager_id
     LEFT JOIN parking_slots s ON s.floor_id = f.id
     GROUP BY f.id, f.floor_name, f.hourly_rate, u.name
     ORDER BY u.name, f.floor_name"
)->fetchAll();

foreach ($floors as &$f) {
    $f['id']          = (int)$f['id'];
    $f['hourly_rate'] = (float)$f['hourly_rate'];
    $f['total']       = (int)$f['total'];
    $f['empty_count'] = (int)$f['empty_count'];
}
unset($f);

json_out(['floors' => $floors]);
