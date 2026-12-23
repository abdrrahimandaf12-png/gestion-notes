<?php
/**
 * notes_utils.php — utilitaires partagés pour les semestres, mentions et classements.
 * À inclure après includes/auth.php.
 */

// Semestres disponibles selon le type de la filière
function semestres_pour_type($type) {
    return $type === 'BACHELOR'
        ? ['S5', 'S6']
        : ['S1', 'S2', 'S3', 'S4'];
}

// Liste de tous les semestres (utile pour les filtres)
function tous_les_semestres() {
    return ['S1', 'S2', 'S3', 'S4', 'S5', 'S6'];
}

// Mention according à une moyenne sur 20
function mention($moyenne) {
    if ($moyenne === null) return '—';
    if ($moyenne >= 16) return 'Très bien';
    if ($moyenne >= 14) return 'Bien';
    if ($moyenne >= 12) return 'Assez bien';
    if ($moyenne >= 10) return 'Passable';
    return '';
}

// Moyenne générale pondérée de tous les modules d'un étudiant, sur une liste de semestres
function moyenne_generale(PDO $pdo, $etudiant_id, array $semestres) {
    $points = 0.0; $coefs = 0.0;
    foreach ($semestres as $s) {
        $r = calculer_releve($pdo, $etudiant_id, $s);
        foreach ($r['lignes'] as $l) {
            if ($l['retenue'] !== null) {
                $points += $l['retenue'] * $l['coefficient'];
                $coefs  += $l['coefficient'];
            }
        }
    }
    return $coefs > 0 ? round($points / $coefs, 2) : null;
}

// Classement des étudiants d'une filière par moyenne générale décroissante
function classement_filiere(PDO $pdo, $filiere_id, $type) {
    $semestres = semestres_pour_type($type);
    $req = $pdo->prepare('SELECT id, nom, prenom FROM etudiants WHERE filiere_id = ? ORDER BY nom, prenom');
    $req->execute([$filiere_id]);
    $liste = [];
    foreach ($req->fetchAll() as $e) {
        $m = moyenne_generale($pdo, $e['id'], $semestres);
        if ($m !== null) {
            $liste[] = ['id' => (int)$e['id'], 'nom' => $e['nom'] . ' ' . $e['prenom'], 'moyenne' => $m];
        }
    }
    usort($liste, fn($a, $b) => $b['moyenne'] <=> $a['moyenne']);
    $rang = 0; $precedente = null;
    foreach ($liste as $i => &$l) {
        if ($precedente === null || abs($l['moyenne'] - $precedente) > 0.001) $rang = $i + 1;
        $l['rang'] = $rang;
        $precedente = $l['moyenne'];
    }
    unset($l);
    return $liste;
}

// Rang d'un étudiant dans sa filière (0 si non classé)
function rang_etudiant(PDO $pdo, $etudiant_id, $filiere_id, $type) {
    foreach (classement_filiere($pdo, $filiere_id, $type) as $l) {
        if ($l['id'] === (int)$etudiant_id) return $l['rang'];
    }
    return 0;
}
