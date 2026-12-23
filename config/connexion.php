<?php
// config/connexion.php
// Connexion à la base (PDO) + démarrage de la session + constante BASE_URL.
// Tous les paramètres sensibles viennent du fichier .env (aucun secret en dur ici).

require_once __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;

// safeLoad : ne pas planter si le .env est absent ou temporairement mal formaté
try {
    Dotenv::createImmutable(dirname(__DIR__))->safeLoad();
} catch (\Throwable $e) {
    error_log('Dotenv parse error: ' . $e->getMessage());
}

// En production, on n'affiche jamais les erreurs aux visiteurs : on les journalise.
$debug = strtolower((string)($_ENV['APP_DEBUG'] ?? '0')) === '1';
ini_set('display_errors', $debug ? '1' : '0');
error_reporting(E_ALL);

// --- Session sécurisée ---
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

// --- BASE_URL : chemin web du projet (ex: /gestion_notes), calculé automatiquement ---
$racine_projet = str_replace('\\', '/', realpath(__DIR__ . '/..'));
$racine_web    = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
define('BASE_URL', rtrim(substr($racine_projet, strlen($racine_web)), '/'));

// --- Connexion PDO ---
try {
    $pdo = new PDO(
        'mysql:host=' . ($_ENV['DB_HOST'] ?? 'localhost')
        . ';dbname=' . ($_ENV['DB_NAME'] ?? 'gestion_notes')
        . ';charset=utf8mb4',
        $_ENV['DB_USER'] ?? 'root',
        $_ENV['DB_PASS'] ?? '',
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    // Message générique pour le visiteur, détail complet dans les logs du serveur
    error_log('DB connection error: ' . $e->getMessage());
    http_response_code(500);
    die('Erreur de connexion à la base de données. Veuillez réessayer plus tard.');
}
