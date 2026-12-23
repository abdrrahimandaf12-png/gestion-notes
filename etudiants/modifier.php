<?php
// etudiants/modifier.php
require_once __DIR__ . '/../includes/auth.php';
exiger_role(['admin']);

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$req = $pdo->prepare('SELECT * FROM etudiants WHERE id = ?');
$req->execute([$id]);
$etudiant = $req->fetch();
if (!$etudiant) { message('erreur', 'Étudiant introuvable.'); rediriger('etudiants/liste.php'); }

$filieres = $pdo->query('SELECT id, nom FROM filieres ORDER BY nom')->fetchAll();
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $etudiant = [
        'id' => $id,
        'cne' => trim($_POST['cne'] ?? ''), 'nom' => trim($_POST['nom'] ?? ''),
        'prenom' => trim($_POST['prenom'] ?? ''), 'date_naissance' => $_POST['date_naissance'] ?? '',
        'email' => trim($_POST['email'] ?? ''), 'filiere_id' => (int)($_POST['filiere_id'] ?? 0),
    ];
    if ($etudiant['cne'] === '' || $etudiant['nom'] === '' || $etudiant['prenom'] === '' || !$etudiant['filiere_id']) {
        $erreurs[] = 'CNE, nom, prénom et filière sont obligatoires.';
    }
    if ($etudiant['email'] !== '' && !filter_var($etudiant['email'], FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = 'Email invalide.';
    }
    if ($etudiant['date_naissance'] !== '' && !strtotime($etudiant['date_naissance'])) {
        $erreurs[] = 'Date de naissance invalide.';
    }

    if (!$erreurs) {
        try {
            $pdo->prepare('UPDATE etudiants SET cne=?, nom=?, prenom=?, date_naissance=?, email=?, filiere_id=? WHERE id=?')
                ->execute([$etudiant['cne'], $etudiant['nom'], $etudiant['prenom'],
                           $etudiant['date_naissance'] ?: null, $etudiant['email'] ?: null, $etudiant['filiere_id'], $id]);
            message('succes', 'Étudiant modifié.');
            rediriger('etudiants/liste.php');
        } catch (PDOException $e) {
            $erreurs[] = 'Ce CNE existe déjà (doublon).';
        }
    }
}

$titre = 'Modifier un étudiant';
require __DIR__ . '/../includes/header.php';
?>
<h1>Modifier l'étudiant</h1>
<?php require __DIR__ . '/_formulaire.php'; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
