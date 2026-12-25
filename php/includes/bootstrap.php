<?php
declare(strict_types=1);

date_default_timezone_set('Europe/Istanbul');

// ---------------------------------------------------------------
//  AYARLAR  (kendi ortamınıza göre düzenleyin)
// ---------------------------------------------------------------
const DB_HOST    = '127.0.0.1'; // 3307 portunu kesin zorlamak için 127.0.0.1
const DB_PORT    = 3307;        // XAMPP/MySQL portunuz 3306 ise 3306 yapın
const DB_NAME    = 'otopark_db';
const DB_USER    = 'root';
const DB_PASS    = '';
const DB_CHARSET = 'utf8mb4';

const PROXIMITY_RADIUS_M = 500;

// İşletmeci başvuru belgeleri (web kökü dışında değil ama .htaccess ile kapalı)
const DOCUMENT_DIR       = __DIR__ . '/../../storage/documents';
const MAX_DOCUMENT_BYTES = 5 * 1024 * 1024; // 5 MB

const SESSION_IDLE_LIMIT = 1800; // 30 dk hareketsizlikte oturum kapanır

// ---------------------------------------------------------------
//  JSON yardımcıları
// ---------------------------------------------------------------
function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_error(string $message, int $status = 400, array $errors = []): never
{
    json_out(['error' => $message, 'errors' => (object)$errors], $status);
}

function read_json(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

set_exception_handler(function (Throwable $e): void {
    error_log('API hatasi: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    json_error('Sunucu hatası oluştu. Lütfen daha sonra tekrar deneyin.', 500);
});

// ---------------------------------------------------------------
//  Veritabanı (PDO, singleton)
// ---------------------------------------------------------------
final class Database
{
    private static ?PDO $pdo = null;

    private function __construct() {}

    public static function conn(): PDO
    {
        if (self::$pdo === null) {
            $host = (DB_HOST === 'localhost') ? '127.0.0.1' : DB_HOST;
            $dsn  = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $host,
                DB_PORT,
                DB_NAME,
                DB_CHARSET
            );
            try {
                self::$pdo = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
                self::$pdo->exec("SET time_zone = '+03:00'");
            } catch (PDOException $e) {
                error_log(sprintf('DB baglanti hatasi (%s): %s', $dsn, $e->getMessage()));
                json_error('Veritabanına bağlanılamadı. Lütfen daha sonra tekrar deneyin.', 500);
            }
        }
        return self::$pdo;
    }
}

function db(): PDO
{
    return Database::conn();
}

// ---------------------------------------------------------------
//  Güvenli oturum
// ---------------------------------------------------------------
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    $cookiePath = '/';
    if (!empty($_SERVER['SCRIPT_NAME'])) {
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
        $dir = preg_replace('#/(api|includes|config)(/.*)?$#', '', $dir);
        $cookiePath = ($dir === '' || $dir === '.') ? '/' : rtrim($dir, '/') . '/';
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => $cookiePath,
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > SESSION_IDLE_LIMIT) {
        $_SESSION = [];
    } else {
        $_SESSION['last_activity'] = time();
    }
}

// ---------------------------------------------------------------
//  İstek koruması (yöntem + CSRF)
// ---------------------------------------------------------------
function require_method(string $method): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== $method) {
        header('Allow: ' . $method);
        json_error('Bu istek yöntemi desteklenmiyor.', 405);
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check(): void
{
    $known = $_SESSION['csrf'] ?? '';
    $sent  = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if ($known === '' || !is_string($sent) || !hash_equals($known, $sent)) {
        json_error('Oturum doğrulaması başarısız. Sayfayı yenileyip tekrar deneyin.', 419);
    }
}

/** POST isteklerinde yöntem ve CSRF kontrolünü birlikte yapar. */
function post_guard(): void
{
    require_method('POST');
    csrf_check();
}

// ---------------------------------------------------------------
//  Kullanıcı / RBAC (sunucu tarafı yetkilendirme)
// ---------------------------------------------------------------
function current_user(): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    if (empty($_SESSION['user_id'])) {
        return $cache = null;
    }
    $st = db()->prepare('SELECT id, name, plate_number, email, role, is_approved FROM users WHERE id = ?');
    $st->execute([$_SESSION['user_id']]);
    $u = $st->fetch();
    if (!$u || (int)$u['is_approved'] !== 1) {
        $_SESSION = [];
        return $cache = null;
    }
    return $cache = $u;
}

function home_for_role(string $role): string
{
    return match ($role) {
        'admin'   => 'admin_dashboard.html',
        'manager' => 'manager_dashboard.html',
        default   => 'driver_dashboard.html',
    };
}

/** Giriş yoksa 401, rol uymuyorsa 403 JSON hatası döndürür. */
function require_role(string ...$roles): array
{
    $u = current_user();
    if (!$u) {
        json_error('Bu işlem için giriş yapmalısınız.', 401);
    }
    if (!in_array($u['role'], $roles, true)) {
        log_action('unauthorized_access', ($_SERVER['REQUEST_URI'] ?? '') . ' rol=' . $u['role']);
        json_error('Bu işlem için yetkiniz yok.', 403);
    }
    return $u;
}

function log_action(string $action, ?string $details = null, ?int $userId = null): void
{
    try {
        $uid = $userId ?? ($_SESSION['user_id'] ?? null);
        db()->prepare('INSERT INTO system_logs (user_id, action, details, ip_address) VALUES (?,?,?,?)')
            ->execute([$uid, $action, $details !== null ? mb_substr($details, 0, 255) : null, $_SERVER['REMOTE_ADDR'] ?? null]);
    } catch (Throwable $e) {
        error_log('log_action hatasi: ' . $e->getMessage());
    }
}

// ---------------------------------------------------------------
//  Doğrulamalar
// ---------------------------------------------------------------
function normalize_plate(string $p): string
{
    return strtoupper(preg_replace('/\s+/', '', $p));
}

/** Türk plaka formatı: İl kodu (01-81) + 1-3 harf + 2-4 rakam. Örn: 58ABC058 */
function validate_plate(string $p): bool
{
    return (bool)preg_match('/^(0[1-9]|[1-7][0-9]|8[01])[A-Z]{1,3}[0-9]{2,4}$/', $p);
}

function ensure_document_dir(): void
{
    if (!is_dir(DOCUMENT_DIR)) {
        mkdir(DOCUMENT_DIR, 0750, true);
    }
    $ht = DOCUMENT_DIR . '/.htaccess';
    if (!is_file($ht)) {
        file_put_contents($ht, "Require all denied\n");
    }
}

// ---------------------------------------------------------------
//  İş mantığı
// ---------------------------------------------------------------
/** Süre dakika hassasiyetiyle hesaplanır (en az 1 dk), saatlik tarife ile orantılı çarpılır. */
function calculate_fee(string $entry, string $exit, float $hourlyRate): array
{
    $seconds = max(0, strtotime($exit) - strtotime($entry));
    $minutes = max(1, (int)ceil($seconds / 60));
    return [
        'minutes' => $minutes,
        'amount'  => round($minutes / 60 * $hourlyRate, 2),
    ];
}

function haversine_m(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $r = 6371000;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    return 2 * $r * asin(min(1, sqrt($a)));
}

function normalize_phone(string $p): ?string
{
    $d = preg_replace('/\D/', '', $p);
    $d = preg_replace('/^(90|0)(?=5\d{9}$)/', '', $d);
    return preg_match('/^5\d{9}$/', $d) ? '0' . $d : null;
}

function valid_location($lat, $lng): bool
{
    return is_numeric($lat) && is_numeric($lng)
        && $lat >= 35.8 && $lat <= 42.2 && $lng >= 25.6 && $lng <= 44.9;
}

/** Konuma en yakın anlaşmalı otoparkı bulur. */
function checkProximityAndNotify(float $lat, float $lng): array
{
    $rows = db()->query(
        "SELECT u.id, COALESCE(u.parking_name, u.name) AS name, u.latitude, u.longitude,
                COALESCE(SUM(s.status = 'empty'), 0) AS empty_slots
         FROM users u
         LEFT JOIN parking_floors f ON f.manager_id = u.id
         LEFT JOIN parking_slots s ON s.floor_id = f.id
         WHERE u.role = 'manager' AND u.is_approved = 1 AND u.latitude IS NOT NULL
         GROUP BY u.id, u.parking_name, u.name, u.latitude, u.longitude"
    )->fetchAll();
    if (!$rows) {
        return ['distance_m' => 0, 'near' => false, 'empty_slots' => 0, 'message' => 'Konumu kayıtlı otopark yok.'];
    }
    foreach ($rows as &$r) {
        $r['d'] = haversine_m($lat, $lng, (float)$r['latitude'], (float)$r['longitude']);
    }
    unset($r);
    usort($rows, fn($a, $b) => $a['d'] <=> $b['d']);
    $p     = $rows[0];
    $near  = $p['d'] <= PROXIMITY_RADIUS_M;
    $empty = (int)$p['empty_slots'];
    return [
        'parking_id'  => (int)$p['id'],
        'distance_m'  => (int)round($p['d']),
        'near'        => $near,
        'empty_slots' => $empty,
        'message'     => $p['name'] . ($near ? " yakınındasınız. $empty boş yer var." : ' size en yakın otopark.'),
    ];
}
