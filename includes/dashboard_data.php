<?php
/**
 * dashboard_data.php — Unique source de vérité pour les chiffres du tableau de bord.
 *
 * Utilisée par :
 *   - dashboard.php        (rendu initial)
 *   - dashboard/api.php    (rafraîchissement toutes les 30 s)
 *
 * Les deux chemins lisent donc exactement les mêmes valeurs.
 *
 * @param PDO    $pdo
 * @param bool   $estAdmin
 * @param int    $utilisateurId   id de l'utilisateur connecté (filtre enseignant)
 * @param string $nomUtilisateur  nom complet, pour le message d'accueil
 * @return array
 */
function dashboard_data(PDO $pdo, bool $estAdmin, int $utilisateurId, string $nomUtilisateur): array
{
    // ===== COMPTEURS GLOBAUX =====
    $kpi = [
        'etudiants'        => (int)$pdo->query('SELECT COUNT(*) FROM etudiants')->fetchColumn(),
        'modules'          => (int)$pdo->query('SELECT COUNT(*) FROM modules')->fetchColumn(),
        'filieres'         => (int)$pdo->query('SELECT COUNT(*) FROM filieres')->fetchColumn(),
        'notes'            => (int)$pdo->query('SELECT COUNT(*) FROM notes')->fetchColumn(),
    ];

    // ===== ÉTUDIANTS ET FILIÈRES =====
    $etudiants = $pdo->query(
        'SELECT e.id, e.nom, e.prenom, f.nom AS filiere, f.id AS filiere_id, f.type AS filiere_type
         FROM etudiants e JOIN filieres f ON f.id = e.filiere_id'
    )->fetchAll();

    // ===== RELEVÉS, DÉCISIONS, DISTRIBUTION ET CLASSEMENT =====
    $toutesMoyennes   = [];
    $decisions        = ['Validé' => 0, 'Rattrapage' => 0, 'Non validé' => 0, 'Incomplet' => 0, 'En attente' => 0];
    $distributionNotes = [];
    $classement       = [];

    foreach ($etudiants as $et) {
        $r = calculer_releve($pdo, $et['id']);

        $decisions[$r['decision']]++;

        if ($r['moyenne'] !== null) {
            $toutesMoyennes[] = $r['moyenne'];
            $classement[] = [
                'id'       => $et['id'],
                'nom'      => $et['nom'] . ' ' . $et['prenom'],
                'filiere'  => $et['filiere'],
                'moyenne'  => $r['moyenne'],
                'decision' => $r['decision'],
            ];
        }

        // Histogramme des notes retenues, par tranche de 2
        foreach ($r['lignes'] as $l) {
            if ($l['retenue'] !== null) {
                $tranche = (int)($l['retenue'] / 2) * 2;
                $distributionNotes[$tranche] = ($distributionNotes[$tranche] ?? 0) + 1;
            }
        }
    }

    $kpi['moyenne_generale'] = $toutesMoyennes
        ? round(array_sum($toutesMoyennes) / count($toutesMoyennes), 2)
        : null;

    // Une seule définition du taux de réussite, partagée avec l'API :
    // pourcentage d'étudiants dont la moyenne générale est >= 10.
    $kpi['taux_reussite_global'] = $toutesMoyennes
        ? round(count(array_filter($toutesMoyennes, fn($m) => $m >= 10)) * 100 / count($toutesMoyennes))
        : 0;

    usort($classement, fn($a, $b) => $b['moyenne'] <=> $a['moyenne']);
    $meilleurs = array_slice($classement, 0, 5);

    // ===== FILIÈRES (une seule requête) =====
    $filieresList = $pdo->query('SELECT id, nom, type FROM filieres ORDER BY nom')->fetchAll();

    // ===== ÉVOLUTION MOYENNE PAR FILIÈRE / SEMESTRE =====
    $evolutionFiliere = [];
    foreach ($filieresList as $fl) {
        $type = $fl['type'] ?? 'DUT';
        $semestresAutorises = semestres_pour_type($type);
        $data = [];
        foreach ($semestresAutorises as $s) {
            $moy = $pdo->prepare(
                'SELECT ROUND(AVG(CASE WHEN n.valeur > 0 THEN n.valeur END), 2)
                 FROM notes n JOIN etudiants e ON e.id = n.etudiant_id
                 WHERE e.filiere_id = ? AND n.semestre = ?'
            );
            $moy->execute([$fl['id'], $s]);
            $val = $moy->fetchColumn();
            $data[] = $val !== false && $val !== null ? (float)$val : null;
        }
        $evolutionFiliere[] = [
            'label'      => $fl['nom'],
            'filiere_id' => (int)$fl['id'],
            'type'       => $type,
            'data'       => $data,
            'semestres'  => $semestresAutorises,
        ];
    }

    // ===== ALERTES : NOTES MANQUANTES =====
    $alertes = [];
    foreach ($etudiants as $et) {
        $semestresEtu = semestres_pour_type($et['filiere_type'] ?: 'DUT');
        $stm = $pdo->prepare(
            'SELECT m.id, m.nom
             FROM modules m
             LEFT JOIN notes n ON n.module_id = m.id
                 AND n.etudiant_id = ?
                 AND n.semestre IN (' . implode(',', array_fill(0, count($semestresEtu), '?')) . ')
             WHERE m.filiere_id = ?
             GROUP BY m.id, m.nom
             HAVING COUNT(n.id) = 0'
        );
        // Correction : le dernier paramètre est bien l'id de la FILIÈRE,
        // pas l'id de l'étudiant (bug de l'ancienne page).
        $stm->execute(array_merge([$et['id']], $semestresEtu, [$et['filiere_id']]));
        foreach ($stm->fetchAll() as $manquant) {
            $alertes[] = [
                'nom'    => $et['nom'] . ' ' . $et['prenom'],
                'id'     => $et['id'],
                'module' => $manquant['nom'],
            ];
        }
    }

    // ===== MODULES : MOYENNES, TAUX DE RÉUSSITE, LISTE =====
    // Un enseignant ne voit que ses modules.
    $moduleWhere = $estAdmin ? '' : 'AND m.enseignant_id = ' . $utilisateurId;

    $parModule = $pdo->query("
        SELECT m.id, m.nom AS module, f.nom AS filiere, f.id AS filiere_id,
               SUM(CASE WHEN n.valeur > 0 THEN 1 ELSE 0 END) AS nb_evalues,
               ROUND(AVG(CASE WHEN n.valeur > 0 THEN n.valeur END), 2) AS moyenne,
               SUM(CASE WHEN n.valeur >= 10 THEN 1 ELSE 0 END) AS nb_valides
        FROM modules m
        JOIN filieres f ON f.id = m.filiere_id
        LEFT JOIN notes n ON n.module_id = m.id
        WHERE 1=1 $moduleWhere
        GROUP BY m.id, m.nom, f.nom, f.id
        ORDER BY f.nom, m.nom
    ")->fetchAll();

    $tauxReussiteModule = [];
    foreach ($parModule as $m) {
        $total   = (int)$m['nb_evalues'];
        $valides = (int)$m['nb_valides'];
        $tauxReussiteModule[] = [
            'label'      => $m['module'],
            'filiere'    => $m['filiere'],
            'filiere_id' => (int)$m['filiere_id'],
            'taux'       => $total > 0 ? round($valides * 100 / $total) : 0,
            'total'      => $total,
        ];
    }

    // ===== MATRICE DES NOTES =====
    $notesMatrix = $pdo->query("
        SELECT e.id AS etudiant_id, e.cne, e.nom, e.prenom, f.nom AS filiere, f.id AS filiere_id,
               m.id AS module_id, m.nom AS module, m.coefficient,
               n.semestre, n.session, n.valeur
        FROM notes n
        JOIN etudiants e ON e.id = n.etudiant_id
        JOIN filieres f ON f.id = e.filiere_id
        JOIN modules m ON m.id = n.module_id
        WHERE 1=1 $moduleWhere
        ORDER BY f.nom, e.nom, e.prenom, n.semestre, m.nom, n.session
    ")->fetchAll();

    $etudiantsNotes = [];
    foreach ($notesMatrix as $n) {
        $key = $n['etudiant_id'];
        if (!isset($etudiantsNotes[$key])) {
            $etudiantsNotes[$key] = [
                'id'            => $n['etudiant_id'],
                'cne'           => $n['cne'],
                'nom'           => $n['nom'],
                'prenom'        => $n['prenom'],
                'filiere'       => $n['filiere'],
                'filiere_id'    => $n['filiere_id'],
                'filiere_type'  => $n['type'] ?? 'DUT',
                'notes'         => [], // [module_id][semestre][session] = valeur
            ];
        }
        $etudiantsNotes[$key]['notes'][$n['module_id']][$n['semestre']][$n['session']] = $n['valeur'];
    }

    $modulesList = $pdo->query("
        SELECT m.id, m.nom, f.nom AS filiere, f.id AS filiere_id, m.coefficient
        FROM modules m JOIN filieres f ON f.id = m.filiere_id
        WHERE 1=1 $moduleWhere
        ORDER BY f.nom, m.nom
    ")->fetchAll();

    return [
        'kpi'               => $kpi,
        'toutes_moyennes'   => $toutesMoyennes,
        'decisions'         => $decisions,
        'distribution'      => $distributionNotes,
        'top5'              => $meilleurs,
        'filieres'          => $filieresList,
        'evolution'         => $evolutionFiliere,
        'alertes'           => $alertes,
        'alertes_count'     => count($alertes),
        'modules'           => $parModule,
        'taux_modules'      => $tauxReussiteModule,
        'matrice'           => [
            'etudiants' => $etudiantsNotes,
            'modules'   => $modulesList,
        ],
        'modules_coefficients' => array_map(
            fn($m) => ['id' => (int)$m['id'], 'coefficient' => (int)$m['coefficient']],
            $modulesList
        ),
        'couleurs_decision' => [
            'Validé' => 'vert', 'Rattrapage' => 'orange', 'Non validé' => 'rouge',
            'Incomplet' => 'gris', 'En attente' => 'gris',
        ],
        'est_admin'         => $estAdmin,
        'prenom'            => explode(' ', trim($nomUtilisateur))[0],
    ];
}
