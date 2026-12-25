<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

// Süper admin: işletmeci onayı, kullanıcı güncelleme/silme, sistem logları
// GET  -> bekleyen başvurular, kullanıcılar, loglar
// POST -> action: approve | update | delete
$admin = require_role('admin');
$pdo   = db();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
    $pending = $pdo->query(
        "SELECT id, name, email, created_at, document_path IS NOT NULL AS has_document, document_name
         FROM users WHERE role = 'manager' AND is_approved = 0 ORDER BY created_at"
    )->fetchAll();
    $users = $pdo->query(
        "SELECT id, name, email, plate_number, role, is_approved, created_at, document_path IS NOT NULL AS has_document
         FROM users WHERE role <> 'admin' ORDER BY created_at DESC LIMIT 100"
    )->fetchAll();
    $logs = $pdo->query(
        "SELECT l.action, l.details, l.ip_address, l.created_at, u.email
         FROM system_logs l LEFT JOIN users u ON u.id = l.user_id
         ORDER BY l.id DESC LIMIT 50"
    )->fetchAll();

    foreach ($pending as &$p) { $p['has_document'] = (bool)$p['has_document']; }
    foreach ($users as &$u)   { $u['has_document'] = (bool)$u['has_document']; $u['is_approved'] = (int)$u['is_approved']; }
    unset($p, $u);

    json_out(['pending' => $pending, 'users' => $users, 'logs' => $logs]);
}

post_guard();
$in     = read_json();
$action = (string)($in['action'] ?? '');
$uid    = filter_var($in['user_id'] ?? null, FILTER_VALIDATE_INT);

// Süper admin hesapları bu uçtan değiştirilemez/silinemez
$target = null;
if ($uid) {
    $st = $pdo->prepare('SELECT id, name, email, role, document_path FROM users WHERE id = ?');
    $st->execute([$uid]);
    $target = $st->fetch();
}
if (!$target || $target['role'] === 'admin') {
    json_error('Kullanıcı bulunamadı veya bu hesap üzerinde işlem yapılamaz.', 404);
}

if ($action === 'approve') {
    $pdo->prepare('UPDATE users SET is_approved = 1 WHERE id = ? AND role = ?')->execute([$uid, 'manager']);
    log_action('manager_approved', 'user_id=' . $uid);
    json_out(['ok' => true, 'message' => $target['name'] . ' onaylandı.']);
}

if ($action === 'update') {
    $name  = trim((string)($in['name'] ?? ''));
    $email = strtolower(trim((string)($in['email'] ?? '')));
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_error('Geçerli bir ad ve e-posta giriniz.', 422);
    }
    $st = $pdo->prepare('SELECT 1 FROM users WHERE email = ? AND id <> ?');
    $st->execute([$email, $uid]);
    if ($st->fetch()) {
        json_error('Bu e-posta başka bir hesapta kullanılıyor.', 409);
    }
    $pdo->prepare('UPDATE users SET name = ?, email = ? WHERE id = ?')->execute([$name, $email, $uid]);
    log_action('user_updated', 'user_id=' . $uid);
    json_out(['ok' => true, 'message' => 'Kullanıcı güncellendi.']);
}

if ($action === 'delete') {
    $pdo->beginTransaction();
    try {
        // Silinen sürücünün açık oturumundaki slot serbest kalsın
        $pdo->prepare("UPDATE parking_slots s JOIN park_sessions ps ON ps.slot_id = s.id
                       SET s.status = 'empty' WHERE ps.user_id = ? AND ps.exit_time IS NULL")->execute([$uid]);
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$uid]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        error_log($e->getMessage());
        json_error('Hesap silinemedi.', 500);
    }
    if (!empty($target['document_path']) && preg_match('/^[a-f0-9]{32}\.(pdf|jpg|png)$/', $target['document_path'])) {
        @unlink(DOCUMENT_DIR . '/' . $target['document_path']);
    }
    log_action('user_deleted', 'user_id=' . $uid . ' email=' . $target['email']);
    json_out(['ok' => true, 'message' => 'Hesap silindi.']);
}

json_error('Geçersiz işlem.', 400);
