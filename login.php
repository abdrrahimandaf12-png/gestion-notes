<?php
// login.php — page de connexion
require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['utilisateur'])) rediriger('dashboard.php');

$erreur = '';
$verrouille = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier(); 
    $email = trim($_POST['email'] ?? '');
    $mdp   = $_POST['mot_de_passe'] ?? '';

    // Requête préparée : protège contre l'injection SQL
    // Le temps de verrouillage restant est calculé côté MySQL (aucun décalage de fuseau)
    $req = $pdo->prepare('SELECT *,
                                 TIMESTAMPDIFF(SECOND, NOW(), lock_until) AS lock_reste
                          FROM utilisateurs WHERE email = ?');
    $req->execute([$email]);
    $user = $req->fetch();

    // --- Vérification du verrouillage du compte : 3 échecs => 10 minutes ---
    $secondesVerrou = $user ? (int)$user['lock_reste'] : 0;
    if ($user && $secondesVerrou > 0) {
        $verrouille = true;
        $reste = floor($secondesVerrou / 60) . ' min ' . ($secondesVerrou % 60) . ' sec';
        $erreur = "Compte temporairement verrouillé après plusieurs échecs. Réessayez dans $reste.";
    } elseif ($user && password_verify($mdp, $user['mot_de_passe'])) {
        // Succès : réinitialise le compteur d'échecs et le verrou
        $pdo->prepare('UPDATE utilisateurs SET failed_attempts = 0, lock_until = NULL WHERE id = ?')
            ->execute([$user['id']]);
        session_regenerate_id(true);
        $_SESSION['utilisateur'] = [
            'id' => $user['id'], 'nom' => $user['nom'],
            'role' => $user['role'], 'etudiant_id' => $user['etudiant_id'],
            'session_version' => (int)($user['session_version'] ?? 0),
        ];
        auditer('connexion', 'utilisateurs', (int)$user['id'], 'Connexion réussie');
        rediriger($user['role'] === 'etudiant' ? 'releve.php' : 'dashboard.php');
    } else {
        // Échec : incrémente le compteur et verrouille après 3 échecs (10 minutes)
        $nouveauCount = ($user ? (int)$user['failed_attempts'] + 1 : 1);
        $verrouille = $nouveauCount >= 3;
        $verrouSql = $verrouille ? ', lock_until = DATE_ADD(NOW(), INTERVAL 10 MINUTE)' : '';
        if ($user) {
            $pdo->prepare("UPDATE utilisateurs SET failed_attempts = $nouveauCount $verrouSql WHERE id = ?")
                ->execute([$user['id']]);
        }
        auditer('echec_connexion', 'utilisateurs', $user ? (int)$user['id'] : null,
                "Tentative échouée pour $email");
        $erreur = $verrouille
            ? 'Compte verrouillé pendant 10 minutes après 3 échecs consécutifs.'
            : 'Email ou mot de passe incorrect.';
    }
}

$titre = 'Connexion';
$page_login = true;      // pas de barre de navigation sur cette page
require __DIR__ . '/includes/header.php';
?>
<?php // Image same-origin : indispensable pour lire les pixels sans erreur CORS ?>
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
  <h1 class="hero__titre hero__reveal" style="--delay:.30s">Gestion des étudiants<br>et des notes</h1>
  <p class="hero__texte hero__reveal" style="--delay:.45s">Notes, moyennes et relevés au même endroit.</p>
  <div class="hero__actions hero__reveal" style="--delay:.60s">
    <a class="btn hero__cta" href="#connexion">Se connecter</a>
  </div>
</section>

<section class="login-form" id="connexion">
  <div class="login-boite hero__reveal" style="--delay:.75s">
    <img class="logo-bandeau" src="<?= url('assets/img/bandeau-est.png') ?>" alt="Université Ibn Zohr — Agadir · École Supérieure de Technologie - Dakhla">
    <h2>Connexion</h2>
    <p class="aide">Entrez vos identifiants pour accéder à votre espace.</p>

    <?php if ($erreur): ?><div class="alerte erreur"><?= e($erreur) ?></div><?php endif; ?>
    <?php afficher_messages(); ?>

    <form method="post">
      <?= csrf_champ() ?>
      <label>Email
        <input type="email" name="email" required autofocus autocomplete="username" value="<?= e($_POST['email'] ?? '') ?>">
      </label>
      <label>Mot de passe
        <input type="password" name="mot_de_passe" required autocomplete="current-password">
      </label>
      <button type="submit" class="btn">Se connecter</button>
    </form>

    <p class="aide"><a href="<?= url('forgot_password.php') ?>">Mot de passe oublié ?</a></p>
    <p class="aide lien-inscription">Pas encore de compte ? <a href="<?= url('inscription.php') ?>">Créer un compte</a></p>

  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
