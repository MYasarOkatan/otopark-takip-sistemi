<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/mailer.php';

// FR-05: Ücret hesaplama ve çıkış (calculateFeeAndCheckout)
// GET  -> aktif park özeti ve anlık tutar
// POST -> sanal POS ödemesi, slotu tekrar "boş" yapar
$user = require_role('driver');
$pdo  = db();

function fetch_active_session(PDO $pdo, int $userId, bool $lock = false): array|false
{
    $sql = "SELECT ps.id, ps.slot_id, ps.entry_time, s.slot_number, f.floor_name, f.hourly_rate
            FROM park_sessions ps
            JOIN parking_slots s ON s.id = ps.slot_id
            JOIN parking_floors f ON f.id = s.floor_id
            WHERE ps.user_id = ? AND ps.exit_time IS NULL
            ORDER BY ps.entry_time DESC LIMIT 1" . ($lock ? ' FOR UPDATE' : '');
    $st = $pdo->prepare($sql);
    $st->execute([$userId]);
    return $st->fetch();
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
    $s = fetch_active_session($pdo, (int)$user['id']);
    if (!$s) {
        json_out(['session' => null, 'email' => $user['email']]);
    }
    $now = date('Y-m-d H:i:s');
    $fee = calculate_fee($s['entry_time'], $now, (float)$s['hourly_rate']);
    json_out([
        'email' => $user['email'],
        'session' => [
            'floor_name'  => $s['floor_name'],
            'slot_number' => $s['slot_number'],
            'entry_time'  => $s['entry_time'],
            'now'         => $now,
            'hourly_rate' => (float)$s['hourly_rate'],
            'minutes'     => $fee['minutes'],
            'amount'      => $fee['amount'],
        ],
    ]);
}

post_guard();

$in = read_json();

if (($in['action'] ?? '') === 'send_code') {
    // Simülasyon: kart alanlarında yalnızca boş olmama kontrolü yapılır
    $errors = [];
    foreach (['card_name', 'card_number', 'expiry', 'cvv'] as $k) {
        if (trim((string)($in[$k] ?? '')) === '') $errors[$k] = 'Bu alan boş bırakılamaz.';
    }
    $email = $user['email'] ?: trim((string)($in['email'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Geçerli bir e-posta giriniz.';
    if ($errors) json_error('Formu kontrol edin.', 422, $errors);
    if (time() - ($_SESSION['otp_sent'] ?? 0) < 60) json_error('Yeni kod için 1 dakika bekleyin.', 429);

    $s = fetch_active_session($pdo, (int)$user['id']);
    if (!$s) json_error('Aktif park kaydı bulunamadı.', 409);
    $exit = date('Y-m-d H:i:s');
    $fee  = calculate_fee($s['entry_time'], $exit, (float)$s['hourly_rate']);
    $code = (string)random_int(100000, 999999);
    $_SESSION['otp_sent'] = time();
    if (!send_mail($email, 'Ödeme onay kodunuz', "Onay kodunuz: $code\nTutar: {$fee['amount']} TL\nKod 5 dakika geçerlidir.")) {
        unset($_SESSION['otp_sent']);
        json_error('Onay e-postası gönderilemedi. SMTP ayarlarını kontrol edin.', 502);
    }
    $_SESSION['otp'] = ['hash' => password_hash($code, PASSWORD_DEFAULT), 'sid' => (int)$s['id'], 'exit' => $exit,
        'amount' => $fee['amount'], 'minutes' => $fee['minutes'], 'expires' => time() + 300, 'tries' => 0];
    json_out(['ok' => true, 'email' => $email, 'amount' => $fee['amount']]);
}

$otp = $_SESSION['otp'] ?? null;
if (!$otp || $otp['expires'] < time() || $otp['tries'] >= 5) {
    json_error('Kodun süresi doldu veya deneme hakkı bitti. Yeni kod isteyin.', 409);
}
if (!password_verify(trim((string)($in['code'] ?? '')), $otp['hash'])) {
    $_SESSION['otp']['tries']++;
    json_error('Formu kontrol edin.', 422, ['code' => 'Onay kodu hatalı.']);
}

$pdo->beginTransaction();
try {
    $locked = fetch_active_session($pdo, (int)$user['id'], true);
    if (!$locked) {
        $pdo->rollBack();
        json_error('Aktif park kaydı bulunamadı (zaten ödenmiş olabilir).', 409);
    }

    if ((int)$locked['id'] !== $otp['sid']) {
        $pdo->rollBack();
        json_error('Park kaydı değişti, yeni kod isteyin.', 409);
    }
    $exitTime = $otp['exit']; // kod gönderilirken sabitlenen tutar
    $fee = ['amount' => $otp['amount'], 'minutes' => $otp['minutes']];

    $pdo->prepare("UPDATE park_sessions SET exit_time = ?, total_amount = ?, payment_status = 'paid' WHERE id = ?")
        ->execute([$exitTime, $fee['amount'], $locked['id']]);
    $pdo->prepare("UPDATE parking_slots SET status = 'empty' WHERE id = ?")->execute([$locked['slot_id']]);
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($e->getMessage());
    json_error('Ödeme işlemi tamamlanamadı. Lütfen tekrar deneyin.', 500);
}

unset($_SESSION['otp']);
log_action('checkout_paid', 'session_id=' . $locked['id'] . ' tutar=' . $fee['amount']);
json_out(['ok' => true, 'amount' => $fee['amount'], 'minutes' => $fee['minutes']]);
