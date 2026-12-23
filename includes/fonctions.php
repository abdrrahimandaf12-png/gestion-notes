<?php
// includes/fonctions.php
// Petites fonctions réutilisées dans tout le projet.

// Affichage sécurisé (protection XSS)
function e($valeur) {
    return htmlspecialchars((string)$valeur, ENT_QUOTES, 'UTF-8');
}

// Construit une URL à partir de la racine du projet : url('etudiants/liste.php')
function url($chemin) {
    return BASE_URL . '/' . ltrim($chemin, '/');
}

// Redirige vers une page du projet puis arrête le script
function rediriger($chemin) {
    header('Location: ' . url($chemin));
    exit;
}

// --- Messages flash (affichés une seule fois) ---
function message($type, $texte) {          // $type : 'succes' ou 'erreur'
    $_SESSION['messages'][] = ['type' => $type, 'texte' => $texte];
}

function afficher_messages() {
    if (empty($_SESSION['messages'])) return;
    foreach ($_SESSION['messages'] as $m) {
        echo '<div class="alerte ' . e($m['type']) . '">' . e($m['texte']) . '</div>';
    }
    unset($_SESSION['messages']);
}

// --- Protection CSRF : jeton à mettre dans chaque formulaire POST ---
function csrf_champ() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function csrf_verifier() {
    $envoye = $_POST['csrf'] ?? '';
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $envoye)) {
        http_response_code(403);
        die('Requête invalide (jeton CSRF).');
    }
}

// --- Validation d'une note : nombre entre 0 et 20. Retourne le nombre ou null ---
function lire_note($texte) {
    $texte = str_replace(',', '.', trim((string)$texte));
    if ($texte === '' || !is_numeric($texte)) return null;
    $nombre = (float)$texte;
    if ($nombre < 0 || $nombre > 20) return null;
    return round($nombre, 2);
}

// --- Journal d'audit : enregistre qui a fait quoi, sur quoi, quand ---
function auditer(string $action, string $table, ?int $recordId = null, ?string $details = null) {
    global $pdo;
    $u = utilisateur();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $req = $pdo->prepare(
        'INSERT INTO logs_audit (utilisateur_id, action, table_concernee, enregistrement_id, details, adresse_ip)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $req->execute([
        $u ? $u['id'] : null,
        $action,
        $table,
        $recordId,
        $details,
        $ip,
    ]);
}

// --- Décision selon la moyenne générale ---
// Validé : >= 10 | Rattrapage : entre 8 et 10 | Non validé : < 8
function decision($moyenne, $complet, $a_rattrapage) {
    if ($moyenne === null) return 'En attente';
    if (!$complet) return 'Incomplet';
    if ($moyenne >= 10) return 'Validé';
    if ($moyenne >= 8 && !$a_rattrapage) return 'Rattrapage';
    return 'Non validé';
}

// --- Calcul du relevé d'un étudiant ---
// Pour chaque module de sa filière : note normale, note de rattrapage, note retenue (la meilleure).
// Moyenne générale = Σ(note × coefficient) / Σ(coefficients)
function calculer_releve(PDO $pdo, $etudiant_id, $semestre = null) {
    // Une note à 0 est une note « non évaluée » (valeur par défaut lors du remplissage) :
    // on l'ignore dans les calculs, comme si elle n'existait pas.
    $sql = "SELECT m.id, m.nom, m.coefficient,
                   MAX(CASE WHEN n.`session` = 'normale'    AND n.valeur > 0 THEN n.valeur END) AS normale,
                   MAX(CASE WHEN n.`session` = 'rattrapage' AND n.valeur > 0 THEN n.valeur END) AS rattrapage
            FROM etudiants e
            JOIN modules m ON m.filiere_id = e.filiere_id
            LEFT JOIN notes n ON n.module_id = m.id AND n.etudiant_id = e.id
            WHERE e.id = ?";
    $params = [$etudiant_id];
    if ($semestre !== null && $semestre !== '') {
        $sql .= ' AND n.semestre = ?';
        $params[] = $semestre;
    }
    $sql .= " GROUP BY m.id, m.nom, m.coefficient ORDER BY m.nom";
    $req = $pdo->prepare($sql);
    $req->execute($params);

    $lignes = [];
    $points = 0; $coefs = 0; $complet = true; $a_rattrapage = false;

    foreach ($req->fetchAll() as $l) {
        $valeurs = array_filter([$l['normale'], $l['rattrapage']], fn($v) => $v !== null);
        $l['retenue'] = $valeurs ? max($valeurs) : null;
        $l['valide']  = $l['retenue'] !== null && $l['retenue'] >= 10;
        if ($l['rattrapage'] !== null) $a_rattrapage = true;

        if ($l['retenue'] === null) {
            $complet = false;               // il manque une note
        } else {
            $points += $l['retenue'] * $l['coefficient'];
            $coefs  += $l['coefficient'];
        }
        $lignes[] = $l;
    }

    $moyenne = $coefs > 0 ? round($points / $coefs, 2) : null;
    if (!$lignes) $complet = false;

    return [
        'lignes'   => $lignes,
        'moyenne'  => $moyenne,
        'complet'  => $complet,
        'decision' => decision($moyenne, $complet, $a_rattrapage),
    ];
}

// Petites icônes SVG (style trait fin). Utilisation dans une page : echo icone('users');
function icone($nom) {
    static $formes = [
        'grille'   => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'users'    => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'couches'  => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
        'livre'    => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
        'crayon'   => '<path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>',
        'bouclier' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'fichier'  => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
        'sortie'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'medaille' => '<circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/>',
        'valide'   => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
        'plus'     => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'loupe'    => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'imprimer' => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'telecharger' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
        'menu'     => '<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'retour'   => '<line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>',
        'utilisateur' => '<path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>',
        'courrier' => '<polyline points="3 9 12 15 21 9"/><path d="M1 22h18a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2H3a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2z"/>',
        'actualiser' => '<path d="M21 2v6h-6"/><path d="M3 12a9 9 0 0 1 15.5-6.2L21 9"/><path d="M3 22v-6h6"/><path d="M21 12a9 9 0 0 1-15.5 6.2L3 15"/>',
        'graphique' => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
    ];
    return '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true">' . ($formes[$nom] ?? '') . '</svg>';
}

// Classe CSS selon la décision (pour la couleur du badge)
function classe_decision($decision) {
    return ['Validé' => 'ok', 'Rattrapage' => 'moyen', 'Non validé' => 'ko'][$decision] ?? 'neutre';
}
