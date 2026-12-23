<?php
// inscription.php — création d'un compte étudiant (inscription publique)
require_once __DIR__ . '/includes/auth.php';

$filieres = $pdo->query('SELECT id, nom FROM filieres ORDER BY nom')->fetchAll();
$ids_filieres = array_map('intval', array_column($filieres, 'id'));

$valeurs = [
    'nom' => '', 'prenom' => '', 'cne' => '', 'email' => '',
    'date_naissance' => '', 'filiere_id' => 0,
];
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();

    $valeurs = [
        'nom' => trim($_POST['nom'] ?? ''),
        'prenom' => trim($_POST['prenom'] ?? ''),
        'cne' => trim($_POST['cne'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'date_naissance' => trim($_POST['date_naissance'] ?? ''),
        'filiere_id' => (int)($_POST['filiere_id'] ?? 0),
    ];
    $mdp = $_POST['mot_de_passe'] ?? '';
    $confirmation = $_POST['confirmation'] ?? '';

    if ($valeurs['nom'] === '' || $valeurs['prenom'] === '' || $valeurs['cne'] === '' || $valeurs['email'] === '') {
        $erreurs[] = 'Le nom, le prénom, le CNE et l\'email sont obligatoires.';
    }
    if (!filter_var($valeurs['email'], FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = 'Adresse email invalide.';
    }
    if (!in_array($valeurs['filiere_id'], $ids_filieres, true)) {
        $erreurs[] = 'Choisissez une filière valide.';
    }
    if ($valeurs['date_naissance'] !== '' && !strtotime($valeurs['date_naissance'])) {
        $erreurs[] = 'Date de naissance invalide.';
    }
    if (strlen($mdp) < 6) {
        $erreurs[] = 'Le mot de passe doit contenir au moins 6 caractères.';
    }
    if ($mdp !== $confirmation) {
        $erreurs[] = 'Les deux mots de passe ne correspondent pas.';
    }

    if (!$erreurs) {
        $pdo->beginTransaction();
        try {
            $pdo->prepare('INSERT INTO etudiants (cne, nom, prenom, date_naissance, email, filiere_id)
                           VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([
                    $valeurs['cne'], $valeurs['nom'], $valeurs['prenom'],
                    $valeurs['date_naissance'] ?: null, $valeurs['email'], $valeurs['filiere_id'],
                ]);
            $etudiant_id = (int)$pdo->lastInsertId();

            // Le rôle est forcé : un visiteur ne peut jamais créer de compte admin/enseignant
            $pdo->prepare("INSERT INTO utilisateurs (nom, email, mot_de_passe, role, etudiant_id)
                           VALUES (?, ?, ?, 'etudiant', ?)")
                ->execute([
                    $valeurs['nom'] . ' ' . $valeurs['prenom'],
                    $valeurs['email'],
                    password_hash($mdp, PASSWORD_DEFAULT),
                    $etudiant_id,
                ]);
            $pdo->commit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            $erreurs[] = 'Ce CNE ou cet email est déjà utilisé.';
        }

        if (!$erreurs) {
            message('succes', 'Compte créé. Vous pouvez maintenant vous connecter.');
            rediriger('login.php');
        }
    }
}

$titre = 'Créer un compte';
$page_login = true;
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
  <h1 class="hero__titre hero__reveal" style="--delay:.30s">Rejoignez l'espace<br>étudiant</h1>
  <p class="hero__texte hero__reveal" style="--delay:.45s">Créez votre compte pour consulter vos notes et votre relevé.</p>
  <div class="hero__actions hero__reveal" style="--delay:.60s">
    <a class="btn hero__cta" href="<?= url('login.php') ?>">Déjà inscrit ? Se connecter</a>
  </div>
</section>

<section class="login-form">
  <div class="login-boite login-boite--inscription hero__reveal" style="--delay:.75s">
    <img class="logo-pastille" src="<?= url('assets/img/logo-est.png') ?>" alt="Université Ibn Zohr — Agadir">
    <h2>Créer un compte</h2>
    <p class="aide">Renseignez vos informations pour obtenir un accès étudiant.</p>

    <?php if ($erreurs): ?>
      <div class="alerte erreur"><?= e(implode(' ', $erreurs)) ?></div>
    <?php endif; ?>
    <?php afficher_messages(); ?>

    <form method="post" class="forme-inscription">
      <?= csrf_champ() ?>
      <label>Nom
        <input type="text" name="nom" maxlength="50" required value="<?= e($valeurs['nom']) ?>">
      </label>
      <label>Prénom
        <input type="text" name="prenom" maxlength="50" required value="<?= e($valeurs['prenom']) ?>">
      </label>
      <label>CNE
        <input type="text" name="cne" maxlength="20" required value="<?= e($valeurs['cne']) ?>">
      </label>
      <label>Email
        <input type="email" name="email" maxlength="100" required autocomplete="email" value="<?= e($valeurs['email']) ?>">
      </label>
      <label>Date de naissance
        <input type="date" name="date_naissance" value="<?= e($valeurs['date_naissance']) ?>">
      </label>
      <label>Filière
        <select name="filiere_id" required>
          <option value="0">— Choisir —</option>
          <?php foreach ($filieres as $f): ?>
            <option value="<?= (int)$f['id'] ?>" <?= $valeurs['filiere_id'] === (int)$f['id'] ? 'selected' : '' ?>>
              <?= e($f['nom']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="large">Mot de passe
        <input type="password" name="mot_de_passe" minlength="6" required autocomplete="new-password">
      </label>
      <label class="large">Confirmer le mot de passe
        <input type="password" name="confirmation" minlength="6" required autocomplete="new-password">
      </label>
      <button type="submit" class="btn large">Créer mon compte</button>
    </form>

    <p class="aide lien-inscription"><a href="<?= url('login.php') ?>">Retour à la connexion</a></p>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
