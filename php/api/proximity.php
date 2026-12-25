<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

require_method('GET');
require_role('driver');

$lat = filter_input(INPUT_GET, 'lat', FILTER_VALIDATE_FLOAT);
$lng = filter_input(INPUT_GET, 'lng', FILTER_VALIDATE_FLOAT);

if ($lat === false || $lat === null || $lng === false || $lng === null
    || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
    json_error('Geçersiz konum', 422);
}

json_out(checkProximityAndNotify((float)$lat, (float)$lng));
