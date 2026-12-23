<?php
// modules/modifier.php
require_once __DIR__ . '/../includes/auth.php';
exiger_role(['admin']);

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$req = $pdo->prepare('SELECT * FROM modules WHERE id = ?');
$req->execute([$id]);
$module = $req->fetch();
if (!$module) { message('erreur', 'Module introuvable.'); rediriger('modules/liste.php'); }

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
        $pdo->prepare('UPDATE modules SET nom = ?, coefficient = ?, filiere_id = ?, enseignant_id = ? WHERE id = ?')
            ->execute([$nom, $coef, $fil, $ens, $id]);
        message('succes', 'Module modifié.');
        rediriger('modules/liste.php');
    }
    $module = array_merge($module, ['nom' => $nom, 'coefficient' => $coef, 'filiere_id' => $fil, 'enseignant_id' => $ens]);
}

$titre = 'Modifier un module';
require __DIR__ . '/../includes/header.php';
?>
<h1>Modifier le module</h1>
<form method="post" class="carte">
  <?= csrf_champ() ?><input type="hidden" name="id" value="<?= $id ?>">
  <label>Nom <input type="text" name="nom" maxlength="100" required value="<?= e($module['nom']) ?>"></label>
  <label>Coefficient <input type="number" name="coefficient" min="0.5" max="99" step="0.5" required value="<?= e($module['coefficient'] + 0) ?>"></label>
  <label>Filière
    <select name="filiere_id">
      <?php foreach ($filieres as $f): ?>
        <option value="<?= (int)$f['id'] ?>" <?= (int)$module['filiere_id'] === (int)$f['id'] ? 'selected' : '' ?>><?= e($f['nom']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Enseignant
    <select name="enseignant_id">
      <option value="0">— Aucun —</option>
      <?php foreach ($enseignants as $en): ?>
        <option value="<?= (int)$en['id'] ?>" <?= (int)$module['enseignant_id'] === (int)$en['id'] ? 'selected' : '' ?>><?= e($en['nom']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <button class="btn">Enregistrer</button>
  <a class="btn gris" href="liste.php">Annuler</a>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
