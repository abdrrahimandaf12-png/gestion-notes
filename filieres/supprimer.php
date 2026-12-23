<?php
// filieres/supprimer.php (POST uniquement)
require_once __DIR__ . '/../includes/auth.php';
exiger_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    try {
        $pdo->prepare('DELETE FROM filieres WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        message('succes', 'Filière supprimée.');
    } catch (PDOException $e) {
        // ON DELETE RESTRICT : impossible si des étudiants y sont inscrits
        message('erreur', 'Suppression impossible : des étudiants appartiennent à cette filière.');
    }
}
rediriger('filieres/liste.php');
