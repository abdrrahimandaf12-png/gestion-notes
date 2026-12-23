<?php
/**
 * scripts/remplir_notes.php
 * Remplit les notes manquantes de tous les étudiants avec une valeur par défaut.
 *
 * - Pour chaque étudiant, chaque module de sa filière, chaque semestre autorisé
 *   (S1–S4 pour DUT, S5–S6 pour Bachelor) et la session « normale ».
 * - Les notes déjà saisies ne sont PAS écrasées (INSERT ... ON DUPLICATE KEY UPDATE
 *   avec garde, ou INSERT IGNORE).
 *
 * Usage :
 *   php scripts/remplir_notes.php [valeur] [--force]
 *   php scripts/remplir_notes.php            -> valeur 0 (par défaut)
 *   php scripts/remplir_notes.php 10         -> valeur 10
 *   php scripts/remplir_notes.php 0 --force  -> écrase aussi les notes existantes
 */
require_once __DIR__ . '/../config/connexion.php';
require_once __DIR__ . '/../includes/fonctions.php';
require_once __DIR__ . '/../includes/notes_utils.php';

$valeurDefaut = isset($argv[1]) && is_numeric($argv[1]) ? (float)$argv[1] : 0.0;
$forcer = in_array('--force', $argv, true);
$valeurDefaut = round(max(0, min(20, $valeurDefaut)), 2);

if ($valeurDefaut < 0 || $valeurDefaut > 20) {
    fwrite(STDERR, "La valeur doit être comprise entre 0 et 20.\n");
    exit(1);
}

// Étudiants avec leur filière et son type
$etudiants = $pdo->query('
    SELECT e.id AS etudiant_id, f.type AS filiere_type
    FROM etudiants e JOIN filieres f ON f.id = e.filiere_id
')->fetchAll();

$insert = $pdo->prepare('
    INSERT INTO notes (etudiant_id, module_id, semestre, valeur, `session`, notifie)
    VALUES (?, ?, ?, ?, "normale", 0)
    ' . ($forcer
        ? 'ON DUPLICATE KEY UPDATE valeur = VALUES(valeur), notifie = 0'
        : 'ON DUPLICATE KEY UPDATE valeur = valeur')
);

$nbCrees = 0;
$nbIgnored = 0;

foreach ($etudiants as $et) {
    $semestres = semestres_pour_type($et['filiere_type'] ?: 'DUT');

    $req = $pdo->prepare('SELECT id FROM modules WHERE filiere_id = (SELECT filiere_id FROM etudiants WHERE id = ?)');
    $req->execute([$et['etudiant_id']]);
    $modules = $req->fetchAll(PDO::FETCH_COLUMN);

    foreach ($modules as $moduleId) {
        foreach ($semestres as $semestre) {
            $insert->execute([$et['etudiant_id'], $moduleId, $semestre, $valeurDefaut]);
            if ($insert->rowCount() === 1) {
                $nbCrees++;
            } else {
                $nbIgnored++;
            }
        }
    }
}

printf(
    "Terminé : %d note(s) créée(s) à %s/20, %d déjà présente(s) conservée(s).%s\n",
    $nbCrees,
    number_format($valeurDefaut, 2),
    $nbIgnored,
    $forcer ? ' (mode --force : notes existantes écrasées)' : ''
);
