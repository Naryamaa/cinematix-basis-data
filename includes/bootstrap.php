<?php
require_once __DIR__ . '/../config.php';

date_default_timezone_set('Asia/Jakarta');
if (!defined('IN_ADMIN')) {
    define('IN_ADMIN', false);
}

const BOOKING_STATUSES = ['Pending', 'Confirmed', 'Cancelled'];

const STATUS_LABELS = ['Pending' => 'Menunggu', 'Confirmed' => 'Terkonfirmasi', 'Cancelled' => 'Dibatalkan'];

const STATUS_SLUGS = ['menunggu' => 'Pending', 'terkonfirmasi' => 'Confirmed', 'dibatalkan' => 'Cancelled'];

function status_label(string $status): string
{
    return STATUS_LABELS[$status] ?? $status;
}

function fail_page(string $title, string $message, ?Throwable $ex = null): void
{
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width">'
        . '<body style="font-family:system-ui,sans-serif;padding:40px;max-width:720px;margin:auto">'
        . '<h2>' . e($title) . '</h2><p>' . $message . '</p>';
    if ($ex && DEBUG) {
        echo '<pre style="background:#eee;padding:12px;white-space:pre-wrap">' . e($ex->getMessage()) . "\n\n" . e($ex->getTraceAsString()) . '</pre>';
    }
    echo '<p><a href="' . url('index.php') . '">Kembali ke beranda</a></p></body>';
    exit;
}

set_exception_handler(function (Throwable $ex) {
    error_log((string) $ex);
    fail_page('Terjadi kesalahan', 'Maaf, ada masalah di server. Silakan coba lagi sebentar lagi.', $ex);
});

if (APP_SECRET === '' || ADMIN_PASSWORD === '' || DATABASE_URL === '') {
    fail_page('Konfigurasi belum lengkap', 'Isi Environment Variable <code>DATABASE_URL</code>, <code>APP_SECRET</code>, dan '
        . '<code>ADMIN_PASSWORD</code> (di Vercel: Settings → Environment Variables, lalu Redeploy; '
        . 'di laptop: buat <code>config.local.php</code>).');
}

const SESSION_COOKIE   = 'cinetix_session';
const SESSION_LIFETIME = 60 * 60 * 24 * 7;

function session_sign(string $body): string
{
    return hash_hmac('sha256', $body, APP_SECRET);
}

function session_load(): void
{
    $_SESSION = [];
    $raw = (string) ($_COOKIE[SESSION_COOKIE] ?? '');
    $parts = explode('.', $raw, 2);
    if (count($parts) === 2 && hash_equals(session_sign($parts[0]), $parts[1])) {
        $payload = json_decode((string) base64_decode(strtr($parts[0], '-_', '+/')), true);
        if (is_array($payload) && ($payload['exp'] ?? 0) > time() && is_array($payload['data'] ?? null)) {
            $_SESSION = $payload['data'];
        }
    }
}

function session_save(): void
{
    if (headers_sent()) {
        return;
    }
    $body = rtrim(strtr(base64_encode(json_encode(['data' => $_SESSION, 'exp' => time() + SESSION_LIFETIME])), '+/', '-_'), '=');
    $https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    setcookie(SESSION_COOKIE, $body . '.' . session_sign($body), [
        'expires'  => time() + SESSION_LIFETIME,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

session_load();

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $url = parse_url(DATABASE_URL);
    if (!$url || empty($url['host'])) {
        fail_page('Konfigurasi database salah', 'Format <code>DATABASE_URL</code> tidak dikenali. Salin ulang connection string dari Neon.');
    }
    parse_str($url['query'] ?? '', $query);
    $host = $url['host'];
    $isLocal = in_array($host, ['localhost', '127.0.0.1'], true);
    $dsn = 'pgsql:host=' . $host
        . ';port=' . ($url['port'] ?? 5432)
        . ';dbname=' . ltrim($url['path'] ?? '/postgres', '/')
        . ';sslmode=' . ($query['sslmode'] ?? ($isLocal ? 'prefer' : 'require'));
    $user = urldecode($url['user'] ?? '');
    $pass = urldecode($url['pass'] ?? '');
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        try {
            $pdo = new PDO($dsn, $user, $pass, $options);
        } catch (PDOException $ex) {
            if (stripos($ex->getMessage(), 'endpoint') === false) {
                throw $ex;
            }
            $endpoint = preg_replace('/-pooler$/', '', explode('.', $host)[0]);
            $pdo = new PDO($dsn . ";options='endpoint=" . $endpoint . "'", $user, $pass, $options);
        }
    } catch (PDOException $ex) {
        fail_page('Gagal terhubung ke database', 'Periksa <code>DATABASE_URL</code> dan pastikan tabel sudah dibuat '
            . '(jalankan <code>database/schema.sql</code> dan <code>seed.sql</code> di Neon SQL Editor).', $ex);
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return (IN_ADMIN ? '../' : '') . $path;
}

function rupiah($amount): string
{
    return 'Rp' . number_format((float) $amount, 0, ',', '.');
}

function fmt_date(string $datetime, bool $withDay = true): string
{
    $days   = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $ts = strtotime($datetime);
    $text = date('j', $ts) . ' ' . $months[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
    return $withDay ? $days[(int) date('w', $ts)] . ', ' . $text : $text;
}

function fmt_time(string $datetime): string
{
    return date('H:i', strtotime($datetime));
}

function fmt_datetime(string $datetime): string
{
    return fmt_date($datetime) . ' · ' . fmt_time($datetime);
}

function booking_code(int $bookingId): string
{
    return 'CTX-' . str_pad((string) $bookingId, 5, '0', STR_PAD_LEFT);
}

function status_badge(string $status): string
{
    $class = ['Confirmed' => 'ok', 'Pending' => 'warn', 'Cancelled' => 'bad'][$status] ?? 'muted';
    return '<span class="badge badge-' . $class . '">' . e(status_label($status)) . '</span>';
}

function poster_html(array $movie, string $extraClass = ''): string
{
    $hue = ((int) $movie['movie_id'] * 67) % 360;
    return '<div class="poster ' . e($extraClass) . '" style="--h:' . $hue . '">'
        . '<span class="poster-rating">' . e($movie['rating_age']) . '</span>'
        . '<span class="poster-title">' . e($movie['title']) . '</span>'
        . '<span class="poster-genre">' . e($movie['genre']) . '</span>'
        . '</div>';
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

function redirect(string $path): void
{
    session_save();
    header('Location: ' . $path);
    exit;
}

function back(string $fallback = 'index.php'): void
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    redirect($ref !== '' ? $ref : $fallback);
}

function old(string $key, $default = '')
{
    return $GLOBALS['old'][$key] ?? $default;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

csrf_token();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals(csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
        flash('error', 'Sesi formulir kedaluwarsa. Silakan coba lagi.');
        back();
    }
}

function current_customer(): ?array
{
    static $customer = false;
    if ($customer === false) {
        $customer = null;
        if (!empty($_SESSION['customer_id'])) {
            $customer = q('SELECT * FROM customers WHERE customer_id = ?', [$_SESSION['customer_id']])->fetch() ?: null;
            if ($customer === null) {
                unset($_SESSION['customer_id']);
            }
        }
    }
    return $customer;
}

function is_admin(): bool
{
    return !empty($_SESSION['is_admin']);
}

function require_admin(): void
{
    if (!is_admin()) {
        redirect('masuk.php');
    }
}

function seat_layout(int $capacity): array
{
    $perRow = 8;
    while ((int) ceil($capacity / $perRow) > 10 && $perRow < 20) {
        $perRow += 2;
    }
    $rows = [];
    for ($i = 0; $i < $capacity; $i++) {
        $letter = chr(65 + intdiv($i, $perRow));
        $rows[$letter][] = $letter . (($i % $perRow) + 1);
    }
    return $rows;
}

function seat_codes(int $capacity): array
{
    return array_merge([], ...array_values(seat_layout($capacity)));
}

function taken_seats(int $showtimeId, ?int $exceptBookingId = null): array
{
    $sql = "SELECT t.seat_code
            FROM tickets t
            JOIN bookings b ON b.booking_id = t.booking_id
            WHERE b.showtime_id = ? AND b.status <> 'Cancelled'";
    $params = [$showtimeId];
    if ($exceptBookingId !== null) {
        $sql .= ' AND b.booking_id <> ?';
        $params[] = $exceptBookingId;
    }
    return q($sql, $params)->fetchAll(PDO::FETCH_COLUMN);
}

const SOLD_SUBQUERY = "(SELECT COUNT(*) FROM tickets t JOIN bookings b ON b.booking_id = t.booking_id
                        WHERE b.showtime_id = s.showtime_id AND b.status <> 'Cancelled')";

function showtime_card(array $s, bool $withTitle = false): string
{
    $left = max(0, (int) $s['capacity'] - (int) $s['sold']);
    $leftClass = $left === 0 ? 'full' : ($left <= 10 ? 'low' : '');
    $html = '<div class="show-item">';
    if ($withTitle) {
        $html .= '<div class="title">' . e($s['title']) . ' <span class="muted small">' . e($s['rating_age']) . '</span></div>';
    }
    $html .= '<div class="time">' . fmt_time($s['starts_at']) . '</div>'
        . '<div class="row"><span>' . e($s['studio_name']) . ' · ' . e($s['studio_type']) . '</span><span>' . rupiah($s['price']) . '</span></div>'
        . '<div class="row"><span class="seats-left ' . $leftClass . '">'
        . ($left === 0 ? 'Kursi penuh' : $left . ' dari ' . (int) $s['capacity'] . ' kursi tersisa') . '</span></div>';
    $html .= $left === 0
        ? '<span class="btn btn-sm disabled">Penuh</span>'
        : '<a class="btn btn-primary btn-sm" href="' . url('pilih-kursi.php?jadwal=' . (int) $s['showtime_id']) . '">Pilih Kursi</a>';
    return $html . '</div>';
}

function find_showtime(int $showtimeId): ?array
{
    $row = q(
        'SELECT s.*, m.title, m.genre, m.duration_min, m.rating_age, m.is_showing,
                st.studio_name, st.studio_type, st.capacity
         FROM showtimes s
         JOIN movies m   ON m.movie_id = s.movie_id
         JOIN studios st ON st.studio_id = s.studio_id
         WHERE s.showtime_id = ?',
        [$showtimeId]
    )->fetch();
    return $row ?: null;
}
