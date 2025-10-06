<?php
session_start();
require 'config.php';

// remove rememberme DB token if cookie exists
if (!empty($_COOKIE['rememberme'])) {
    $parts = explode(':', $_COOKIE['rememberme']);
    if (count($parts) === 2) {
        $selector = $parts[0];
        if (ctype_xdigit($selector)) {
            $stmt = $mysqli->prepare("DELETE FROM auth_tokens WHERE selector = ?");
            $stmt->bind_param('s', $selector);
            $stmt->execute();
        }
    }
    setcookie('rememberme', '', time() - 3600, '/');
}

// clear session
$_SESSION = [];
session_unset();
session_destroy();

// delete session cookie
$params = session_get_cookie_params();
setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);

header('Location: login.php');
exit;
