<?php
// utilisateurs/liste.php — gestion des comptes (admin) : ajout, réinitialisation du mot de passe, suppression
require_once __DIR__ . '/../includes/auth.php';
exiger_role(['admin']);

$etudiants_liste = $pdo->query('SELECT id, cne, nom, prenom FROM etudiants ORDER BY nom, prenom')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $action = $_POST['action'] ?? '';

    if ($action === 'ajouter') {
        $nom   = trim($_POST['nom'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $mdp   = $_POST['mot_de_passe'] ?? '';
        $role  = $_POST['role'] ?? '';
        $etu   = (int)($_POST['etudiant_id'] ?? 0) ?: null;

        if ($nom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($mdp) < 6
            || !in_array($role, ['admin', 'enseignant', 'etudiant'], true)) {
            message('erreur', 'Nom, email valide, rôle et mot de passe (6 caractères min.) sont obligatoires.');
        } elseif ($role === 'etudiant' && !$etu) {
            message('erreur', 'Un compte étudiant doit être lié à une fiche étudiant.');
        } else {
            try {
                $pdo->prepare('INSERT INTO utilisateurs (nom, email, mot_de_passe, role, etudiant_id) VALUES (?, ?, ?, ?, ?)')
                    ->execute([$nom, $email, password_hash($mdp, PASSWORD_DEFAULT), $role, $role === 'etudiant' ? $etu : null]);
                message('succes', 'Compte créé.');
            } catch (PDOException $e) {
                message('erreur', 'Cet email est déjà utilisé.');
            }
        }
    } elseif ($action === 'reinitialiser') {
        $mdp = $_POST['mot_de_passe'] ?? '';
        if (strlen($mdp) < 6) {
            message('erreur', 'Mot de passe : 6 caractères minimum.');
        } else {
            $pdo->prepare('UPDATE utilisateurs SET mot_de_passe = ?, session_version = session_version + 1
                           WHERE id = ?')
                ->execute([password_hash($mdp, PASSWORD_DEFAULT), (int)($_POST['id'] ?? 0)]);
            message('succes', 'Mot de passe réinitialisé. La session de cet utilisateur a été fermée.');
        }
    }
    rediriger('utilisateurs/liste.php');
}

$utilisateurs = $pdo->query('SELECT * FROM utilisateurs ORDER BY role, nom')->fetchAll();

$titre = 'Utilisateurs';
require __DIR__ . '/../includes/header.php';
?>
<h1>Utilisateurs</h1>

<form method="post" class="ligne-form">
  <?= csrf_champ() ?><input type="hidden" name="action" value="ajouter">
  <input type="text" name="nom" placeholder="Nom complet" maxlength="100" required>
  <input type="email" name="email" placeholder="Email" maxlength="100" required>
  <input type="password" name="mot_de_passe" placeholder="Mot de passe" minlength="6" required>
  <select name="role">
    <option value="enseignant">Enseignant</option>
    <option value="admin">Administrateur</option>
    <option value="etudiant">Étudiant</option>
  </select>
  <select name="etudiant_id" title="Seulement pour un compte étudiant">
    <option value="0">— Fiche étudiant —</option>
    <?php foreach ($etudiants_liste as $et): ?>
      <option value="<?= (int)$et['id'] ?>"><?= e($et['cne'] . ' - ' . $et['nom'] . ' ' . $et['prenom']) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn">Créer le compte</button>
</form>

<div class="tableau-scroll">
<table>
  <thead><tr><th>Nom</th><th>Email</th><th>Rôle</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach ($utilisateurs as $us): ?>
    <tr>
      <td><?= e($us['nom']) ?></td>
      <td><?= e($us['email']) ?></td>
      <td><?= e($us['role']) ?></td>
      <td class="actions">
        <form method="post" class="inline">
          <?= csrf_champ() ?><input type="hidden" name="action" value="reinitialiser">
          <input type="hidden" name="id" value="<?= (int)$us['id'] ?>">
          <input type="password" name="mot_de_passe" placeholder="Nouveau mdp" minlength="6" required>
          <button class="btn petit">Réinitialiser</button>
        </form>
        <?php if ((int)$us['id'] !== (int)utilisateur()['id']): ?>
          <form method="post" action="deconnexion.php" data-confirm="Fermer la session de cet utilisateur ?">
            <?= csrf_champ() ?><input type="hidden" name="id" value="<?= (int)$us['id'] ?>">
            <button class="btn petit gris">Déconnecter</button>
          </form>
          <form method="post" action="supprimer.php" data-confirm="Supprimer ce compte ?">
            <?= csrf_champ() ?><input type="hidden" name="id" value="<?= (int)$us['id'] ?>">
            <button class="btn petit danger">Supprimer</button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
