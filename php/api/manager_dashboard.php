<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

// İşletmeci canlı doluluk paneli
require_method('GET');
$user = require_role('manager');
$pdo  = db();

$st = $pdo->prepare(
    "SELECT f.id, f.floor_name, f.hourly_rate,
            COUNT(s.id) AS total,
            COALESCE(SUM(s.status = 'full'), 0) AS full_count
     FROM parking_floors f
     LEFT JOIN parking_slots s ON s.floor_id = f.id
     WHERE f.manager_id = ?
     GROUP BY f.id, f.floor_name, f.hourly_rate
     ORDER BY f.floor_name"
);
$st->execute([$user['id']]);
$floors = $st->fetchAll();
foreach ($floors as &$f) {
    $f['id']          = (int)$f['id'];
    $f['hourly_rate'] = (float)$f['hourly_rate'];
    $f['total']       = (int)$f['total'];
    $f['full_count']  = (int)$f['full_count'];
}
unset($f);

$totalSlots = array_sum(array_column($floors, 'total'));
$totalFull  = array_sum(array_column($floors, 'full_count'));

$st = $pdo->prepare(
    "SELECT COALESCE(SUM(ps.total_amount), 0)
     FROM park_sessions ps
     JOIN parking_slots s ON s.id = ps.slot_id
     JOIN parking_floors f ON f.id = s.floor_id
     WHERE f.manager_id = ? AND ps.payment_status = 'paid' AND DATE(ps.exit_time) = CURDATE()"
);
$st->execute([$user['id']]);
$todayRevenue = (float)$st->fetchColumn();

$st = $pdo->prepare(
    "SELECT u.plate_number, f.floor_name, s.slot_number, ps.entry_time, f.hourly_rate
     FROM park_sessions ps
     JOIN users u ON u.id = ps.user_id
     JOIN parking_slots s ON s.id = ps.slot_id
     JOIN parking_floors f ON f.id = s.floor_id
     WHERE f.manager_id = ? AND ps.exit_time IS NULL
     ORDER BY ps.entry_time"
);
$st->execute([$user['id']]);
$st2 = $pdo->prepare(
    "SELECT COALESCE(SUM(ps.total_amount), 0) FROM park_sessions ps
     JOIN parking_slots s ON s.id = ps.slot_id JOIN parking_floors f ON f.id = s.floor_id
     WHERE f.manager_id = ? AND ps.payment_status = 'paid'"
);
$st2->execute([$user['id']]);
$allRevenue = (float)$st2->fetchColumn();
$now    = date('Y-m-d H:i:s');
$active = [];
foreach ($st->fetchAll() as $a) {
    $fee = calculate_fee($a['entry_time'], $now, (float)$a['hourly_rate']);
    $active[] = [
        'plate_number' => $a['plate_number'],
        'floor_name'   => $a['floor_name'],
        'slot_number'  => $a['slot_number'],
        'entry_time'   => $a['entry_time'],
        'minutes'      => $fee['minutes'],
        'amount'       => $fee['amount'],
    ];
}

json_out([
    'floors'        => $floors,
    'total_slots'   => (int)$totalSlots,
    'total_full'    => (int)$totalFull,
    'today_revenue' => $todayRevenue,
    'all_revenue'   => $allRevenue,
    'active'        => $active,
]);
