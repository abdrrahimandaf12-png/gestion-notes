<?php
// modules/liste.php — liste + ajout d'un module (admin)
require_once __DIR__ . '/../includes/auth.php';
exiger_role(['admin']);

$filieres    = $pdo->query('SELECT id, nom FROM filieres ORDER BY nom')->fetchAll();
$enseignants = $pdo->query("SELECT id, nom FROM utilisateurs WHERE role = 'enseignant' ORDER BY nom")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $nom  = trim($_POST['nom'] ?? '');
    $coef = str_replace(',', '.', trim($_POST['coefficient'] ?? ''));
    $fil  = (int)($_POST['filiere_id'] ?? 0);
    $ens  = (int)($_POST['enseignant_id'] ?? 0) ?: null;

    if ($nom === '' || !is_numeric($coef) || $coef <= 0 || $coef > 99 || !$fil) {
        message('erreur', 'Nom, coefficient (> 0) et filière sont obligatoires.');
    } else {
        $pdo->prepare('INSERT INTO modules (nom, coefficient, filiere_id, enseignant_id) VALUES (?, ?, ?, ?)')
            ->execute([$nom, $coef, $fil, $ens]);
        message('succes', 'Module ajouté.');
    }
    rediriger('modules/liste.php');
}

// Filtre par filière
$filtre = (int)($_GET['filiere'] ?? 0);
$sql = 'SELECT m.*, f.nom AS filiere, u.nom AS enseignant
        FROM modules m JOIN filieres f ON f.id = m.filiere_id
        LEFT JOIN utilisateurs u ON u.id = m.enseignant_id';
$params = [];
if ($filtre) { $sql .= ' WHERE m.filiere_id = ?'; $params[] = $filtre; }
$req = $pdo->prepare($sql . ' ORDER BY f.nom, m.nom');
$req->execute($params);
$modules = $req->fetchAll();

$titre = 'Modules';
require __DIR__ . '/../includes/header.php';
?>
<h1>Modules</h1>

<?php if (!$filieres): ?>
  <div class="alerte erreur">Créez d'abord une filière.</div>
<?php else: ?>
<form method="post" class="ligne-form">
  <?= csrf_champ() ?>
  <input type="text" name="nom" placeholder="Nom du module" maxlength="100" required>
  <input type="number" name="coefficient" placeholder="Coef." min="0.5" max="99" step="0.5" value="1" required>
  <select name="filiere_id" required>
    <?php foreach ($filieres as $f): ?><option value="<?= (int)$f['id'] ?>"><?= e($f['nom']) ?></option><?php endforeach; ?>
  </select>
  <select name="enseignant_id">
    <option value="0">— Enseignant —</option>
    <?php foreach ($enseignants as $en): ?><option value="<?= (int)$en['id'] ?>"><?= e($en['nom']) ?></option><?php endforeach; ?>
  </select>
  <button class="btn">Ajouter</button>
</form>
<?php endif; ?>

<form method="get" class="ligne-form">
  <select name="filiere" onchange="this.form.submit()">
    <option value="0">Toutes les filières</option>
    <?php foreach ($filieres as $f): ?>
      <option value="<?= (int)$f['id'] ?>" <?= $filtre === (int)$f['id'] ? 'selected' : '' ?>><?= e($f['nom']) ?></option>
    <?php endforeach; ?>
  </select>
</form>

<table>
  <thead><tr><th>Module</th><th>Coef.</th><th>Filière</th><th>Enseignant</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach ($modules as $m): ?>
    <tr>
      <td><?= e($m['nom']) ?></td>
      <td><?= e($m['coefficient'] + 0) ?></td>
      <td><?= e($m['filiere']) ?></td>
      <td><?= e($m['enseignant'] ?? '—') ?></td>
      <td class="actions">
        <a class="btn petit" href="modifier.php?id=<?= (int)$m['id'] ?>">Modifier</a>
        <form method="post" action="supprimer.php" data-confirm="Supprimer ce module et ses notes ?">
          <?= csrf_champ() ?><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
          <button class="btn petit danger">Supprimer</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$modules): ?><tr><td colspan="5">Aucun module.</td></tr><?php endif; ?>
  </tbody>
</table>
<?php require __DIR__ . '/../includes/footer.php'; ?>
