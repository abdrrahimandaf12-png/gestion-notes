<?php
// utilisateurs/supprimer.php (POST uniquement) — on ne peut pas supprimer son propre compte
require_once __DIR__ . '/../includes/auth.php';
exiger_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $id = (int)($_POST['id'] ?? 0);
    if ($id === (int)utilisateur()['id']) {
        message('erreur', 'Vous ne pouvez pas supprimer votre propre compte.');
    } else {
        $pdo->prepare('DELETE FROM utilisateurs WHERE id = ?')->execute([$id]);
        message('succes', 'Compte supprimé.');
    }
}
rediriger('utilisateurs/liste.php');
