<?php
/**
 * verify_code.php — Étape 2 : saisie du code de vérification à 6 chiffres.
 *
 * Design : identique au reste du projet (hero + photo de l'école + thème sombre + logo).
 * Sécurité : 3 essais maximum, puis blocage de 10 minutes enregistré en base.
 */

// auth.php ouvre la session et fournit $pdo, e(), url(), csrf_champ(), utilisateur()
require_once __DIR__ . '/includes/auth.php';

// Sans demande de réinitialisation en cours, on revient à l'étape 1
if (empty($_SESSION['reset_email'])) {
    header('Location: forgot_password.php');
    exit;
}

// Anti-brute-force : 3 essais, puis blocage temporaire (stocké en base, pas en session)
const MAX_TENTATIVES   = 3;
const BLOCAGE_MINUTES  = 10;

$error = '';
$email = $_SESSION['reset_email'];

// État du compte : essais consommés + secondes restantes de blocage (calcul côté MySQL,
// pour éviter tout décalage entre le fuseau de PHP et celui de la base)
$stmt = $pdo->prepare('SELECT reset_attempts,
                              TIMESTAMPDIFF(SECOND, NOW(), reset_lock_until) AS reste
                       FROM utilisateurs WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$etat = $stmt->fetch() ?: ['reset_attempts' => 0, 'reste' => null];

$secondesRestantes = isset($etat['reste']) ? (int)$etat['reste'] : 0;
$verrouille        = $secondesRestantes > 0;
$minutesRestantes  = $verrouille ? (int)ceil($secondesRestantes / 60) : 0;
$essaisConsommes   = (int)$etat['reset_attempts'];
$restantes         = max(0, MAX_TENTATIVES - $essaisConsommes);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if ($verrouille) {
        // Le formulaire ne doit pas être utilisable pendant le blocage
        $error = 'Trop de tentatives. Réessayez dans ' . $minutesRestantes . ' minute(s).';
    } elseif (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        // Vérification du jeton CSRF
        $error = 'Requête invalide, veuillez réessayer.';
    } else {
        $code = trim($_POST['code'] ?? '');

        if (!preg_match('/^\d{6}$/', $code)) {
            $error = 'Le code doit contenir exactement 6 chiffres.';
        } else {
            // Requête préparée : email + code + non utilisé + non expiré
            $stmt = $pdo->prepare('SELECT id, token FROM password_resets
                                   WHERE email = ? AND code = ? AND used = 0 AND expires_at > NOW()
                                   ORDER BY id DESC LIMIT 1');
            $stmt->execute([$email, $code]);
            $row = $stmt->fetch();

            if ($row) {
                // Le code devient inutilisable : usage unique
                $stmt = $pdo->prepare('UPDATE password_resets SET used = 1 WHERE id = ?');
                $stmt->execute([$row['id']]);

                // Succès : on efface le compteur d'échecs et tout verrouillage
                $pdo->prepare('UPDATE utilisateurs SET reset_attempts = 0, reset_lock_until = NULL WHERE email = ?')
                    ->execute([$email]);
                unset($_SESSION['code_attempts']);

                // Nouvel identifiant de session, puis enregistrement du jeton
                session_regenerate_id(true);
                $_SESSION['reset_token'] = $row['token'];

                header('Location: reset_password.php');
                exit;
            }

            // Échec : on incrémente le compteur stocké en base
            $essaisConsommes++;

            if ($essaisConsommes >= MAX_TENTATIVES) {
                // Blocage de 10 minutes : tous les codes en attente sont invalidés
                $pdo->prepare('UPDATE utilisateurs SET reset_attempts = 0, reset_lock_until = DATE_ADD(NOW(), INTERVAL ' . BLOCAGE_MINUTES . ' MINUTE) WHERE email = ?')
                    ->execute([$email]);
                $pdo->prepare('UPDATE password_resets SET used = 1 WHERE email = ? AND used = 0')
                    ->execute([$email]);

                unset($_SESSION['reset_email'], $_SESSION['reset_token'], $_SESSION['code_attempts']);
                $_SESSION['messages'][] = [
                    'type'  => 'erreur',
                    'texte' => 'Trop de tentatives incorrectes. La réinitialisation est bloquée pendant ' . BLOCAGE_MINUTES . ' minutes.'
                ];
                header('Location: forgot_password.php');
                exit;
            }

            $pdo->prepare('UPDATE utilisateurs SET reset_attempts = ? WHERE email = ?')
                ->execute([$essaisConsommes, $email]);

            $restantes = MAX_TENTATIVES - $essaisConsommes;
            $error = 'Code incorrect ou expiré. Il vous reste ' . $restantes . ' essai(s).';
        }
    }
}

// Jeton CSRF du formulaire (avant tout affichage)
csrf_champ();

$titre = 'Vérification du code';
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
  <h1 class="hero__titre hero__reveal" style="--delay:.30s">Vérification du code</h1>
  <p class="hero__texte hero__reveal" style="--delay:.45s">Saisissez le code à 6 chiffres reçu par email.</p>
</section>

<section class="login-form" id="connexion">
  <div class="login-boite hero__reveal" style="--delay:.75s">
    <img class="logo-bandeau" src="<?= url('assets/img/bandeau-est.png') ?>" alt="École Supérieure de Technologie - Dakhla">
    <h2>Saisie du code</h2>

<?php if ($verrouille): ?>

    <div class="alerte erreur">
      Trop de tentatives incorrectes.<br>
      Réinitialisation bloquée pendant encore <strong><?= (int)$minutesRestantes ?> minute(s)</strong>.
    </div>
    <p class="aide">Pour votre sécurité, la réinitialisation du mot de passe est suspendue après <?= MAX_TENTATIVES ?> échecs.</p>
    <p class="aide"><a href="<?= url('login.php') ?>">Retour à la connexion</a></p>

<?php else: ?>

    <p class="aide">Un code à 6 chiffres a été envoyé à <strong><?= e($email) ?></strong>.</p>

    <?php if ($error): ?><div class="alerte erreur"><?= e($error) ?></div><?php endif; ?>
    <?php afficher_messages(); ?>

    <form method="post">
      <?= csrf_champ() ?>
      <label>Code de vérification
        <input type="text" name="code" required inputmode="numeric" pattern="\d{6}"
               maxlength="6" autofocus autocomplete="one-time-code"
               style="letter-spacing:.5em; text-align:center; font-size:1.3rem;"
               placeholder="000000">
      </label>
      <button type="submit" class="btn">Vérifier le code</button>
    </form>

    <p class="aide">Le code est valable <strong>15 minutes</strong> et ne peut être utilisé qu'une seule fois.</p>
    <?php if ($restantes <= 1): ?>
      <p class="aide"><strong>Attention :</strong> il ne vous reste que <?= (int)$restantes ?> essai(s) avant un blocage de <?= BLOCAGE_MINUTES ?> minutes.</p>
    <?php else: ?>
      <p class="aide">Essais restants : <strong><?= (int)$restantes ?></strong> sur <?= MAX_TENTATIVES ?>.</p>
    <?php endif; ?>
    <p class="aide lien-inscription"><a href="<?= url('forgot_password.php') ?>">Recevoir un nouveau code</a></p>
    <p class="aide"><a href="<?= url('login.php') ?>">Retour à la connexion</a></p>

<?php endif; ?>

  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
