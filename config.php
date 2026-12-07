<?php
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_path', '/');
    session_start();
}

define('DB_HOST', 'sql210.infinityfree.com');
define('DB_USER', 'if0_43224322');
define('DB_PASS', '09112156ley');
define('DB_NAME', 'if0_43224322_loyalty_laundry');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die('<h2 style="font-family:sans-serif;color:red;padding:20px;">Database connection failed. Please try again later.</h2>');
}
$conn->set_charset('utf8');

if (!defined('BASE_PATH')) {
    $__s = $_SERVER['SCRIPT_NAME'] ?? '';
    define('BASE_PATH', strpos($__s, '/loyalty-system/') !== false ? '/loyalty-system' : '');
}

function isLoggedIn() { return isset($_SESSION['user_id']); }
function isAdmin()    { return isset($_SESSION['admin_id']); }

function redirect($path) {
    if (strpos($path, 'http') === 0) { header("Location: $path"); exit; }
    
    $protocol = 'https';
    $host     = $_SERVER['HTTP_HOST'];
    if ($path[0] === '/') { header("Location: $protocol://$host$path"); exit; }
    $current_dir = dirname($_SERVER['SCRIPT_NAME']);
    $merged      = $current_dir . '/' . $path;
    $parts = explode('/', $merged); $out = [];
    foreach ($parts as $p) {
        if ($p === '..') array_pop($out);
        elseif ($p !== '' && $p !== '.') $out[] = $p;
    }
    $url = $protocol . '://' . $host . '/' . implode('/', $out);
    header("Location: $url");
    exit;
}

function pointsForOrder($service_type) { return 10; }

define('SEMAPHORE_API_KEY', 'YOUR_SEMAPHORE_API_KEY');
define('SEMAPHORE_SENDER',  'LoyalWash');

function sendSmsNotification($phone, $name, $order_id, $service, $delivery_type) {
    if (SEMAPHORE_API_KEY === 'YOUR_SEMAPHORE_API_KEY') return false;
    $phone = preg_replace('/\D/', '', $phone);
    if (substr($phone, 0, 1) === '0') $phone = '63' . substr($phone, 1);
    $dtype   = $delivery_type === 'delivery' ? 'for delivery' : 'for pickup';
    $message = "Hi {$name}! Your LoyalWash order #{$order_id} ({$service}) is now READY {$dtype}. Thank you!";
    $data    = http_build_query(['apikey'=>SEMAPHORE_API_KEY,'number'=>$phone,'message'=>$message,'sendername'=>SEMAPHORE_SENDER]);
    $opts    = ['http'=>['method'=>'POST','header'=>'Content-Type: application/x-www-form-urlencoded','content'=>$data,'timeout'=>10]];
    @file_get_contents('https://api.semaphore.co/api/v4/messages', false, stream_context_create($opts));
    return true;
}
