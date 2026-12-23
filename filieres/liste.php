<?php
// filieres/liste.php — liste + ajout d'une filière (admin)
require_once __DIR__ . '/../includes/auth.php';
exiger_role(['admin']);

// Ajout
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $nom = trim($_POST['nom'] ?? '');
    $type = ($_POST['type'] ?? 'DUT') === 'BACHELOR' ? 'BACHELOR' : 'DUT';
    if ($nom === '') {
        message('erreur', 'Le nom de la filière est obligatoire.');
    } else {
        try {
            $pdo->prepare('INSERT INTO filieres (nom, type) VALUES (?, ?)')->execute([$nom, $type]);
            message('succes', 'Filière ajoutée.');
        } catch (PDOException $e) {
            message('erreur', 'Cette filière existe déjà.');
        }
    }
    rediriger('filieres/liste.php');
}

$filieres = $pdo->query(
    'SELECT f.*, (SELECT COUNT(*) FROM etudiants WHERE filiere_id = f.id) AS nb_etudiants,
                 (SELECT COUNT(*) FROM modules   WHERE filiere_id = f.id) AS nb_modules
     FROM filieres f ORDER BY f.nom'
)->fetchAll();

$titre = 'Filières';
require __DIR__ . '/../includes/header.php';
?>
<h1>Filières</h1>

<form method="post" class="ligne-form">
  <?= csrf_champ() ?>
  <input type="text" name="nom" placeholder="Nouvelle filière" maxlength="100" required>
  <select name="type">
    <option value="DUT">DUT (S1–S4)</option>
    <option value="BACHELOR">Bachelor (S5–S6)</option>
  </select>
  <button class="btn">Ajouter</button>
</form>

<table>
  <thead><tr><th>Nom</th><th>Type</th><th>Étudiants</th><th>Modules</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach ($filieres as $f): ?>
    <tr>
      <td><?= e($f['nom']) ?></td>
      <td><?= $f['type'] === 'BACHELOR' ? 'Bachelor' : 'DUT' ?></td>
      <td><?= (int)$f['nb_etudiants'] ?></td>
      <td><?= (int)$f['nb_modules'] ?></td>
      <td class="actions">
        <a class="btn petit" href="modifier.php?id=<?= (int)$f['id'] ?>">Modifier</a>
        <form method="post" action="supprimer.php" data-confirm="Supprimer cette filière et ses modules ?">
          <?= csrf_champ() ?><input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
          <button class="btn petit danger">Supprimer</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$filieres): ?><tr><td colspan="5">Aucune filière.</td></tr><?php endif; ?>
  </tbody>
</table>
<?php require __DIR__ . '/../includes/footer.php'; ?>
