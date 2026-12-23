<?php
// profil.php — modification du profil et du mot de passe
require_once __DIR__ . '/includes/auth.php';
exiger_connexion();
$u = utilisateur();

$erreur = '';
$succes = '';
$nomActuel = $u['nom'] ?? '';
$emailActuel = $u['email'] ?? ''; // complété ci-dessous avec les valeurs en BDD

// Récupération des infos à jour depuis la BDD
$req = $pdo->prepare('SELECT nom, email, role, mot_de_passe, session_version FROM utilisateurs WHERE id = ?');
$req->execute([$u['id']]);
$userDb = $req->fetch();

if ($userDb) {
    $nomActuel = $userDb['nom'] ?? $nomActuel;
    $emailActuel = $userDb['email'] ?? $emailActuel;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $action = $_POST['action'] ?? '';

    if ($action === 'changer_mot_de_passe') {
        $mdpActuel = $_POST['mot_de_passe_actuel'] ?? '';
        $mdp1 = $_POST['mot_de_passe'] ?? '';
        $mdp2 = $_POST['mot_de_passe_confirm'] ?? '';

        if (!password_verify($mdpActuel, $userDb['mot_de_passe'])) {
            $erreur = 'Le mot de passe actuel est incorrect.';
        } elseif (strlen($mdp1) < 6) {
            $erreur = 'Le nouveau mot de passe doit contenir au moins 6 caractères.';
        } elseif ($mdp1 !== $mdp2) {
            $erreur = 'Les deux mots de passe ne correspondent pas.';
        } else {
            $nouvelleVersion = (int)($userDb['session_version'] ?? 0) + 1;
            $pdo->prepare('UPDATE utilisateurs SET mot_de_passe = ?, session_version = ? WHERE id = ?')
                ->execute([password_hash($mdp1, PASSWORD_DEFAULT), $nouvelleVersion, $u['id']]);
            // On garde la session courante valide ; les autres sessions du compte sont fermées
            $_SESSION['utilisateur']['session_version'] = $nouvelleVersion;
            $userDb['session_version'] = $nouvelleVersion;
            auditer('changement_mot_de_passe', 'utilisateurs', (int)$u['id'], 'L utilisateur a modifié son propre mot de passe');
            $succes = 'Votre mot de passe a été modifié avec succès.';
        }
    } elseif ($action === 'modifier_profil') {
        $nouveauNom = trim($_POST['nom'] ?? '');
        $nouveauEmail = trim($_POST['email'] ?? '');

        if ($nouveauNom === '' || $nouveauEmail === '') {
            $erreur = 'Le nom et l email sont obligatoires.';
        } elseif (!filter_var($nouveauEmail, FILTER_VALIDATE_EMAIL)) {
            $erreur = 'Adresse email invalide.';
        } else {
            // Vérifier que l email n est pas déjà pris par un autre utilisateur
            $verif = $pdo->prepare('SELECT id FROM utilisateurs WHERE email = ? AND id <> ?');
            $verif->execute([$nouveauEmail, $u['id']]);
            if ($verif->fetch()) {
                $erreur = 'Cette adresse email est déjà utilisée par un autre compte.';
            } else {
                $pdo->prepare('UPDATE utilisateurs SET nom = ?, email = ? WHERE id = ?')
                    ->execute([$nouveauNom, $nouveauEmail, $u['id']]);
                auditer('modification_profil', 'utilisateurs', (int)$u['id'], "Nom: $nouveauNom, Email: $nouveauEmail");
                $_SESSION['utilisateur']['nom'] = $nouveauNom;
                $_SESSION['utilisateur']['email'] = $nouveauEmail;
                $succes = 'Votre profil a été mis à jour.';
                $nomActuel = $nouveauNom;
                $emailActuel = $nouveauEmail;
                $userDb['nom'] = $nouveauNom;
                $userDb['email'] = $nouveauEmail;
            }
        }
    }
}

$titre = 'Mon profil';
require __DIR__ . '/includes/header.php';
?>
<h1>Mon profil</h1>

<div class="cartes" style="max-width: 560px; margin: 0 auto 28px;">
  <div class="stat">
    <span class="pastille"><?= icone('utilisateur') ?></span>
    <div>
      <strong><?= e($nomActuel) ?></strong><br>
      <span class="libelle"><?= e(ucfirst($userDb['role'] ?? $u['role'])) ?></span>
    </div>
  </div>
  <div class="stat">
    <span class="pastille"><?= icone('courrier') ?></span>
    <div>
      <strong><?= e($userDb['email']) ?></strong><br>
      <span class="libelle">Adresse e-mail</span>
    </div>
  </div>
</div>

<div class="carte">
  <h2>Modifier mes informations</h2>
  <form method="post" data-validate>
    <?= csrf_champ() ?>
    <input type="hidden" name="action" value="modifier_profil">
    <label>Nom complet
      <input type="text" name="nom" required value="<?= e($nomActuel) ?>">
    </label>
    <label>Adresse e-mail
      <input type="email" name="email" required value="<?= e($userDb['email']) ?>">
    </label>
    <button class="btn" type="submit">Enregistrer les modifications</button>
  </form>
</div>

<div class="carte" style="margin-top: 22px;">
  <h2>Changer mon mot de passe</h2>
  <?php if ($erreur): ?><div class="alerte erreur"><?= e($erreur) ?></div><?php endif; ?>
  <?php if ($succes): ?><div class="alerte succes"><?= e($succes) ?></div><?php endif; ?>
  <?php afficher_messages(); ?>
  <form method="post" data-validate>
    <?= csrf_champ() ?>
    <input type="hidden" name="action" value="changer_mot_de_passe">
    <label>Mot de passe actuel
      <input type="password" name="mot_de_passe_actuel" required autocomplete="current-password">
    </label>
    <label>Nouveau mot de passe
      <input type="password" name="mot_de_passe" required autocomplete="new-password">
    </label>
    <label>Confirmer le nouveau mot de passe
      <input type="password" name="mot_de_passe_confirm" required autocomplete="new-password">
    </label>
    <button class="btn" type="submit">Changer le mot de passe</button>
  </form>
</div>

<div class="carte" style="margin-top: 22px;">
  <h2>Déconnexion</h2>
  <p class="aide">Vous allez quitter votre espace. Vous pourrez vous reconnecter à tout moment.</p>
  <form method="post" action="<?= url('logout.php') ?>">
    <?= csrf_champ() ?>
    <button class="btn danger" type="submit">Se déconnecter</button>
  </form>
</div>

<p class="aide"><a href="<?= url($u['role'] === 'etudiant' ? 'releve.php' : 'dashboard.php') ?>">Retour à mon espace</a></p>
<?php require __DIR__ . '/includes/footer.php'; ?>
