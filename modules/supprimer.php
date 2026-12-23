<?php
// modules/supprimer.php (POST uniquement) — les notes du module sont supprimées (ON DELETE CASCADE)
require_once __DIR__ . '/../includes/auth.php';
exiger_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $pdo->prepare('DELETE FROM modules WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
    message('succes', 'Module supprimé.');
}
rediriger('modules/liste.php');
