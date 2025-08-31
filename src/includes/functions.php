<?php

// --- basics ---
function sanitizeInput($data) {
    return htmlspecialchars(stripslashes(trim((string)$data)), ENT_QUOTES, 'UTF-8');
}

function validateEmail($email) {
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Nepal mobile: 96/97/98 + 8 digits. Accept with/without +977.
function validatePhone($phone) {
    $p = preg_replace('/\s+/', '', (string)$phone);
    if (preg_match('/^\+9779[678]\d{8}$/', $p)) return true;
    if (preg_match('/^9[678]\d{8}$/', $p)) return true;
    return false;
}

// --- auth helpers ---
function hashPassword($password) {
    return password_hash((string)$password, PASSWORD_DEFAULT);
}

function verifyPassword($password, $hash) {
    return password_verify((string)$password, (string)$hash);
}

function startSession() {
    if (session_status() === PHP_SESSION_NONE) session_start();
}

function isLoggedIn() {
    startSession();
    return !empty($_SESSION['user_id']);
}

function isAdmin() {
    startSession();
    return ($_SESSION['role'] ?? '') === 'admin';
}

function isStaff() {
    startSession();
    return in_array($_SESSION['role'] ?? '', ['kitchen','delivery','counter','admin'], true);
}

function redirect($page) {
    header('Location: ' . $page);
    exit;
}

// --- money & taxes (Nepal defaults) ---
function formatCurrency($amount) {
    return 'Rs ' . number_format((float)$amount, 2);
}

// 13% VAT by default; override by passing a rate.
function calculateTax($subtotal, $taxRate = 0.13) {
    return (float)$subtotal * (float)$taxRate;
}

// Flat delivery fee (tweak as needed)
function calculateDeliveryFee($address) {
    return 100.00; // Rs 100
}

// --- misc utils ---
function generateOrderNumber() {
    return 'ORD' . date('Ymd') . rand(1000, 9999);
}

function timeAgo($datetime) {
    $diff = time() - strtotime((string)$datetime);
    if ($diff < 60)   return 'just now';
    if ($diff < 3600) return floor($diff/60) . ' minutes ago';
    if ($diff < 86400) return floor($diff/3600) . ' hours ago';
    if ($diff < 2592000) return floor($diff/86400) . ' days ago';
    return date('M j, Y', strtotime((string)$datetime));
}

// --- flash messages ---
function displayFlashMessages() {
    startSession();
    if (!empty($_SESSION['flash_message'])) {
        $type = $_SESSION['flash_type'] ?? 'info';
        echo "<div class='alert alert-{$type}'>" . htmlspecialchars($_SESSION['flash_message']) . "</div>";
        unset($_SESSION['flash_message'], $_SESSION['flash_type'], $_SESSION['flash_message_time']);
    }
}

function setFlashMessage($message, $type = 'info') {
    startSession();
    $_SESSION['flash_message'] = (string)$message;
    $_SESSION['flash_type'] = (string)$type;
    $_SESSION['flash_message_time'] = time();
}

// --- permissions ---
function hasPermission($action) {
    startSession();
    switch ($action) {
        case 'admin_access':    return isAdmin();
        case 'staff_access':    return isStaff();
        case 'user_access':     return isLoggedIn();
        case 'kitchen_access':  return ($_SESSION['role'] ?? '') === 'kitchen';
        case 'delivery_access': return ($_SESSION['role'] ?? '') === 'delivery';
        case 'counter_access':  return ($_SESSION['role'] ?? '') === 'counter';
        default:                return false;
    }
}

// --- tracking disabled: no-op stub (prevents breaks) ---
if (!function_exists('logActivity')) {
    function logActivity($action, $message = '', $userId = null) {
        return; // intentionally blank
    }
}

// --- csrf ---
function validateCSRFToken($token) {
    startSession();
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], (string)$token);
}

function generateCSRFToken() {
    startSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function cleanupSessions() {
    startSession();
    if (!empty($_SESSION['flash_message_time']) && time() - $_SESSION['flash_message_time'] > 300) {
        unset($_SESSION['flash_message'], $_SESSION['flash_type'], $_SESSION['flash_message_time']);
    }
}

// --- rate limiting & ip ---
function getUserIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP']))         return $_SERVER['HTTP_CLIENT_IP'];
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR']))   return explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function checkRateLimit($action, $limit = 5, $window = 300) {
    startSession();
    $key = 'rate_limit_' . $action . '_' . getUserIP();
    $now = time();
    $_SESSION[$key] = array_values(array_filter($_SESSION[$key] ?? [], fn($ts) => ($now - (int)$ts) < $window));
    if (count($_SESSION[$key]) >= $limit) return false;
    $_SESSION[$key][] = $now;
    return true;
}

// --- mailers ---
function sendEmail($to, $subject, $message) {
    // set a neutral from; replace with your domain later
    $headers  = "From: no-reply@pizza.local\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $ok = @mail($to, $subject, $message, $headers);
    error_log(($ok ? 'EMAIL SENT: ' : 'EMAIL FAILED: ') . "To: $to, Subject: $subject");
    return (bool)$ok;
}

function sendNotification($order_id, $status) {
    // requires Database class present
    $db = Database::getInstance()->getConnection();
    $q  = "SELECT o.order_number, o.customer_email, o.customer_name 
           FROM orders o WHERE o.order_id = :id";
    $st = $db->prepare($q);
    $st->execute([':id' => (int)$order_id]);
    $o = $st->fetch(PDO::FETCH_ASSOC);
    if (!$o || empty($o['customer_email'])) return false;

    $map = [
        'prepared'         => 'Your order is prepared.',
        'out_for_delivery' => 'Your order is out for delivery.',
        'ready_for_pickup' => 'Your order is ready for pickup.',
        'delivered'        => 'Your order has been delivered.',
        'completed'        => 'Thanks for ordering with us!',
    ];

    $subject = "Order #{$o['order_number']} Update";
    $body  = "Dear {$o['customer_name']},\n\n";
    $body .= "Status: " . ($map[$status] ?? $status) . "\n\n";
    $body .= "Thank you.\n";

    return sendEmail($o['customer_email'], $subject, $body);
}

// --- phone formatting (simple) ---
function formatPhone($phone) {
    $p = preg_replace('/\D+/', '', (string)$phone);
    // +977 98X XXX XXXX style (best effort)
    if (preg_match('/^(9[678]\d{8})$/', $p)) {
        return substr($p,0,3) . ' ' . substr($p,3,3) . ' ' . substr($p,6);
    }
    return $phone;
}

// --- file helpers ---
function generateUniqueFilename($originalName) {
    $ext = pathinfo((string)$originalName, PATHINFO_EXTENSION);
    return uniqid('', true) . '_' . time() . ($ext ? '.' . $ext : '');
}

function isValidUpload($file, $allowedTypes = [], $maxSize = 5242880) {
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) return false;
    if (!isset($file['size']) || (int)$file['size'] > (int)$maxSize) return false;
    if (!empty($allowedTypes) && (!isset($file['type']) || !in_array($file['type'], $allowedTypes, true))) return false;
    return true;
}

// --- staff id ---
function getCurrentStaffId() {
    startSession();
    return (isStaff() && !empty($_SESSION['user_id'])) ? (int)$_SESSION['user_id'] : null;
}
