<?php

require_once __DIR__ . '/vendor/autoload.php';

use Dotenv\Dotenv;

// safeLoad : ne bloque pas l'application si le fichier .env n'existe pas encore
// try/catch supplémentaire : même si le fichier existe mais contient une erreur de format, le site ne s'arrête pas
try {
    $dotenv = Dotenv::createImmutable(__DIR__);
    $dotenv->safeLoad();
} catch (\Throwable $e) {
    error_log('Dotenv parse error: ' . $e->getMessage());
}

// --- Connexion à la base : on réutilise celle de config/connexion.php si elle existe ---
// (évite d'ouvrir une seconde connexion PDO sur les pages qui chargent auth.php puis send_mail.php)
if (!isset($pdo) || !$pdo instanceof PDO) {
    $dsn = 'mysql:host=' . ($_ENV['DB_HOST'] ?? 'localhost')
         . ';dbname=' . ($_ENV['DB_NAME'] ?? 'gestion_notes')
         . ';charset=utf8mb4';

    $pdo = new PDO($dsn, $_ENV['DB_USER'] ?? 'root', $_ENV['DB_PASS'] ?? '', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}

// --- Constantes d'e-mail (lues également depuis .env) ---
define('MAIL_HOST',      $_ENV['MAIL_HOST']      ?? 'smtp.gmail.com');
define('MAIL_PORT',      (int)($_ENV['MAIL_PORT'] ?? 465));
define('MAIL_USER',      $_ENV['MAIL_USER']      ?? '');
define('MAIL_PASS',      $_ENV['MAIL_PASS']      ?? '');
define('MAIL_FROM',      $_ENV['MAIL_FROM']      ?? '');
define('MAIL_FROM_NAME', $_ENV['MAIL_FROM_NAME'] ?? 'EST Dakhla');
define('APP_URL',        $_ENV['APP_URL']        ?? 'http://localhost/gestion_notes');

// On renvoie $pdo pour pouvoir écrire : $pdo = require __DIR__ . '/config.php';
return $pdo;
