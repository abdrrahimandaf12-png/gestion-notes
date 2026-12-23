<?php
/**
 * dashboard.php — Tableau de bord (administrateur et enseignant).
 *
 * Page volontairement courte : elle ne fait que trois choses.
 *   1. contrôler l'accès ;
 *   2. charger les données via dashboard_data() (source unique) ;
 *   3. assembler les partiels puis appeler le JavaScript.
 *
 * Aucune requête SQL, aucun HTML de panneau, aucun CSS et aucun JavaScript
 * inline ne doivent être ajoutés ici.
 */
require_once __DIR__ . '/includes/auth.php';
exiger_role(['admin', 'enseignant']);

require_once __DIR__ . '/includes/dashboard_data.php';

$u = utilisateur();
$d = dashboard_data($pdo, est_admin(), (int)$u['id'], (string)$u['nom']);

$titre = 'Tableau de bord';
require __DIR__ . '/includes/header.php';
?>

<!-- Styles spécifiques au tableau de bord -->
<link rel="stylesheet" href="<?= url('assets/css/dashboard.css') ?>?v=<?= filemtime(__DIR__ . '/assets/css/dashboard.css') ?>">

<!-- Chart.js (nécessaire aux graphiques ci-dessous) -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" integrity="sha384-9nhczxUqK87bcKHh20fSQcTGD4qq5GhayNYSYWqwBkINBhOfQLg/P5HG5lF1urn4" crossorigin="anonymous"></script>

<?php
// Chaque partiel reçoit $d et n'exécute aucune requête.
require __DIR__ . '/includes/dashboard/intro.php';
require __DIR__ . '/includes/dashboard/kpi.php';
require __DIR__ . '/includes/dashboard/graphiques.php';
require __DIR__ . '/includes/dashboard/tableaux.php';
require __DIR__ . '/includes/dashboard/alertes.php';
require __DIR__ . '/includes/dashboard/matrice.php';
?>

<!-- Données nécessaires au JavaScript, transmises en une seule fois -->
<script type="application/json" id="dashboard-data"><?= json_encode([
    'evolution'   => $d['evolution'],
    'tauxModules' => $d['taux_modules'],
    'distribution'=> $d['distribution'],
    'decisions'   => $d['decisions'],
    'modulesCoefficients' => $d['modules_coefficients'],
    'apiUrl'      => url('dashboard/api.php'),
    'icons'       => [
        'fichier'     => icone('fichier'),
        'utilisateur' => icone('utilisateur'),
    ],
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?></script>
<script src="<?= url('assets/js/dashboard.js') ?>?v=<?= filemtime(__DIR__ . '/assets/js/dashboard.js') ?>"></script>

<?php require __DIR__ . '/includes/footer.php'; ?>
