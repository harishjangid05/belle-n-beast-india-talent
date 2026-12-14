<?php
// Shared helpers for the Razorpay endpoints (PHP version for Hostinger).
// The Razorpay key secret is read from razorpay-config.php, which must live OUTSIDE
// public_html (see README), so it can never be downloaded from the website.

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'lib.php') { http_response_code(404); exit; }

const FEE_PAISE = 85000; // ₹850 event-service fee, fixed on the server (never trust the browser amount)
const CURRENCY = 'INR';
const RZP_API = 'https://api.razorpay.com/v1';

const CATEGORY_CODES = ['models' => 'MOD', 'designers' => 'DES', 'creators' => 'PHV', 'beauty' => 'BTY'];
const CATEGORY_NAMES = ['models' => 'Models', 'designers' => 'Fashion Designer', 'creators' => 'Photographer / Videographer', 'beauty' => 'Beautician'];

class ApiError extends Exception {
    public $status;
    public function __construct($message, $status) { parent::__construct($message); $this->status = $status; }
}

function json_out($status, $body) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function require_post_json() {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') json_out(405, ['error' => 'Method not allowed']);
    $data = json_decode(file_get_contents('php://input') ?: '', true);
    if (!is_array($data)) json_out(400, ['error' => 'Invalid request.']);
    return $data;
}

// Reads razorpay-config.php (Razorpay keys + email settings). Looked for, in order:
// one level above public_html (recommended), further up, then inside public_html/api/
// (blocked from the web by api/.htaccess).
function app_config() {
    static $cfg = null;
    if ($cfg !== null) return $cfg;
    $cfg = [];
    $places = [dirname(__DIR__, 2), dirname(__DIR__, 3), dirname(__DIR__, 4), __DIR__];
    foreach ($places as $dir) {
        $file = $dir . '/razorpay-config.php';
        if (@is_readable($file)) {
            $loaded = include $file;
            if (is_array($loaded)) $cfg = $loaded;
            break;
        }
    }
    return $cfg;
}

function rzp_keys() {
    static $keys = null;
    if ($keys !== null) return $keys;
    $id = getenv('RAZORPAY_KEY_ID') ?: '';
    $secret = getenv('RAZORPAY_KEY_SECRET') ?: '';
    if (!$id || !$secret) {
        $cfg = app_config();
        $id = trim($cfg['key_id'] ?? '');
        $secret = trim($cfg['key_secret'] ?? '');
    }
    if (!$id || !$secret) throw new ApiError('Payment is not configured yet.', 503);
    return $keys = ['id' => $id, 'secret' => $secret];
}

function razorpay($path, $method = 'GET', $body = null) {
    $k = rzp_keys();
    $ch = curl_init(RZP_API . $path);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD => $k['id'] . ':' . $k['secret'],
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT => 20,
        CURLOPT_CUSTOMREQUEST => $method,
    ];
    if ($body !== null) $opts[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE);
    curl_setopt_array($ch, $opts);
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    $data = json_decode($raw ?: '', true);
    if ($raw === false || $code < 200 || $code >= 300 || !is_array($data)) {
        error_log('Razorpay API error ' . $code . ' ' . ($err ?: json_encode($data['error'] ?? null)));
        throw new ApiError('The payment service could not be reached. Please try again.', 502);
    }
    return $data;
}

// Unambiguous characters only (no 0/O, 1/I/L).
function registration_id($category) {
    $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    $code = '';
    for ($i = 0; $i < 7; $i++) $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    return 'BNB27-' . (CATEGORY_CODES[$category] ?? 'GEN') . '-' . $code;
}

function valid_signature($orderId, $paymentId, $signature) {
    $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, rzp_keys()['secret']);
    return hash_equals($expected, (string) $signature);
}

function clip($v, $n = 250) {
    $s = trim(is_scalar($v) ? (string) $v : '');
    return function_exists('mb_substr') ? mb_substr($s, 0, $n) : substr($s, 0, $n);
}
