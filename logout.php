<?php
// logout.php — détruit la session
require_once __DIR__ . '/includes/auth.php';

// Le lien de la barre utilise GET ; le bouton du profil utilise POST (protégé par CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();
rediriger('login.php');
