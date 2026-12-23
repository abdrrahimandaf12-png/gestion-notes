<?php
/**
 * notes/export.php — export CSV de toutes les notes, filtrable par filière / module / semestre.
 * Admin : tout. Enseignant : uniquement ses modules.
 */
require_once __DIR__ . '/../includes/auth.php';
exiger_role(['admin', 'enseignant']);
$u = utilisateur();

$filiere_id = (int)($_GET['filiere'] ?? 0);
$module_id  = (int)($_GET['module'] ?? 0);
$semestre   = $_GET['semestre'] ?? '';
if (!in_array($semestre, tous_les_semestres(), true)) $semestre = '';

$where = []; $params = [];
if ($filiere_id) { $where[] = 'f.id = ?'; $params[] = $filiere_id; }
if ($module_id)  { $where[] = 'm.id = ?'; $params[] = $module_id; }
if ($semestre)   { $where[] = 'n.semestre = ?'; $params[] = $semestre; }
if (!est_admin()) { $where[] = 'm.enseignant_id = ?'; $params[] = $u['id']; }
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "SELECT f.nom AS filiere, e.cne, e.nom AS etudiant, e.prenom, m.nom AS module,
               n.semestre, n.valeur, n.`session`
        FROM notes n
        JOIN etudiants e ON e.id = n.etudiant_id
        JOIN filieres f ON f.id = e.filiere_id
        JOIN modules m ON m.id = n.module_id
        $sqlWhere
        ORDER BY f.nom, e.nom, e.prenom, n.semestre, m.nom";
$req = $pdo->prepare($sql);
$req->execute($params);
$lignes = $req->fetchAll();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="notes_export_' . date('Ymd_His') . '.csv"');
echo "\xEF\xBB\xBF";
$out = fopen('php://output', 'w');
fputcsv($out, ['Filière', 'CNE', 'Nom', 'Prénom', 'Module', 'Semestre', 'Session', 'Note /20'], ';');
foreach ($lignes as $l) {
    fputcsv($out, [$l['filiere'], $l['cne'], $l['etudiant'], $l['prenom'], $l['module'],
                   $l['semestre'], $l['session'], $l['valeur']], ';');
}
fclose($out);
exit;
