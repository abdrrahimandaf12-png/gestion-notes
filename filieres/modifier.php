<?php
// filieres/modifier.php
require_once __DIR__ . '/../includes/auth.php';
exiger_role(['admin']);

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$req = $pdo->prepare('SELECT * FROM filieres WHERE id = ?');
$req->execute([$id]);
$filiere = $req->fetch();
if (!$filiere) { message('erreur', 'Filière introuvable.'); rediriger('filieres/liste.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $nom = trim($_POST['nom'] ?? '');
    $type = ($_POST['type'] ?? 'DUT') === 'BACHELOR' ? 'BACHELOR' : 'DUT';
    if ($nom === '') {
        message('erreur', 'Le nom est obligatoire.');
    } else {
        try {
            $pdo->prepare('UPDATE filieres SET nom = ?, type = ? WHERE id = ?')->execute([$nom, $type, $id]);
            message('succes', 'Filière modifiée.');
            rediriger('filieres/liste.php');
        } catch (PDOException $e) {
            message('erreur', 'Ce nom existe déjà.');
        }
    }
    $filiere['nom'] = $nom;
    $filiere['type'] = $type;
}

$titre = 'Modifier une filière';
require __DIR__ . '/../includes/header.php';
?>
<h1>Modifier la filière</h1>
<form method="post" class="carte">
  <?= csrf_champ() ?><input type="hidden" name="id" value="<?= $id ?>">
  <label>Nom <input type="text" name="nom" maxlength="100" required value="<?= e($filiere['nom']) ?>"></label>
  <label>Type
    <select name="type">
      <option value="DUT" <?= $filiere['type'] === 'DUT' ? 'selected' : '' ?>>DUT — semestres S1 à S4</option>
      <option value="BACHELOR" <?= $filiere['type'] === 'BACHELOR' ? 'selected' : '' ?>>Bachelor — semestres S5 et S6</option>
    </select>
  </label>
  <button class="btn">Enregistrer</button>
  <a class="btn gris" href="liste.php">Annuler</a>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
