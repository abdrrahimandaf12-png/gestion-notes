<?php
/**
 * forgot_password.php — Étape 1 : saisie de l'email et envoi du code de vérification.
 *
 * Design : identique au reste du projet (hero + photo de l'école + thème sombre + logo).
 * Règle de sécurité : on ne révèle jamais si l'email existe ou non.
 */

// auth.php ouvre la session et fournit $pdo, e(), url(), csrf_champ(), utilisateur()
require_once __DIR__ . '/includes/auth.php';
// send_mail.php fournit l'envoi par Gmail SMTP (et charge la config .env)
require_once __DIR__ . '/send_mail.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Vérification du jeton CSRF
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $error = 'Requête invalide, veuillez réessayer.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $ip    = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

        // 1) Validation de l'adresse email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Adresse email invalide.';
        } else {
            // 2) Limitation : 3 demandes par email / heure et 5 par IP / heure
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM password_resets WHERE email = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)');
            $stmt->execute([$email]);
            $perEmail = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare('SELECT COUNT(*) FROM password_resets WHERE ip = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)');
            $stmt->execute([$ip]);
            $perIp = (int)$stmt->fetchColumn();

            if ($perEmail >= 3 || $perIp >= 5) {
                $error = 'Trop de tentatives, veuillez réessayer dans une heure.';
            } else {
                // 3) Recherche de l'utilisateur avec une requête préparée
                // Le temps restant est calculé côté MySQL : aucun décalage de fuseau
                $stmt = $pdo->prepare('SELECT id,
                                              TIMESTAMPDIFF(SECOND, NOW(), reset_lock_until) AS reste
                                       FROM utilisateurs WHERE email = ? LIMIT 1');
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                // 3 bis) Compte temporairement bloqué après 3 codes erronés
                $secondesRestantes = $user ? (int)$user['reste'] : 0;

                if (!$user) {
                    // Même message que si l'email existait : on ne divulgue rien
                    $success = 'Si cette adresse est enregistrée, un code de vérification vient de vous être envoyé.';
                } elseif ($secondesRestantes > 0) {
                    // Blocage en cours : on n'envoie pas de nouveau code
                    $minutes = (int)ceil($secondesRestantes / 60);
                    $error = 'Trop de tentatives incorrectes. Réessayez dans ' . $minutes . ' minute(s).';
                } else {
                    // 4) Code aléatoire sécurisé à 6 chiffres + jeton de session
                    $code  = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                    $token = bin2hex(random_bytes(32));
                    $expiresAt = date('Y-m-d H:i:s', time() + 15 * 60); // 15 minutes

                    // 5) Enregistrement en base de données
                    // Les codes précédents encore valides sont invalidés : seul le dernier compte
                    $pdo->prepare('UPDATE password_resets SET used = 1 WHERE email = ? AND used = 0')
                        ->execute([$email]);

                    $stmt = $pdo->prepare('INSERT INTO password_resets (email, token, code, ip, expires_at) VALUES (?, ?, ?, ?, ?)');
                    $stmt->execute([$email, $token, $code, $ip, $expiresAt]);

                    // 6) Envoi réel par SMTP
                    if (sendVerificationCode($email, $code)) {
                        $_SESSION['reset_email'] = $email;
                        $_SESSION['code_attempts'] = 0;   // nouveau code = compteur d'essais remis à zéro
                        header('Location: verify_code.php');
                        exit;
                    } else {
                        // Message vague : on ne montre jamais les détails SMTP
                        $error = "Impossible d'envoyer le code. Veuillez réessayer plus tard.";
                    }
                }
            }
        }
    }
}

// Initialisation du jeton CSRF (le champ est affiché plus bas dans le formulaire)
csrf_champ();

$titre = 'Mot de passe oublié';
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
  <h1 class="hero__titre hero__reveal" style="--delay:.30s">Mot de passe oublié</h1>
  <p class="hero__texte hero__reveal" style="--delay:.45s">Saisissez votre adresse email pour recevoir un code de vérification.</p>
</section>

<section class="login-form" id="connexion">
  <div class="login-boite hero__reveal" style="--delay:.75s">
    <img class="logo-bandeau" src="<?= url('assets/img/bandeau-est.png') ?>" alt="École Supérieure de Technologie - Dakhla">
    <h2>Réinitialisation du mot de passe</h2>
    <p class="aide">Nous vous enverrons un code à 6 chiffres par email.</p>

    <?php if ($error): ?><div class="alerte erreur"><?= e($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alerte succes"><?= e($success) ?></div><?php endif; ?>
    <?php afficher_messages(); ?>

    <form method="post">
      <?= csrf_champ() ?>
      <label>Adresse email
        <input type="email" name="email" required autofocus autocomplete="username"
               value="<?= e($_POST['email'] ?? '') ?>">
      </label>
      <button type="submit" class="btn">Envoyer le code</button>
    </form>

    <p class="aide lien-inscription"><a href="<?= url('verify_code.php') ?>">Saisir le code de vérification</a></p>
    <p class="aide"><a href="<?= url('login.php') ?>">Retour à la connexion</a></p>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
