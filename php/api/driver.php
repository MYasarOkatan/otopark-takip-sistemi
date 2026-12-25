<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

// Sürücü paneli verisi: aktif park, geçmiş, toplam boş slot
require_method('GET');
$user = require_role('driver');
$pdo  = db();

$st = $pdo->prepare(
    "SELECT ps.entry_time, s.slot_number, f.floor_name, f.hourly_rate
     FROM park_sessions ps
     LEFT JOIN parking_slots s ON s.id = ps.slot_id
     LEFT JOIN parking_floors f ON f.id = s.floor_id
     WHERE ps.user_id = ? AND ps.exit_time IS NULL
     ORDER BY ps.entry_time DESC LIMIT 1"
);
$st->execute([$user['id']]);
$active = $st->fetch() ?: null;

$st = $pdo->prepare(
    "SELECT ps.entry_time, ps.exit_time, ps.total_amount, s.slot_number, f.floor_name
     FROM park_sessions ps
     LEFT JOIN parking_slots s ON s.id = ps.slot_id
     LEFT JOIN parking_floors f ON f.id = s.floor_id
     WHERE ps.user_id = ? AND ps.payment_status = 'paid'
     ORDER BY ps.exit_time DESC LIMIT 5"
);
$st->execute([$user['id']]);
$history = $st->fetchAll();

$emptyTotal = (int)$pdo->query("SELECT COUNT(*) FROM parking_slots WHERE status = 'empty'")->fetchColumn();

json_out([
    'name'        => $user['name'],
    'plate'       => $user['plate_number'],
    'active'      => $active,
    'history'     => $history,
    'empty_total' => $emptyTotal,
]);
