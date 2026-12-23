<?php
/**
 * notes/import.php — import massif de notes depuis un CSV.
 * Format attendu (séparateur « ; », avec ou sans ligne d'en-tête) :
 *   cne;semestre;module;session;valeur
 * Exemple :
 *   A101;S2;Programmation PHP;normale;14.5
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../send_mail.php';
exiger_role(['admin', 'enseignant']);
$u = utilisateur();

$rapport = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();

    if (!isset($_FILES['fichier']) || $_FILES['fichier']['error'] !== UPLOAD_ERR_OK) {
        $rapport[] = ['type' => 'erreur', 'texte' => 'Aucun fichier valide reçu.'];
    } else {
        $handle = fopen($_FILES['fichier']['tmp_name'], 'r');
        $ligne = 0; $ok = 0; $erreurs = 0;

        $findEtu = $pdo->prepare('SELECT e.id, e.email, e.prenom, e.filiere_id, f.type FROM etudiants e
                                  JOIN filieres f ON f.id = e.filiere_id WHERE e.cne = ? LIMIT 1');
        $findMod = $pdo->prepare('SELECT id FROM modules WHERE filiere_id = ? AND nom = ? LIMIT 1');
        $upsert  = $pdo->prepare('INSERT INTO notes (etudiant_id, module_id, semestre, valeur, `session`)
                                  VALUES (?, ?, ?, ?, ?)
                                  ON DUPLICATE KEY UPDATE valeur = VALUES(valeur), notifie = 0');

        $verifNotif = $pdo->prepare('SELECT notifie FROM notes
                                     WHERE etudiant_id = ? AND module_id = ? AND semestre = ? AND `session` = ?');

        while (($data = fgetcsv($handle, 0, ';')) !== false) {
            $ligne++;
            if (!isset($data[4])) continue;
            $cne = trim($data[0]);
            if (strtolower($cne) === 'cne') continue;   // ligne d'en-tête

            $semestre = strtoupper(trim($data[1]));
            $nomModule = trim($data[2]);
            $session = strtolower(trim($data[3])) === 'rattrapage' ? 'rattrapage' : 'normale';
            $valeur  = lire_note($data[4]);

            $findEtu->execute([$cne]);
            $etu = $findEtu->fetch();
            if (!$etu) { $erreurs++; $rapport[] = ['type'=>'erreur', 'texte'=>"Ligne $ligne : CNE « $cne » introuvable."]; continue; }

            $semestres = semestres_pour_type($etu['type']);
            if (!in_array($semestre, $semestres, true)) {
                $erreurs++; $rapport[] = ['type'=>'erreur', 'texte'=>"Ligne $ligne : semestre $semestre non valide pour cette filière."]; continue;
            }
            if ($valeur === null) {
                $erreurs++; $rapport[] = ['type'=>'erreur', 'texte'=>"Ligne $ligne : note hors 0–20."]; continue;
            }

            $findMod->execute([$etu['filiere_id'], $nomModule]);
            $module = $findMod->fetch();
            if (!$module) { $erreurs++; $rapport[] = ['type'=>'erreur', 'texte'=>"Ligne $ligne : module « $nomModule » introuvable."]; continue; }

            if (!est_admin()) {
                $verif = $pdo->prepare('SELECT COUNT(*) FROM modules WHERE id = ? AND enseignant_id = ?');
                $verif->execute([$module['id'], $u['id']]);
                if (!$verif->fetchColumn()) { $erreurs++; $rapport[] = ['type'=>'erreur', 'texte'=>"Ligne $ligne : module non autorisé."]; continue; }
            }

            $upsert->execute([$etu['id'], $module['id'], $semestre, $valeur, $session]);
            $verifNotif->execute([$etu['id'], $module['id'], $semestre, $session]);
            if (!$verifNotif->fetchColumn()) {
                $pdo->prepare('UPDATE notes SET notifie = 1
                               WHERE etudiant_id = ? AND module_id = ? AND semestre = ? AND `session` = ?')
                    ->execute([$etu['id'], $module['id'], $semestre, $session]);
                if (filter_var($etu['email'], FILTER_VALIDATE_EMAIL)) {
                    sendGradeNotification($etu['email'], $etu['prenom'], $nomModule, $valeur, $semestre);
                }
            }
            $ok++;
            auditer('import_note', 'notes', null, "Import ligne $ligne : $cne, $semestre, $nomModule, $valeur/20");
        }
        fclose($handle);
        $rapport[] = ['type' => 'succes', 'texte' => "$ok note(s) importée(s), $erreurs erreur(s)."];
    }
}

$titre = 'Importer des notes';
require __DIR__ . '/../includes/header.php';
?>
<h1>Importer des notes</h1>

<div class="carte">
  <h2>Format du fichier CSV</h2>
  <p class="aide">Séparateur : point-virgule <code>;</code>. Encodage : UTF-8. En-tête facultatif.</p>
  <pre class="aide">cne;semestre;module;session;valeur
A101;S2;Programmation PHP;normale;14.5</pre>
  <p class="aide">Les semestres autorisés dépendent du type de la filière : S1–S4 (DUT), S5–S6 (Bachelor).</p>
</div>

<form method="post" enctype="multipart/form-data" class="carte">
  <?= csrf_champ() ?>
  <label>Fichier CSV <input type="file" name="fichier" accept=".csv,text/csv" required></label>
  <button class="btn">Importer</button>
  <a class="btn gris" href="<?= url('notes/export.php') ?>">Exporter les notes</a>
</form>

<?php foreach ($rapport as $m): ?>
  <div class="alerte <?= e($m['type']) ?>"><?= e($m['texte']) ?></div>
<?php endforeach; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
