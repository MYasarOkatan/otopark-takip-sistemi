<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

// FR-03: Slot seçimi (selectParkingSlot)
post_guard();
$user = require_role('driver');
$pdo  = db();

$in     = read_json();
$slotId = filter_var($in['slot_id'] ?? null, FILTER_VALIDATE_INT);
if (!$slotId || $slotId < 1) {
    json_error('Geçersiz slot seçimi.', 422);
}

function selectParkingSlot(PDO $pdo, int $userId, int $slotId): string
{
    $pdo->beginTransaction();
    try {
        // Kullanıcının zaten açık oturumu var mı?
        $st = $pdo->prepare('SELECT id FROM park_sessions WHERE user_id = ? AND exit_time IS NULL FOR UPDATE');
        $st->execute([$userId]);
        if ($st->fetch()) {
            $pdo->rollBack();
            return 'Zaten aktif bir parkınız var. Önce çıkış yapıp ödeme yapmalısınız.';
        }

        // Slotu kilitle ve hâlâ boş mu kontrol et (aynı anda iki kişi seçmesin)
        $st = $pdo->prepare("SELECT id FROM parking_slots WHERE id = ? AND status = 'empty' FOR UPDATE");
        $st->execute([$slotId]);
        if (!$st->fetch()) {
            $pdo->rollBack();
            return 'Seçtiğiniz slot az önce doldu veya mevcut değil. Lütfen başka bir yer seçin.';
        }

        $pdo->prepare("UPDATE parking_slots SET status = 'full' WHERE id = ?")->execute([$slotId]);
        $pdo->prepare('INSERT INTO park_sessions (user_id, slot_id, entry_time, payment_status) VALUES (?,?,?,?)')
            ->execute([$userId, $slotId, date('Y-m-d H:i:s'), 'pending']);
        $pdo->commit();
        log_action('slot_selected', 'slot_id=' . $slotId, $userId);
        return '';
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log($e->getMessage());
        return 'Slot seçilirken bir hata oluştu.';
    }
}

$err = selectParkingSlot($pdo, (int)$user['id'], (int)$slotId);
if ($err !== '') {
    json_error($err, 409);
}
json_out(['ok' => true, 'message' => 'Park yeriniz ayrıldı. Giriş saatiniz kaydedildi.']);
