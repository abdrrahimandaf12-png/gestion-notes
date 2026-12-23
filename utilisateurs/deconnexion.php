<?php
// utilisateurs/deconnexion.php — force la déconnexion d'un compte (POST uniquement)
require_once __DIR__ . '/../includes/auth.php';
exiger_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $id = (int)($_POST['id'] ?? 0);

    if ($id === (int)utilisateur()['id']) {
        message('erreur', 'Utilisez le bouton « Déconnexion » de la barre pour quitter votre propre session.');
    } else {
        $req = $pdo->prepare('SELECT nom FROM utilisateurs WHERE id = ?');
        $req->execute([$id]);
        $nom = $req->fetchColumn();
        if ($nom === false) {
            message('erreur', 'Compte introuvable.');
        } else {
            // Incrémenter la version : la session ouverte de ce compte devient invalide
            $pdo->prepare('UPDATE utilisateurs SET session_version = session_version + 1 WHERE id = ?')
                ->execute([$id]);
            auditer('deconnexion_forcee', 'utilisateurs', $id, "Session fermée pour $nom");
            message('succes', 'La session de ' . $nom . ' a été fermée.');
        }
    }
}
rediriger('utilisateurs/liste.php');
