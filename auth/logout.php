<?php
if (session_status() === PHP_SESSION_NONE) session_start();
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Please use Log Out on your account page.');
}
$token = $_POST['csrf'] ?? '';
$accountTokenValid = is_string($token) && !empty($_SESSION['account_csrf'])
    && hash_equals($_SESSION['account_csrf'], $token);
$staffTokenValid = is_string($token) && isset($_SESSION['user_id'])
    && ($_SESSION['role'] ?? '') === 'admin' && !empty($_SESSION['csrf_token'])
    && hash_equals($_SESSION['csrf_token'], $token);
if (!$accountTokenValid && !$staffTokenValid) {
    http_response_code(403);
    exit('This request has expired. Reload your account page and try again.');
}
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000, 'path' => $params['path'],
        'domain' => $params['domain'], 'secure' => $params['secure'],
        'httponly' => $params['httponly'], 'samesite' => $params['samesite'] ?? 'Lax'
    ]);
}
session_destroy();
header('Location: ../auth.html', true, 303);
exit;
