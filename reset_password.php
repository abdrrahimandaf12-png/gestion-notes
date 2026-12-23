<?php
/**
 * reset_password.php — Étape 3 : choix du nouveau mot de passe.
 *
 * Design : identique au reste du projet (hero + photo de l'école + thème sombre + logo).
 * Accessible uniquement après validation du code (étapes 1 et 2).
 */

// auth.php ouvre la session et fournit $pdo, e(), url(), csrf_champ(), utilisateur()
require_once __DIR__ . '/includes/auth.php';

// Pas d'accès direct : il faut avoir complété les étapes précédentes
if (empty($_SESSION['reset_email']) || empty($_SESSION['reset_token'])) {
    header('Location: forgot_password.php');
    exit;
}

$error   = '';
$success = '';
$termine = false;
$email   = $_SESSION['reset_email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Vérification du jeton CSRF
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $error = 'Requête invalide, veuillez réessayer.';
    } else {
        $pass  = $_POST['password']  ?? '';
        $pass2 = $_POST['password2'] ?? '';

        // 1) Longueur minimale et correspondance des deux champs
        if (strlen($pass) < 8) {
            $error = 'Le mot de passe doit contenir au moins 8 caractères.';
        } elseif ($pass !== $pass2) {
            $error = 'Les deux mots de passe ne correspondent pas.';
        } else {
            // 2) Hachage du nouveau mot de passe
            $hash = password_hash($pass, PASSWORD_DEFAULT);

            // 3) Mise à jour avec une requête préparée (+ remise à zéro du compteur d'échecs)
            $stmt = $pdo->prepare('UPDATE utilisateurs
                                   SET mot_de_passe = ?, reset_attempts = 0, reset_lock_until = NULL
                                   WHERE email = ?');
            $stmt->execute([$hash, $email]);

            // 4) Nettoyage de la session : le lien de réinitialisation ne peut plus servir
            unset($_SESSION['reset_email'], $_SESSION['reset_token']);
            $_SESSION['csrf'] = bin2hex(random_bytes(32));

            $success = 'Votre mot de passe a été réinitialisé avec succès.';
            $termine = true;
        }
    }
}

// Jeton CSRF du formulaire (avant tout affichage)
csrf_champ();

$titre = 'Nouveau mot de passe';
$page_login = true;   // même mise en page que la connexion : hero sans barre de navigation
require __DIR__ . '/includes/header.php';
?>

<section class="hero-fond" aria-hidden="true">
  <img class="hero-fond__image" id="hero-image" src="<?= url('assets/img/ecole.jpg') ?>" alt="">
  <div class="hero-fond__voile"></div>
</section>

<section class="hero">
  <div class="logo-hover hero__reveal" style="--delay:.15s" tabindex="0">
    <img class="logo-hover__image" src="<?= url('assets/img/logo-est.png') ?>" alt="Université Ibn Zohr — Agadir">
    <span class="logo-hover__texte">
      <span class="logo-hover__ligne logo-hover__ligne--tz" lang="tzm">ⵜⵉⵏⵎⵍ ⵜⴰⵏⴰⴼⵍⵍⴰⵜ ⵏ ⵜⴻⴽⵏⵓⵍⵓⵊⵉⵜ - ⴷⴷⴰⵅⵍⴰ</span>
      <span class="logo-hover__ligne logo-hover__ligne--fr">École Supérieure de Technologie — Dakhla</span>
    </span>
  </div>
  <h1 class="hero__titre hero__reveal" style="--delay:.30s">Nouveau mot de passe</h1>
  <p class="hero__texte hero__reveal" style="--delay:.45s">Choisissez un mot de passe solide pour sécuriser votre compte.</p>
</section>

<section class="login-form" id="connexion">
  <div class="login-boite hero__reveal" style="--delay:.75s">
    <img class="logo-bandeau" src="<?= url('assets/img/bandeau-est.png') ?>" alt="École Supérieure de Technologie - Dakhla">

<?php if ($termine): ?>

    <h2>Mot de passe modifié</h2>
    <div class="alerte succes"><?= e($success) ?></div>
    <p class="aide">Vous pouvez maintenant vous connecter avec votre nouveau mot de passe.</p>
    <p class="aide lien-inscription"><a href="<?= url('login.php') ?>" class="btn">Se connecter</a></p>

<?php else: ?>

    <h2>Réinitialisation du mot de passe</h2>
    <p class="aide">Compte concerné : <strong><?= e($email) ?></strong></p>

    <?php if ($error): ?><div class="alerte erreur"><?= e($error) ?></div><?php endif; ?>
    <?php afficher_messages(); ?>

    <form method="post">
      <?= csrf_champ() ?>
      <label>Nouveau mot de passe
        <input type="password" name="password" required minlength="8" autofocus
               autocomplete="new-password" placeholder="8 caractères minimum">
      </label>
      <label>Confirmer le mot de passe
        <input type="password" name="password2" required minlength="8"
               autocomplete="new-password" placeholder="Répétez le mot de passe">
      </label>
      <button type="submit" class="btn">Enregistrer le nouveau mot de passe</button>
    </form>

    <p class="aide"><a href="<?= url('login.php') ?>">Retour à la connexion</a></p>

<?php endif; ?>

  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
