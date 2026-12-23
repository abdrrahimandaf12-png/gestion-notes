<?php
// etudiants/_formulaire.php — formulaire partagé par ajouter.php et modifier.php
// Variables attendues : $etudiant (tableau), $filieres, $erreurs
?>
<?php foreach ($erreurs as $err): ?><div class="alerte erreur"><?= e($err) ?></div><?php endforeach; ?>
<form method="post" class="carte" data-validate>
  <?= csrf_champ() ?>
  <input type="hidden" name="id" value="<?= (int)($etudiant['id'] ?? 0) ?>">
  <label>CNE <input type="text" name="cne" maxlength="20" required value="<?= e($etudiant['cne'] ?? '') ?>"></label>
  <label>Nom <input type="text" name="nom" maxlength="50" required value="<?= e($etudiant['nom'] ?? '') ?>"></label>
  <label>Prénom <input type="text" name="prenom" maxlength="50" required value="<?= e($etudiant['prenom'] ?? '') ?>"></label>
  <label>Date de naissance <input type="date" name="date_naissance" value="<?= e($etudiant['date_naissance'] ?? '') ?>"></label>
  <label>Email <input type="email" name="email" maxlength="100" value="<?= e($etudiant['email'] ?? '') ?>"></label>
  <label>Filière
    <select name="filiere_id" required>
      <option value="">— Choisir —</option>
      <?php foreach ($filieres as $f): ?>
        <option value="<?= (int)$f['id'] ?>" <?= (int)($etudiant['filiere_id'] ?? 0) === (int)$f['id'] ? 'selected' : '' ?>><?= e($f['nom']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <button class="btn">Enregistrer</button>
  <a class="btn gris" href="liste.php">Annuler</a>
</form>
