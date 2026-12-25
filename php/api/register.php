<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

post_guard();

// post_max_size aşılırsa PHP $_POST'u boş bırakır
if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    json_error('Formu kontrol edin.', 422, ['document' => 'Dosya çok büyük (en fazla 5 MB).']);
}

$name     = trim((string)($_POST['name'] ?? ''));
$email    = strtolower(trim((string)($_POST['email'] ?? '')));
$plate    = normalize_plate((string)($_POST['plate'] ?? ''));
$role     = (string)($_POST['role'] ?? 'driver');
$password = (string)($_POST['password'] ?? '');
$confirm  = (string)($_POST['password_confirm'] ?? '');
$errors   = [];
$phone    = normalize_phone((string)($_POST['phone'] ?? ''));
$pName    = trim((string)($_POST['parking_name'] ?? ''));
$city     = mb_substr(trim((string)($_POST['city'] ?? '')), 0, 40);
$district = mb_substr(trim((string)($_POST['district'] ?? '')), 0, 60);
$lat      = $_POST['latitude'] ?? '';
$lng      = $_POST['longitude'] ?? '';

if (!in_array($role, ['driver', 'manager'], true)) {
    $role = 'driver'; // süper admin kayıt formundan oluşturulamaz
}
if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
    $errors['name'] = 'Ad soyad 2-100 karakter arasında olmalıdır.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
    $errors['email'] = 'Geçerli bir e-posta adresi giriniz.';
}
if ($role === 'driver' && !validate_plate($plate)) {
    $errors['plate'] = 'Geçersiz plaka formatı. Örnek: 58ABC058';
}

if ($phone === null) {
    $errors['phone'] = 'Geçerli bir cep telefonu giriniz (05XX XXX XX XX).';
}
if ($role === 'manager') {
    if (mb_strlen($pName) < 2 || mb_strlen($pName) > 100) {
        $errors['parking_name'] = 'Otopark adını giriniz.';
    }
    if ($city === '') $errors['city'] = 'Şehir seçin.';
    if ($district === '') $errors['district'] = 'İlçe giriniz.';
    if (!valid_location($lat, $lng)) {
        $errors['latitude'] = 'Haritadan Türkiye içinde bir konum seçin.';
    }
}

// İşletmeci başvurusu için belge (PDF / JPG / PNG, en fazla 5 MB)
$docTmp = null; $docExt = null; $docName = null;
if ($role === 'manager') {
    $f    = $_FILES['document'] ?? null;
    $code = $f['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($code === UPLOAD_ERR_NO_FILE) {
        $errors['document'] = 'İşletme belgesi yüklemek zorunludur.';
    } elseif ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE
        || ($code === UPLOAD_ERR_OK && $f['size'] > MAX_DOCUMENT_BYTES)) {
        $errors['document'] = 'Dosya çok büyük (en fazla 5 MB).';
    } elseif ($code !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        $errors['document'] = 'Dosya yüklenemedi, lütfen tekrar deneyin.';
    } else {
        // Uzantıya değil, dosyanın gerçek içeriğine bakılır
        $mime    = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        $allowed = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
        if (!isset($allowed[$mime])) {
            $errors['document'] = 'Yalnızca PDF, JPG veya PNG dosyası yükleyebilirsiniz.';
        } else {
            $docTmp  = $f['tmp_name'];
            $docExt  = $allowed[$mime];
            $docName = mb_substr(basename(str_replace('\\', '/', (string)$f['name'])), 0, 200);
        }
    }
}

if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
    $errors['password'] = 'Şifre en az 8 karakter olmalı ve harf ile rakam içermelidir.';
}
if ($password !== $confirm) {
    $errors['password_confirm'] = 'Şifreler eşleşmiyor.';
}

$pdo = db();
$guestId = null;
if (!isset($errors['email'])) {
    $st = $pdo->prepare('SELECT 1 FROM users WHERE email = ?');
    $st->execute([$email]);
    if ($st->fetch()) {
        $errors['email'] = 'Bu e-posta adresi zaten kayıtlı.';
    }
}
if ($role === 'driver' && !isset($errors['plate'])) {
    $st = $pdo->prepare('SELECT id, phone, is_guest FROM users WHERE plate_number = ?');
    $st->execute([$plate]);
    $old = $st->fetch();
    if ($old && (int)$old['is_guest'] === 1 && $old['phone'] === $phone) {
        $guestId = (int)$old['id']; // misafir kaydı üyeliğe dönüşür
    } elseif ($old) {
        $errors['plate'] = 'Bu plaka zaten kayıtlı.';
    }
}
if ($errors) {
    json_error('Formu kontrol edin.', 422, $errors);
}

$approved = $role === 'driver' ? 1 : 0; // işletmeci adayları admin onayı bekler
$docPath  = null;
try {
    if ($docTmp !== null) {
        ensure_document_dir();
        $docPath = bin2hex(random_bytes(16)) . '.' . $docExt;
        if (!move_uploaded_file($docTmp, DOCUMENT_DIR . '/' . $docPath)) {
            $docPath = null;
            json_error('Formu kontrol edin.', 422, ['document' => 'Belge kaydedilemedi, lütfen tekrar deneyin.']);
        }
    }
    if ($guestId !== null) {
        $pdo->prepare('UPDATE users SET name = ?, email = ?, password = ?, is_guest = 0 WHERE id = ?')
            ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $guestId]);
        json_out(['ok' => true, 'approved' => true, 'message' => 'Kayıt başarılı! Şimdi giriş yapabilirsiniz.'], 201);
    }
    $pdo->prepare(
        'INSERT INTO users (name, plate_number, email, password, role, is_approved, document_path, document_name,
                            phone, parking_name, latitude, longitude, city, district)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
    )->execute([
        $name,
        $role === 'driver' ? $plate : null,
        $email,
        password_hash($password, PASSWORD_DEFAULT),
        $role,
        $approved,
        $docPath,
        $docName,
        $phone,
        $role === 'manager' ? $pName : null,
        $role === 'manager' ? $lat : null,
        $role === 'manager' ? $lng : null,
        $role === 'manager' ? $city : null,
        $role === 'manager' ? $district : null,
    ]);
} catch (PDOException $e) {
    if ($docPath !== null) {
        @unlink(DOCUMENT_DIR . '/' . $docPath); // kayıt başarısızsa yetim dosya bırakma
    }
    if ($e->getCode() === '23000') {
        json_error('Formu kontrol edin.', 422, ['email' => 'E-posta veya plaka zaten kayıtlı.']);
    }
    throw $e;
}

log_action('register', 'rol=' . $role . ' email=' . $email, (int)$pdo->lastInsertId());

json_out([
    'ok'       => true,
    'approved' => (bool)$approved,
    'message'  => $approved
        ? 'Kayıt başarılı! Şimdi giriş yapabilirsiniz.'
        : 'Başvurunuz alındı. Süper admin onayından sonra giriş yapabilirsiniz.',
], 201);
