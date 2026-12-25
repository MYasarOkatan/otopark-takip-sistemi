<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

// Oturumdaki kullanıcıyı ve CSRF belirtecini döndürür (her sayfa yüklenirken çağrılır).
require_method('GET');

$u = current_user();
json_out([
    'user' => $u ? [
        'id'           => (int)$u['id'],
        'name'         => $u['name'],
        'email'        => $u['email'],
        'role'         => $u['role'],
        'plate_number' => $u['plate_number'],
    ] : null,
    'csrf' => csrf_token(),
]);
