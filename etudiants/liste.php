<?php
// etudiants/liste.php — liste avec recherche (nom/prénom/CNE) et filtre par filière
// Accessible à l'admin et à l'enseignant (lecture seule pour l'enseignant).
require_once __DIR__ . '/../includes/auth.php';
exiger_role(['admin', 'enseignant']);

$q      = trim($_GET['q'] ?? '');
$filtre = (int)($_GET['filiere'] ?? 0);

$sql = 'SELECT e.*, f.nom AS filiere FROM etudiants e JOIN filieres f ON f.id = e.filiere_id WHERE 1=1';
$params = [];
if ($q !== '') {
    $sql .= ' AND (e.nom LIKE ? OR e.prenom LIKE ? OR e.cne LIKE ?)';
    $params = ["%$q%", "%$q%", "%$q%"];
}
if ($filtre) { $sql .= ' AND e.filiere_id = ?'; $params[] = $filtre; }
$req = $pdo->prepare($sql . ' ORDER BY e.nom, e.prenom');
$req->execute($params);
$etudiants = $req->fetchAll();

$filieres = $pdo->query('SELECT id, nom FROM filieres ORDER BY nom')->fetchAll();

$titre = 'Étudiants';
require __DIR__ . '/../includes/header.php';
?>
<h1>Étudiants <span class="compteur"><?= count($etudiants) ?></span></h1>

<form method="get" class="ligne-form">
  <input type="search" name="q" placeholder="Rechercher (nom, prénom, CNE)" value="<?= e($q) ?>">
  <select name="filiere">
    <option value="0">Toutes les filières</option>
    <?php foreach ($filieres as $f): ?>
      <option value="<?= (int)$f['id'] ?>" <?= $filtre === (int)$f['id'] ? 'selected' : '' ?>><?= e($f['nom']) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn">Rechercher</button>
  <?php if (est_admin()): ?><a class="btn vert" href="ajouter.php">+ Ajouter</a><?php endif; ?>
</form>

<div class="tableau-scroll">
<table>
  <thead><tr><th>CNE</th><th>Nom</th><th>Prénom</th><th>Filière</th><th>Email</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach ($etudiants as $et): ?>
    <tr>
      <td><?= e($et['cne']) ?></td>
      <td><?= e($et['nom']) ?></td>
      <td><?= e($et['prenom']) ?></td>
      <td><?= e($et['filiere']) ?></td>
      <td><?= e($et['email']) ?></td>
      <td class="actions">
        <a class="btn petit gris" href="<?= url('releve.php?id=' . (int)$et['id']) ?>">Relevé</a>
        <?php if (est_admin()): ?>
          <a class="btn petit" href="modifier.php?id=<?= (int)$et['id'] ?>">Modifier</a>
          <form method="post" action="supprimer.php" data-confirm="Supprimer cet étudiant et toutes ses notes ?">
            <?= csrf_champ() ?><input type="hidden" name="id" value="<?= (int)$et['id'] ?>">
            <button class="btn petit danger">Supprimer</button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$etudiants): ?><tr><td colspan="6">Aucun étudiant trouvé.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
