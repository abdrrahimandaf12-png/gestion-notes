<?php
// includes/auth.php
// À inclure en première ligne de chaque page protégée.
require_once __DIR__ . '/../config/connexion.php';
require_once __DIR__ . '/fonctions.php';
require_once __DIR__ . '/notes_utils.php';   // semestres, mentions, classement

// Redirige vers le login si personne n'est connecté ou si la session a été invalidée
function exiger_connexion() {
    if (empty($_SESSION['utilisateur'])) {
        rediriger('login.php');
    }
    global $pdo;
    $id = (int)($_SESSION['utilisateur']['id'] ?? 0);
    $versionSession = (int)($_SESSION['utilisateur']['session_version'] ?? 0);
    $req = $pdo->prepare('SELECT session_version FROM utilisateurs WHERE id = ?');
    $req->execute([$id]);
    $versionBase = $req->fetchColumn();

    if ($versionBase === false || (int)$versionBase !== $versionSession) {
        unset($_SESSION['utilisateur']);
        $_SESSION['messages'][] = [
            'type'  => 'erreur',
            'texte' => 'Votre session a été fermée. Veuillez vous reconnecter.'
        ];
        rediriger('login.php');
    }
}

// Vérifie le rôle : exiger_role(['admin', 'enseignant'])
function exiger_role(array $roles) {
    exiger_connexion();
    if (!in_array($_SESSION['utilisateur']['role'], $roles, true)) {
        http_response_code(403);
        die('Accès refusé : vous n\'avez pas les droits pour cette page.');
    }
}

// Raccourcis
function utilisateur() { return $_SESSION['utilisateur'] ?? null; }
function est_admin()   { return (utilisateur()['role'] ?? '') === 'admin'; }
