<?php
// notes/saisie.php — saisie, modification et suppression des notes d'un module
// - Admin : tous les modules. Enseignant : seulement les modules qui lui sont affectés.
// - Une case laissée vide = la note est supprimée.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../send_mail.php';
exiger_role(['admin', 'enseignant']);
$u = utilisateur();

// Modules accessibles
if (est_admin()) {
    $req = $pdo->query('SELECT m.id, m.nom, f.nom AS filiere, f.type AS filiere_type
                        FROM modules m JOIN filieres f ON f.id = m.filiere_id ORDER BY f.nom, m.nom');
} else {
    $req = $pdo->prepare('SELECT m.id, m.nom, f.nom AS filiere, f.type AS filiere_type
                          FROM modules m JOIN filieres f ON f.id = m.filiere_id
                          WHERE m.enseignant_id = ? ORDER BY f.nom, m.nom');
    $req->execute([$u['id']]);
}
$modules = $req->fetchAll();
$ids_autorises = array_column($modules, 'id');

$module_id = (int)($_GET['module'] ?? $_POST['module'] ?? 0);
$session   = ($_GET['session'] ?? $_POST['session'] ?? 'normale') === 'rattrapage' ? 'rattrapage' : 'normale';
$semestre  = $_GET['semestre'] ?? $_POST['semestre'] ?? 'S1';

$module = null;
$etudiants = [];
$semestres = tous_les_semestres();
if ($module_id) {
    // Vérification des droits : un enseignant ne peut pas toucher aux modules des autres
    if (!in_array($module_id, array_map('intval', $ids_autorises), true)) {
        http_response_code(403);
        die('Accès refusé à ce module.');
    }
    $req = $pdo->prepare('SELECT m.*, f.type AS filiere_type
                          FROM modules m JOIN filieres f ON f.id = m.filiere_id WHERE m.id = ?');
    $req->execute([$module_id]);
    $module = $req->fetch();

    // Semestres autorisés pour la filière de ce module (DUT : S1–S4, Bachelor : S5–S6)
    $semestres = semestres_pour_type($module['filiere_type'] ?? 'DUT');
    if (!in_array($semestre, $semestres, true)) $semestre = $semestres[0];

    // Étudiants de la filière du module + leur note éventuelle
    $req = $pdo->prepare(
        'SELECT e.id, e.cne, e.nom, e.prenom, e.email, n.valeur, n.notifie
         FROM etudiants e
         LEFT JOIN notes n ON n.etudiant_id = e.id AND n.module_id = ? AND n.semestre = ? AND n.`session` = ?
         WHERE e.filiere_id = ? ORDER BY e.nom, e.prenom'
    );
    $req->execute([$module_id, $semestre, $session, $module['filiere_id']]);
    $etudiants = $req->fetchAll();
}

// Enregistrement
if ($module && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $saisies = $_POST['note'] ?? [];          // tableau : [etudiant_id => valeur]
    $erreurs = 0; $enregistrees = 0; $supprimees = 0;

    $ids_etudiants = array_map('intval', array_column($etudiants, 'id'));
    $parId = array_column($etudiants, null, 'id');
    $verifNotif = $pdo->prepare('SELECT notifie FROM notes
                                 WHERE etudiant_id = ? AND module_id = ? AND semestre = ? AND `session` = ?');
    $ajout = $pdo->prepare('INSERT INTO notes (etudiant_id, module_id, semestre, valeur, `session`)
                            VALUES (?, ?, ?, ?, ?)
                            ON DUPLICATE KEY UPDATE valeur = VALUES(valeur), notifie = 0');
    $suppr = $pdo->prepare('DELETE FROM notes WHERE etudiant_id = ? AND module_id = ? AND semestre = ? AND `session` = ?');

    foreach ($saisies as $etu_id => $texte) {
        $etu_id = (int)$etu_id;
        if (!in_array($etu_id, $ids_etudiants, true)) continue;   // ignore les ids falsifiés

        if (trim($texte) === '') {                // vide : suppression
            $suppr->execute([$etu_id, $module_id, $semestre, $session]);
            if ($suppr->rowCount()) {
                $supprimees++;
                auditer('suppression_note', 'notes', null,
                    "Étudiant $etu_id, module $module_id, $semestre, session $session");
            }
            continue;
        }
        $valeur = lire_note($texte);              // null si hors 0–20 ou non numérique
        if ($valeur === null) { $erreurs++; continue; }
        $ajout->execute([$etu_id, $module_id, $semestre, $valeur, $session]);
        $enregistrees++;
        auditer('saisie_note', 'notes', null,
            "Étudiant $etu_id, module $module_id, $semestre, session $session, note $valeur/20");

        // Notification par email une seule fois par nouvelle note modifiée
        $verifNotif->execute([$etu_id, $module_id, $semestre, $session]);
        if (!$verifNotif->fetchColumn()) {
            $pdo->prepare('UPDATE notes SET notifie = 1
                           WHERE etudiant_id = ? AND module_id = ? AND semestre = ? AND `session` = ?')
                ->execute([$etu_id, $module_id, $semestre, $session]);
            $destinataire = $parId[$etu_id]['email'] ?? '';
            if (filter_var($destinataire, FILTER_VALIDATE_EMAIL)) {
                sendGradeNotification($destinataire, $parId[$etu_id]['prenom'] ?? '',
                                      $module['nom'], $valeur, $semestre);
            }
        }
    }
    if ($erreurs) message('erreur', "$erreurs note(s) refusée(s) : une note doit être comprise entre 0 et 20.");
    message('succes', "Notes enregistrées ($enregistrees) — supprimées : $supprimees.");
    rediriger("notes/saisie.php?module=$module_id&semestre=$semestre&session=$session");
}

$titre = 'Saisie des notes';
require __DIR__ . '/../includes/header.php';
?>
<h1>Saisie des notes</h1>

<form method="get" class="ligne-form">
  <select name="module" required>
    <option value="">— Choisir un module —</option>
    <?php foreach ($modules as $m): ?>
      <option value="<?= (int)$m['id'] ?>" <?= $module_id === (int)$m['id'] ? 'selected' : '' ?>>
        <?= e($m['filiere']) ?> — <?= e($m['nom']) ?>
      </option>
    <?php endforeach; ?>
  </select>
  <select name="session">
    <option value="normale"    <?= $session === 'normale' ? 'selected' : '' ?>>Session normale</option>
    <option value="rattrapage" <?= $session === 'rattrapage' ? 'selected' : '' ?>>Rattrapage</option>
  </select>
  <select name="semestre">
    <?php foreach ($semestres as $s): ?>
      <option value="<?= $s ?>" <?= $semestre === $s ? 'selected' : '' ?>><?= $s ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn">Afficher</button>
</form>

<?php if (!$modules): ?>
  <div class="alerte erreur">Aucun module ne vous est affecté.</div>
<?php elseif ($module): ?>
  <h2><?= e($module['nom']) ?> <small>(coef. <?= e($module['coefficient'] + 0) ?>)</small></h2>
  <form method="post" data-validate>
    <?= csrf_champ() ?>
    <input type="hidden" name="module" value="<?= $module_id ?>">
    <input type="hidden" name="session" value="<?= e($session) ?>">
    <input type="hidden" name="semestre" value="<?= e($semestre) ?>">
    <div class="tableau-scroll">
    <table>
      <thead><tr><th>CNE</th><th>Nom</th><th>Prénom</th><th>Note /20</th></tr></thead>
      <tbody>
      <?php foreach ($etudiants as $et): ?>
        <tr>
          <td><?= e($et['cne']) ?></td>
          <td><?= e($et['nom']) ?></td>
          <td><?= e($et['prenom']) ?></td>
          <td><input type="number" class="champ-note" name="note[<?= (int)$et['id'] ?>]"
                     min="0" max="20" step="0.01"
                     value="<?= $et['valeur'] !== null ? e($et['valeur'] + 0) : '' ?>"></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$etudiants): ?><tr><td colspan="4">Aucun étudiant dans cette filière.</td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
    <?php if ($etudiants): ?><button class="btn">Enregistrer les notes</button><?php endif; ?>
  </form>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
