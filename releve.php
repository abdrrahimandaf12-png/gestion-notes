<?php
/**
 * releve.php — relevé de notes par semestre (DUT S1–S4, Bachelor S5–S6).
 * - Étudiant : voit uniquement son propre relevé.
 * - Admin / enseignant : releve.php?id=NUMERO_ETUDIANT
 * Formats : ?format=csv (Excel) et ?format=pdf (Dompdf).
 */
require_once __DIR__ . '/includes/auth.php';
exiger_connexion();
$u = utilisateur();

if ($u['role'] === 'etudiant') {
    $id = (int)$u['etudiant_id'];
} else {
    $id = (int)($_GET['id'] ?? 0);
}

$req = $pdo->prepare('SELECT e.*, f.nom AS filiere, f.id AS filiere_id, f.type AS type
                      FROM etudiants e JOIN filieres f ON f.id = e.filiere_id WHERE e.id = ?');
$req->execute([$id]);
$etudiant = $req->fetch();
if (!$etudiant) {
    message('erreur', 'Aucun étudiant sélectionné.');
    rediriger($u['role'] === 'etudiant' ? 'logout.php' : 'etudiants/liste.php');
}

// Données de tous les semestres de la filière
$semestres = semestres_pour_type($etudiant['type']);
$releves = [];
$complet = true; $a_rattrapage = false;
foreach ($semestres as $s) {
    $r = calculer_releve($pdo, $id, $s);
    $releves[$s] = $r;
    foreach ($r['lignes'] as $l) {
        if ($l['retenue'] === null) $complet = false;
        if ($l['rattrapage'] !== null) $a_rattrapage = true;
    }
}
if (!$semestres) $complet = false;

$moyenne  = moyenne_generale($pdo, $id, $semestres);
$mention  = mention($moyenne);
$decision = decision($moyenne, $complet, $a_rattrapage);

$classement = classement_filiere($pdo, $etudiant['filiere_id'], $etudiant['type']);
$total_etudiants = count($classement);
$rang = 0;
foreach ($classement as $c) {
    if ((int)$c['id'] === (int)$id) { $rang = (int)$c['rang']; break; }
}

$format = $_GET['format'] ?? '';
$nomFichier = 'releve_' . preg_replace('/[^A-Za-z0-9_-]/', '', $etudiant['cne']);

// --- Export CSV (ouvrable dans Excel) ---
if ($format === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $nomFichier . '.csv"');
    echo "\xEF\xBB\xBF";
    $f = fopen('php://output', 'w');
    fputcsv($f, ['Semestre', 'Module', 'Coefficient', 'Normale', 'Rattrapage', 'Note retenue', 'Résultat'], ';');
    foreach ($semestres as $s) {
        foreach ($releves[$s]['lignes'] as $l) {
            fputcsv($f, [$s, $l['nom'], $l['coefficient'] + 0, $l['normale'], $l['rattrapage'], $l['retenue'],
                         $l['retenue'] === null ? '' : ($l['valide'] ? 'Validé' : 'Non validé')], ';');
        }
        fputcsv($f, [$s, 'Moyenne du semestre', '', '', '', $releves[$s]['moyenne'], mention($releves[$s]['moyenne'])], ';');
    }
    fputcsv($f, ['', 'Moyenne générale', '', '', '', $moyenne, $mention . ' — Rang ' . $rang . '/' . $total_etudiants], ';');
    fclose($f);
    exit;
}

// Rendu HTML partagé écran / PDF
$pdf = ($format === 'pdf');
ob_start();
require __DIR__ . '/includes/releve_html.php';
$htmlReleve = ob_get_clean();

// --- Export PDF ---
if ($pdf) {
    require_once __DIR__ . '/vendor/autoload.php';
    $css = 'body{font-family:DejaVu Sans,Arial,sans-serif;font-size:11px;color:#0f172a;}'
         . 'h1{font-size:20px;margin:0 0 4px;}h2.semestre-titre{font-size:14px;margin:20px 0 8px;color:#1e40af;}'
         . 'h2 small{font-size:10px;color:#64748b;}p{font-size:10px;margin:4px 0;}'
         . '.releve-entete{display:block;border-bottom:2px solid #a33a3a;padding-bottom:10px;margin-bottom:14px;}'
         . '.releve-ecole{text-align:right;font-size:15px;font-weight:bold;color:#a33a3a;}'
         . '.releve-ecole small{display:block;font-size:9px;color:#64748b;font-weight:normal;}'
         . '.cartes{margin:12px 0;}.stat{display:inline-block;width:23%;border:1px solid #e2e8f0;padding:8px;margin-right:1%;}'
         . '.stat strong{display:block;font-size:15px;}.libelle{font-size:9px;color:#64748b;}'
         . 'table{width:100%;border-collapse:collapse;margin-bottom:8px;}'
         . 'th,td{border:1px solid #cbd5e1;padding:5px 6px;text-align:left;}th{background:#f1f5f9;}'
         . 'td.num,th.num{text-align:right;}.badge{padding:2px 5px;border-radius:4px;background:#e2e8f0;}'
         . '.badge.ok{background:#dcfce7;color:#166534;}.badge.ko{background:#fee2e2;color:#991b1b;}'
         . '.aide{color:#64748b;font-size:9px;}';
    $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>' . $css . '</style></head><body>' . $htmlReleve . '</body></html>';
    $dompdf = new Dompdf\Dompdf(['enable_remote' => false]);
    $dompdf->loadHtml($html, 'UTF-8');
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    $dompdf->stream($nomFichier . '.pdf', ['Attachment' => true]);
    exit;
}

$titre = 'Relevé de notes';
require __DIR__ . '/includes/header.php';
?>
<style>
  .semestre-titre { margin-top:26px; }
  .semestre-titre small { font-weight:normal; color:#64748b; font-size:.8em; }
  .releve .cartes .stat { flex:1 1 160px; }
</style>
<?= $htmlReleve ?>

<p class="no-print actions">
  <button class="btn" onclick="window.print()"><?= icone('imprimer') ?> Imprimer</button>
  <a class="btn gris" href="?<?= $u['role'] === 'etudiant' ? '' : 'id=' . $id . '&' ?>format=pdf"><?= icone('telecharger') ?> Télécharger le PDF</a>
  <a class="btn gris" href="?<?= $u['role'] === 'etudiant' ? '' : 'id=' . $id . '&' ?>format=csv"><?= icone('telecharger') ?> Exporter en CSV</a>
  <?php if ($u['role'] !== 'etudiant'): ?><a class="btn gris" href="<?= url('etudiants/liste.php') ?>"><?= icone('retour') ?> Retour</a><?php endif; ?>
</p>
<?php require __DIR__ . '/includes/footer.php'; ?>
