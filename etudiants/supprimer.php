<?php
// etudiants/supprimer.php (POST uniquement) — ses notes sont supprimées aussi (ON DELETE CASCADE)
require_once __DIR__ . '/../includes/auth.php';
exiger_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $pdo->prepare('DELETE FROM etudiants WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
    message('succes', 'Étudiant et ses notes supprimés.');
}
rediriger('etudiants/liste.php');
