<?php
// absences/saisie.php — saisie des absences et retards par module, semestre et date
require_once __DIR__ . '/../includes/auth.php';
exiger_role(['admin', 'enseignant']);
$u = utilisateur();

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

$module_id = (int)($_GET['module'] ?? $_POST['module'] ?? 0);
$semestres = tous_les_semestres();
$semestre = $_GET['semestre'] ?? $_POST['semestre'] ?? 'S1';
$date = $_GET['date'] ?? $_POST['date'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = date('Y-m-d');

$module = null; $etudiants = []; $existantes = [];
if ($module_id) {
    $autorises = array_map('intval', array_column($modules, 'id'));
    if (!in_array($module_id, $autorises, true)) { http_response_code(403); die('Accès refusé à ce module.'); }
    $req = $pdo->prepare('SELECT m.*, f.type AS filiere_type
                          FROM modules m JOIN filieres f ON f.id = m.filiere_id WHERE m.id = ?');
    $req->execute([$module_id]);
    $module = $req->fetch();
    $semestres = semestres_pour_type($module['filiere_type'] ?? 'DUT');
    if (!in_array($semestre, $semestres, true)) $semestre = $semestres[0];

    $req = $pdo->prepare('SELECT id, cne, nom, prenom FROM etudiants WHERE filiere_id = ? ORDER BY nom, prenom');
    $req->execute([$module['filiere_id']]);
    $etudiants = $req->fetchAll();

    $req = $pdo->prepare('SELECT etudiant_id, type, motif FROM absences
                          WHERE module_id = ? AND semestre = ? AND date_absence = ?');
    $req->execute([$module_id, $semestre, $date]);
    foreach ($req->fetchAll() as $a) $existantes[(int)$a['etudiant_id']] = $a;
}

if ($module && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $ids = array_map('intval', array_column($etudiants, 'id'));
    $pdo->prepare('DELETE FROM absences WHERE module_id = ? AND semestre = ? AND date_absence = ?')
        ->execute([$module_id, $semestre, $date]);

    $insert = $pdo->prepare('INSERT INTO absences (etudiant_id, module_id, semestre, date_absence, type, motif, enseignant_id)
                             VALUES (?, ?, ?, ?, ?, ?, ?)');
    $nb = 0;
    foreach ($_POST['etat'] ?? [] as $etuId => $etat) {
        $etuId = (int)$etuId;
        if (!in_array($etuId, $ids, true)) continue;
        if ($etat === 'absence' || $etat === 'retard') {
            $insert->execute([$etuId, $module_id, $semestre, $date, $etat,
                              trim($_POST['motif'][$etuId] ?? '') ?: null, $u['id']]);
            $nb++;
        }
    }
    auditer('saisie_absence', 'absences', null, "Module $module_id, $semestre, $date : $nb cas");
    message('succes', "$nb absence(s)/retard(s) enregistré(s).");
    rediriger("absences/saisie.php?module=$module_id&semestre=$semestre&date=$date");
}

$titre = 'Saisir les absences';
require __DIR__ . '/../includes/header.php';
?>
<h1>Absences et retards</h1>

<form method="get" class="ligne-form">
  <select name="module" required>
    <option value="">— Choisir un module —</option>
    <?php foreach ($modules as $m): ?>
      <option value="<?= (int)$m['id'] ?>" <?= $module_id === (int)$m['id'] ? 'selected' : '' ?>>
        <?= e($m['filiere']) ?> — <?= e($m['nom']) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="semestre">
    <?php foreach ($semestres as $s): ?><option value="<?= $s ?>" <?= $semestre === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
  </select>
  <input type="date" name="date" value="<?= e($date) ?>" required>
  <button class="btn">Afficher</button>
</form>

<?php if (!$modules): ?><div class="alerte erreur">Aucun module ne vous est affecté.</div>
<?php elseif ($module): ?>
  <h2><?= e($module['nom']) ?> — <?= e($semestre) ?> — <?= e(date('d/m/Y', strtotime($date))) ?></h2>
  <form method="post">
    <?= csrf_champ() ?>
    <input type="hidden" name="module" value="<?= $module_id ?>">
    <input type="hidden" name="semestre" value="<?= e($semestre) ?>">
    <input type="hidden" name="date" value="<?= e($date) ?>">
    <div class="tableau-scroll"><table>
      <thead><tr><th>CNE</th><th>Nom</th><th>Prénom</th><th>État</th><th>Motif</th></tr></thead>
      <tbody>
      <?php foreach ($etudiants as $et): $cur = $existantes[(int)$et['id']] ?? null; ?>
        <tr>
          <td><?= e($et['cne']) ?></td><td><?= e($et['nom']) ?></td><td><?= e($et['prenom']) ?></td>
          <td><select name="etat[<?= (int)$et['id'] ?>]">
                <option value="">Présent</option>
                <option value="absence" <?= $cur && $cur['type'] === 'absence' ? 'selected' : '' ?>>Absent</option>
                <option value="retard"  <?= $cur && $cur['type'] === 'retard'  ? 'selected' : '' ?>>Retard</option>
              </select></td>
          <td><input type="text" name="motif[<?= (int)$et['id'] ?>]" maxlength="255" value="<?= e($cur['motif'] ?? '') ?>"></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$etudiants): ?><tr><td colspan="5">Aucun étudiant dans cette filière.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
    <button class="btn">Enregistrer</button>
    <a class="btn gris" href="<?= url('absences/liste.php') ?>">Voir les absences</a>
  </form>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
