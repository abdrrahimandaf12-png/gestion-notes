<?php
// absences/liste.php — consultation des absences et retards
require_once __DIR__ . '/../includes/auth.php';
exiger_connexion();
$u = utilisateur();

$where = []; $params = [];
if ($u['role'] === 'etudiant') { $where[] = 'a.etudiant_id = ?'; $params[] = $u['etudiant_id']; }
elseif (!est_admin()) { $where[] = 'm.enseignant_id = ?'; $params[] = $u['id']; }

$filiere = (int)($_GET['filiere'] ?? 0);
$module  = (int)($_GET['module'] ?? 0);
$type    = $_GET['type'] ?? '';
$semestre = $_GET['semestre'] ?? '';
if ($filiere) { $where[] = 'e.filiere_id = ?'; $params[] = $filiere; }
if ($module)  { $where[] = 'a.module_id = ?'; $params[] = $module; }
if ($type === 'absence' || $type === 'retard') { $where[] = 'a.type = ?'; $params[] = $type; }
if (in_array($semestre, tous_les_semestres(), true)) { $where[] = 'a.semestre = ?'; $params[] = $semestre; }
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$req = $pdo->prepare("SELECT a.*, e.cne, e.nom, e.prenom, f.nom AS filiere, m.nom AS module, u.nom AS saisi_par
                      FROM absences a
                      JOIN etudiants e ON e.id = a.etudiant_id
                      JOIN filieres f ON f.id = e.filiere_id
                      JOIN modules m ON m.id = a.module_id
                      LEFT JOIN utilisateurs u ON u.id = a.enseignant_id
                      $sqlWhere
                      ORDER BY a.date_absence DESC, e.nom, e.prenom");
$req->execute($params);
$absences = $req->fetchAll();

$filieres = $pdo->query('SELECT id, nom FROM filieres ORDER BY nom')->fetchAll();
$modules  = $pdo->query('SELECT id, nom FROM modules ORDER BY nom')->fetchAll();

$titre = 'Absences et retards';
require __DIR__ . '/../includes/header.php';
?>
<h1>Absences et retards</h1>

<form method="get" class="ligne-form">
  <?php if ($u['role'] !== 'etudiant'): ?>
  <select name="filiere"><option value="">Toutes les filières</option>
    <?php foreach ($filieres as $f): ?><option value="<?= (int)$f['id'] ?>" <?= $filiere === (int)$f['id'] ? 'selected' : '' ?>><?= e($f['nom']) ?></option><?php endforeach; ?>
  </select>
  <?php endif; ?>
  <select name="module"><option value="">Tous les modules</option>
    <?php foreach ($modules as $m): ?><option value="<?= (int)$m['id'] ?>" <?= $module === (int)$m['id'] ? 'selected' : '' ?>><?= e($m['nom']) ?></option><?php endforeach; ?>
  </select>
  <select name="semestre"><option value="">Tous les semestres</option>
    <?php foreach (tous_les_semestres() as $s): ?><option value="<?= $s ?>" <?= $semestre === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
  </select>
  <select name="type"><option value="">Absences et retards</option>
    <option value="absence" <?= $type === 'absence' ? 'selected' : '' ?>>Absences</option>
    <option value="retard"  <?= $type === 'retard'  ? 'selected' : '' ?>>Retards</option>
  </select>
  <button class="btn">Filtrer</button>
</form>

<div class="tableau-scroll"><table>
  <thead><tr><th>Date</th><th>Étudiant</th><th>Filière</th><th>Module</th><th>Semestre</th><th>Type</th><th>Motif</th></tr></thead>
  <tbody>
  <?php foreach ($absences as $a): ?>
    <tr>
      <td><?= e(date('d/m/Y', strtotime($a['date_absence']))) ?></td>
      <td><?= e($a['nom'] . ' ' . $a['prenom']) ?> <small>(<?= e($a['cne']) ?>)</small></td>
      <td><?= e($a['filiere']) ?></td><td><?= e($a['module']) ?></td>
      <td><?= e($a['semestre']) ?></td>
      <td><span class="badge <?= $a['type'] === 'absence' ? 'ko' : 'orange' ?>"><?= $a['type'] === 'absence' ? 'Absent' : 'Retard' ?></span></td>
      <td><?= e($a['motif'] ?? '') ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$absences): ?><tr><td colspan="7">Aucune absence enregistrée.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<p class="aide"><?= count($absences) ?> enregistrement(s).</p>
<?php if ($u['role'] !== 'etudiant'): ?>
<p class="actions"><a class="btn" href="<?= url('absences/saisie.php') ?>">Saisir des absences</a></p>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
