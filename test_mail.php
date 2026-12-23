<?php
// ATTENTION : fichier de diagnostic — À SUPPRIMER en production.
// Teste la connexion SMTP et l'envoi réel d'un code de vérification.
// Accès limité à la machine locale (127.0.0.1 / ::1) pour éviter tout envoi depuis Internet.

if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/send_mail.php';

$ok  = sendVerificationCode('abdrrahimandaf12@gmail.com', '123456');
$err = $GLOBALS['mailError'] ?? '';

if ($ok) {
    $type = 'ok';
} elseif (strpos(MAIL_HOST, '@') !== false || MAIL_USER === 'smtp-relay.brevo.com') {
    // Les deux champs ont ete inverses : le login est dans MAIL_HOST
    $type = 'swap';
} elseif (stripos($err, 'authenticate') !== false || stripos($err, '535') !== false) {
    $type = 'auth';
} elseif (stripos($err, 'Invalid address') !== false) {
    $type = 'from';
} elseif (stripos($err, 'timed out') !== false || stripos($err, 'refused') !== false) {
    $type = 'reseau';
} else {
    $type = 'autre';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Test d'envoi d'email</title>
  <style>
    body { font-family: system-ui, "Segoe UI", Arial, sans-serif; background:#f8fafc; padding:32px; color:#0f172a; }
    .boite { max-width:780px; margin:0 auto; background:#fff; border-radius:14px; padding:26px 30px; box-shadow:0 10px 30px rgba(15,23,42,.08); }
    h2 { margin-top:0; }
    h3 { margin-bottom:6px; }
    pre { background:#f1f5f9; padding:16px; border-radius:10px; white-space:pre-wrap; word-break:break-word; line-height:1.7; }
    .ok { color:#047857; } .ko { color:#b91c1c; }
    table { border-collapse:collapse; width:100%; margin:14px 0; font-size:14px; }
    td { border-bottom:1px solid #e2e8f0; padding:7px 4px; vertical-align:top; }
    td:first-child { color:#475569; width:190px; }
    code { background:#e2e8f0; padding:1px 5px; border-radius:4px; }
    ol { line-height:1.9; padding-left:22px; }
    .note { background:#fff7ed; border-left:4px solid #ea580c; padding:12px 16px; border-radius:6px; }
  </style>
</head>
<body>
<div class="boite">
  <h2>Résultat du test d'envoi</h2>

<?php if ($type === 'ok'): ?>
  <p class="ok"><strong>✅ Succès :</strong> le code a été envoyé à abdrrahimandaf12@gmail.com.</p>
  <p>Vérifiez la boîte de réception puis le dossier <em>Spam / Indésirables</em>.</p>

<?php else: ?>
  <p class="ko"><strong>❌ Échec de l'envoi.</strong></p>
  <pre><?= htmlspecialchars($err !== '' ? $err : '(aucun détail)', ENT_QUOTES, 'UTF-8') ?></pre>

  <h3>Configuration réellement lue par PHP</h3>
  <table>
    <tr><td>MAIL_HOST</td><td><code><?= htmlspecialchars(MAIL_HOST, ENT_QUOTES, 'UTF-8') ?></code></td></tr>
    <tr><td>MAIL_PORT</td><td><code><?= (int)MAIL_PORT ?></code></td></tr>
    <tr><td>MAIL_USER</td><td><code><?= htmlspecialchars(MAIL_USER !== '' ? MAIL_USER : '(VIDE)', ENT_QUOTES, 'UTF-8') ?></code></td></tr>
    <tr><td>MAIL_FROM</td><td><code><?= htmlspecialchars(MAIL_FROM !== '' ? MAIL_FROM : '(VIDE)', ENT_QUOTES, 'UTF-8') ?></code></td></tr>
    <tr><td>MAIL_PASS</td><td><?= MAIL_PASS === '' ? '<code>(VIDE)</code>' : 'présent (' . strlen(MAIL_PASS) . ' caractères)' ?></td></tr>
  </table>

  <?php if ($type === 'swap'): ?>
    <h3>➡️ Cause : les deux lignes sont inversées</h3>
    <p>Vous avez mis le <strong>login</strong> dans <code>MAIL_HOST</code> et le <strong>serveur</strong>
       dans <code>MAIL_USER</code>. Il faut faire l'inverse :</p>
    <pre>MAIL_HOST=smtp-relay.brevo.com
MAIL_USER=c5bb4e001@smtp-brevo.com</pre>
    <p>Corrigez ces deux lignes dans <code>C:\xampp\htdocs\gestion_notes\.env</code>, puis rechargez.</p>

  <?php elseif ($type === 'auth'): ?>
    <h3>➡️ Cause : identifiants SMTP refusés par Brevo</h3>
    <p>Le serveur est joignable (la connexion SSL fonctionne), mais le couple <code>MAIL_USER</code> / <code>MAIL_PASS</code> est refusé.</p>
    <?php if (MAIL_USER === MAIL_HOST): ?>
      <div class="note"><strong>Erreur visible :</strong> <code>MAIL_USER</code> contient le nom du serveur
        (<code>smtp-relay.brevo.com</code>). C'est l'adresse du serveur, pas un identifiant.
        Brevo attend un login du type <code>9xxxxxx@smtp-brevo.com</code>.</div>
    <?php endif; ?>
    <p><strong>Option A — Brevo</strong></p>
    <ol>
      <li>Connectez-vous sur <strong>https://app.brevo.com</strong>.</li>
      <li>Menu <strong>SMTP &amp; API</strong> → onglet <strong>SMTP</strong>.</li>
      <li>Copiez le champ <strong>Login</strong> affiché (il ressemble souvent à <code>9xxxxxx@smtp-brevo.com</code>).
          Ce n'est <strong>ni</strong> votre Gmail, <strong>ni</strong> votre email perso Brevo,
          <strong>ni</strong> <code>smtp-relay.brevo.com</code>.</li>
      <li>Mettez cette valeur exacte dans <code>MAIL_USER</code> du fichier <code>.env</code> situé dans
          <code>C:\xampp\htdocs\gestion_notes</code>.</li>
      <li>Vérifiez que la clé <code>xsmtpsib-...</code> est toujours listée et <strong>active</strong>.</li>
      <li>Enregistrez le <code>.env</code>, puis rechargez cette page.</li>
    </ol>
    <p><strong>Option B — Gmail (testé et fonctionnel sur ce poste)</strong></p>
    <ol>
      <li><code>MAIL_HOST=smtp.gmail.com</code></li>
      <li><code>MAIL_PORT=465</code></li>
      <li><code>MAIL_USER=</code> votre adresse Gmail complète</li>
      <li><code>MAIL_PASS=</code> mot de passe d'application Gmail (16 caractères, sans espaces)</li>
      <li><code>MAIL_FROM=</code> la même adresse Gmail</li>
    </ol>
    <div class="note">Brevo exige aussi que le compte soit <strong>activé</strong> (validation email + téléphone).
      Un compte non validé renvoie exactement cette erreur 535.</div>

  <?php elseif ($type === 'from'): ?>
    <h3>➡️ Cause : adresse d'expéditeur vide ou invalide</h3>
    <ol>
      <li>Vérifiez <code>MAIL_FROM=...</code> dans le <code>.env</code> de <code>C:\xampp\htdocs\gestion_notes</code>.</li>
      <li>Cette adresse doit être un <strong>expéditeur vérifié</strong> dans Brevo
          (<em>Senders, Domains &amp; Dedicated IPs</em>).</li>
      <li>Les valeurs contenant des espaces doivent être entre guillemets :
          <code>MAIL_FROM_NAME="EST Dakhla"</code></li>
    </ol>

  <?php elseif ($type === 'reseau'): ?>
    <h3>➡️ Cause : le port 465 est bloqué sur votre réseau</h3>
    <ol>
      <li>Essayez <code>MAIL_PORT=587</code> avec <code>ENCRYPTION_STARTTLS</code> (je peux adapter le code).</li>
      <li>Ou <code>MAIL_PORT=2525</code>, également accepté par Brevo.</li>
      <li>Vérifiez qu'un antivirus/pare-feu ne bloque pas les connexions SMTP sortantes.</li>
    </ol>

  <?php else: ?>
    <h3>➡️ Piste</h3>
    <ol>
      <li>Vérifiez que <code>.env</code> existe bien dans <code>C:\xampp\htdocs\gestion_notes</code>.</li>
      <li>Copiez son contenu depuis <code>.env.example</code> et remplacez uniquement les valeurs.</li>
      <li>Rechargez cette page pour voir le nouveau message.</li>
    </ol>
  <?php endif; ?>
<?php endif; ?>
</div>
</body>
</html>
