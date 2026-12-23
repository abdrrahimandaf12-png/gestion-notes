<?php
// includes/header.php
// Variables : $titre (titre de la page), $page_login (true pour la page de connexion : pas de barre)
$u = utilisateur();
$page_login = $page_login ?? false;

// Un lien du menu est "actif" si le chemin de la page contient le motif
function lien_menu($motif, $chemin, $icone, $libelle) {
    $actif = strpos($_SERVER['SCRIPT_NAME'], $motif) !== false ? ' class="actif"' : '';
    echo '<a href="' . url($chemin) . '"' . $actif . '>' . icone($icone) . '<span>' . e($libelle) . '</span></a>';
}
$roles = ['admin' => 'Administrateur', 'enseignant' => 'Enseignant', 'etudiant' => 'Étudiant'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titre ?? 'Gestion des notes') ?> — Gestion des notes</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Noto+Naskh+Arabic:wght@400;600;700&family=Noto+Sans+Tifinagh:wght@400;600&display=swap" rel="stylesheet">
  <script>
    // Applique le thème mémorisé avant le rendu pour éviter un flash de couleurs
    try {
      var theme = localStorage.getItem('gestion_notes_theme');
      document.documentElement.setAttribute('data-theme', theme === 'sombre' ? 'dark' : 'light');
    } catch (e) {
      document.documentElement.setAttribute('data-theme', 'light');
    }
  </script>
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
</head>
<body class="<?= $page_login ? 'login' : '' ?>">
<button class="theme-toggle" id="theme-toggle" type="button" aria-label="Basculer le mode sombre" title="Mode clair / sombre">
  <svg class="ico theme-ico theme-ico--lune" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
  <svg class="ico theme-ico theme-ico--soleil" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
</button>
<?php if (!$page_login): ?>
<header class="barre" id="barre">
  <div class="barre-int">
    <a class="logo" href="<?= url($u && $u['role'] === 'etudiant' ? 'releve.php' : 'dashboard.php') ?>">
      <img class="logo-pastille" src="<?= url('assets/img/logo-est.png') ?>" alt="Université Ibn Zohr — Agadir"> Gestion des notes
    </a>
    <?php if ($u): ?>
    <button class="burger" type="button" aria-label="Ouvrir le menu" aria-controls="menu"><?= icone('menu') ?></button>
    <nav id="menu">
      <?php if ($u['role'] === 'admin'): ?>
        <?php lien_menu('dashboard.php', 'dashboard.php', 'grille', 'Tableau de bord'); ?>
        <?php lien_menu('/etudiants/', 'etudiants/liste.php', 'users', 'Étudiants'); ?>
        <?php lien_menu('/filieres/', 'filieres/liste.php', 'couches', 'Filières'); ?>
        <?php lien_menu('/modules/', 'modules/liste.php', 'livre', 'Modules'); ?>
        <?php lien_menu('/notes/', 'notes/saisie.php', 'crayon', 'Notes'); ?>
        <?php lien_menu('/absences/', 'absences/liste.php', 'fichier', 'Absences'); ?>
        <?php lien_menu('/utilisateurs/', 'utilisateurs/liste.php', 'bouclier', 'Utilisateurs'); ?>
      <?php elseif ($u['role'] === 'enseignant'): ?>
        <?php lien_menu('dashboard.php', 'dashboard.php', 'grille', 'Tableau de bord'); ?>
        <?php lien_menu('/etudiants/', 'etudiants/liste.php', 'users', 'Étudiants'); ?>
        <?php lien_menu('/notes/', 'notes/saisie.php', 'crayon', 'Saisie des notes'); ?>
        <?php lien_menu('/absences/', 'absences/liste.php', 'fichier', 'Absences'); ?>
      <?php else: ?>
        <?php lien_menu('releve.php', 'releve.php', 'fichier', 'Mon relevé'); ?>
        <?php lien_menu('/absences/', 'absences/liste.php', 'fichier', 'Mes absences'); ?>
      <?php endif; ?>
      <?php lien_menu('profil.php', 'profil.php', 'utilisateur', 'Mon profil'); ?>
    </nav>
    <div class="profil">
      <span class="avatar"><?= e(mb_strtoupper(mb_substr($u['nom'], 0, 1))) ?></span>
      <span class="profil-texte"><strong><?= e($u['nom']) ?></strong><small><?= e($roles[$u['role']] ?? $u['role']) ?></small></span>
      <a class="sortie" href="<?= url('logout.php') ?>" title="Déconnexion"><?= icone('sortie') ?><span>Déconnexion</span></a>
    </div>
    <?php endif; ?>
  </div>
</header>
<main class="contenu">
<?php afficher_messages(); ?>
<?php else: ?>
<main class="login-page">
<?php endif; ?>
