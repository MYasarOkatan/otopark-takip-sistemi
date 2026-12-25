<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

// FR-04: Kat ve slot yönetimi (addFloorAndSlot). Sunucu tarafı RBAC: yalnızca işletmeci.
// GET  -> katlar ve slotlar
// POST -> action: add_floor | add_slot | delete_slot | delete_floor
$user = require_role('manager');
$pdo  = db();

function owns_floor(PDO $pdo, int $floorId, int $managerId): bool
{
    $st = $pdo->prepare('SELECT 1 FROM parking_floors WHERE id = ? AND manager_id = ?');
    $st->execute([$floorId, $managerId]);
    return (bool)$st->fetch();
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
    $st = $pdo->prepare('SELECT id, floor_name, hourly_rate FROM parking_floors WHERE manager_id = ? ORDER BY floor_name');
    $st->execute([$user['id']]);
    $floors = $st->fetchAll();

    $byFloor = [];
    if ($floors) {
        $ids = array_column($floors, 'id');
        $in  = implode(',', array_fill(0, count($ids), '?'));
        $st  = $pdo->prepare("SELECT id, floor_id, slot_number, status FROM parking_slots WHERE floor_id IN ($in) ORDER BY slot_number");
        $st->execute($ids);
        foreach ($st->fetchAll() as $s) {
            $byFloor[$s['floor_id']][] = ['id' => (int)$s['id'], 'slot_number' => $s['slot_number'], 'status' => $s['status']];
        }
    }
    foreach ($floors as &$f) {
        $f['id']          = (int)$f['id'];
        $f['hourly_rate'] = (float)$f['hourly_rate'];
        $f['slots']       = $byFloor[$f['id']] ?? [];
    }
    unset($f);
    $st = $pdo->prepare('SELECT parking_name, city, district, latitude, longitude FROM users WHERE id = ?');
    $st->execute([$user['id']]);
    json_out(['floors' => $floors, 'location' => $st->fetch()]);
}

post_guard();
$in     = read_json();
$action = (string)($in['action'] ?? '');

if ($action === 'set_location') {
    $name = trim((string)($in['parking_name'] ?? ''));
    $city = mb_substr(trim((string)($in['city'] ?? '')), 0, 40);
    $district = mb_substr(trim((string)($in['district'] ?? '')), 0, 60);
    $lat  = $in['latitude'] ?? '';
    $lng  = $in['longitude'] ?? '';
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100 || $city === '' || $district === '' || !valid_location($lat, $lng)) {
        json_error('Otopark adı, şehir, ilçe ve konum zorunludur.', 422);
    }
    $pdo->prepare('UPDATE users SET parking_name = ?, latitude = ?, longitude = ?, city = ?, district = ? WHERE id = ?')
        ->execute([$name, $lat, $lng, $city, $district, $user['id']]);
    json_out(['ok' => true, 'message' => 'Konum kaydedildi.']);
}

// ---- Kat ekle ----
if ($action === 'add_floor') {
    $name = trim((string)($in['floor_name'] ?? ''));
    $rate = filter_var(str_replace(',', '.', (string)($in['hourly_rate'] ?? '')), FILTER_VALIDATE_FLOAT);
    $errors = [];

    if ($name === '') {
        $errors['floor_name'] = 'Kat adı boş bırakılamaz.';
    } elseif (mb_strlen($name) > 60) {
        $errors['floor_name'] = 'Kat adı en fazla 60 karakter olabilir.';
    }
    if ($rate === false || $rate <= 0 || $rate > 10000) {
        $errors['hourly_rate'] = 'Geçerli bir saatlik ücret giriniz.';
    }
    if (!isset($errors['floor_name'])) {
        $st = $pdo->prepare('SELECT 1 FROM parking_floors WHERE manager_id = ? AND LOWER(floor_name) = LOWER(?)');
        $st->execute([$user['id'], $name]);
        if ($st->fetch()) {
            $errors['floor_name'] = 'Bu isimde bir kat zaten mevcut.';
        }
    }
    if ($errors) {
        json_error('Formu kontrol edin.', 422, $errors);
    }
    try {
        $pdo->prepare('INSERT INTO parking_floors (manager_id, floor_name, hourly_rate) VALUES (?,?,?)')
            ->execute([$user['id'], $name, round((float)$rate, 2)]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            json_error('Formu kontrol edin.', 422, ['floor_name' => 'Bu isimde bir kat zaten mevcut.']);
        }
        throw $e;
    }
    log_action('floor_added', $name);
    json_out(['ok' => true, 'message' => 'Kat eklendi.'], 201);
}

// ---- Slot ekle ----
if ($action === 'add_slot') {
    $floorId = filter_var($in['floor_id'] ?? null, FILTER_VALIDATE_INT);
    $slot    = trim((string)($in['slot_number'] ?? ''));
    $errors  = [];

    if (!$floorId || !owns_floor($pdo, (int)$floorId, (int)$user['id'])) {
        $errors['floor_id'] = 'Lütfen kendi katlarınızdan birini seçin.';
    }
    if ($slot === '') {
        $errors['slot_number'] = 'Slot adı boş bırakılamaz.';
    } elseif (mb_strlen($slot) > 20) {
        $errors['slot_number'] = 'Slot adı en fazla 20 karakter olabilir.';
    }
    if (!$errors) {
        $st = $pdo->prepare('SELECT 1 FROM parking_slots WHERE floor_id = ? AND LOWER(slot_number) = LOWER(?)');
        $st->execute([$floorId, $slot]);
        if ($st->fetch()) {
            $errors['slot_number'] = 'Bu katta aynı isimde bir slot zaten var.';
        }
    }
    if ($errors) {
        json_error('Formu kontrol edin.', 422, $errors);
    }
    try {
        $pdo->prepare("INSERT INTO parking_slots (floor_id, slot_number, status) VALUES (?,?, 'empty')")
            ->execute([$floorId, $slot]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            json_error('Formu kontrol edin.', 422, ['slot_number' => 'Bu katta aynı isimde bir slot zaten var.']);
        }
        throw $e;
    }
    log_action('slot_added', "floor_id=$floorId slot=$slot");
    json_out(['ok' => true, 'message' => 'Slot eklendi.'], 201);
}

// ---- Slot sil (sadece boşsa) ----
if ($action === 'delete_slot') {
    $slotId = filter_var($in['slot_id'] ?? null, FILTER_VALIDATE_INT);
    $st = $pdo->prepare(
        "DELETE s FROM parking_slots s JOIN parking_floors f ON f.id = s.floor_id
         WHERE s.id = ? AND f.manager_id = ? AND s.status = 'empty'"
    );
    $st->execute([$slotId, $user['id']]);
    if (!$st->rowCount()) {
        json_error('Slot silinemedi (dolu olabilir).', 409);
    }
    json_out(['ok' => true, 'message' => 'Slot silindi.']);
}

// ---- Kat sil (içinde dolu slot yoksa) ----
if ($action === 'delete_floor') {
    $floorId = filter_var($in['floor_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$floorId || !owns_floor($pdo, (int)$floorId, (int)$user['id'])) {
        json_error('Kat bulunamadı.', 404);
    }
    $st = $pdo->prepare("SELECT COUNT(*) FROM parking_slots WHERE floor_id = ? AND status = 'full'");
    $st->execute([$floorId]);
    if ((int)$st->fetchColumn() > 0) {
        json_error('Bu katta dolu slot var, silinemez.', 409);
    }
    $pdo->prepare('DELETE FROM parking_floors WHERE id = ? AND manager_id = ?')->execute([$floorId, $user['id']]);
    log_action('floor_deleted', "floor_id=$floorId");
    json_out(['ok' => true, 'message' => 'Kat silindi.']);
}

json_error('Geçersiz işlem.', 400);
