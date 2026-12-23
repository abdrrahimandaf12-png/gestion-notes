# Réinitialisation du mot de passe — « Mot de passe oublié »

Documentation technique du parcours complet, du clic sur le lien de connexion jusqu'au
nouveau mot de passe enregistré.

---

## Sommaire

1. [Vue d'ensemble](#1-vue-densemble)
2. [Fichiers impliqués](#2-fichiers-impliqués)
3. [Modèle de données](#3-modèle-de-données)
4. [Étape 1 — `forgot_password.php`](#4-étape-1--forgot_passwordphp)
5. [Étape 2 — `verify_code.php`](#5-étape-2--verify_codephp)
6. [Étape 3 — `reset_password.php`](#6-étape-3--reset_passwordphp)
7. [Envoi de l'e-mail](#7-envoi-de-le-mail)
8. [Tableau des protections](#8-tableau-des-protections)
9. [Parcours utilisateur](#9-parcours-utilisateur)
10. [Points faibles identifiés](#10-points-faibles-identifiés)
11. [Comment tester](#11-comment-tester)
12. [Annexe — correspondance code / comportement](#12-annexe--correspondance-code--comportement)
13. [Explication du code, instruction par instruction](#13-explication-du-code-instruction-par-instruction)

---

## 1. Vue d'ensemble

Le projet n'utilise **pas de lien magique** envoyé par e-mail. Il utilise un **code OTP
(one-time password) à 6 chiffres**, valable 15 minutes et utilisable une seule fois.

Le parcours se déroule sur trois pages, chacune correspondant à une étape. Le fil rouge est
constitué de deux éléments :

- **les variables de session** (`reset_email`, `reset_token`) — le « droit » de continuer ;
- **la table `password_resets`** — le code, sa date d'expiration et son état (`used`).

```
login.php  ──« Mot de passe oublié ? »──►  forgot_password.php
                                              │ email saisi
                                              │ code OTP généré + e-mail envoyé
                                              │ $_SESSION['reset_email'] = $email
                                              ▼
                                          verify_code.php
                                              │ code à 6 chiffres saisi
                                              │ code marqué used = 1
                                              │ $_SESSION['reset_token'] = $token
                                              ▼
                                          reset_password.php
                                              │ nouveau mot de passe (×2)
                                              │ password_hash() + UPDATE
                                              ▼
                                            login.php
```

**Règle importante** : on ne peut pas accéder directement aux étapes 2 et 3. Chacune
commence par un contrôle de session et renvoie vers l'étape 1 si le contexte est absent.

---

## 2. Fichiers impliqués

| Fichier | Responsabilité |
|---|---|
| `login.php` | Point d'entrée : lien « Mot de passe oublié ? » |
| `forgot_password.php` | **Étape 1** : saisie de l'e-mail, génération et envoi du code |
| `verify_code.php` | **Étape 2** : vérification du code, anti-brute-force |
| `reset_password.php` | **Étape 3** : choix et enregistrement du nouveau mot de passe |
| `send_mail.php` | `sendVerificationCode()` : envoi SMTP via PHPMailer ; `sendGradeNotification()` pour les notes |
| `test_mail.php` | Outil développeur : test de la configuration SMTP (à supprimer en production) |
| `config.php` | Lit le `.env`, définit `MAIL_*` et `APP_URL` |
| `includes/auth.php` | Inclus en première ligne des trois pages : session + `$pdo` + helpers |
| `includes/fonctions.php` | `csrf_verifier()`, `e()`, `url()`, `message()`, `afficher_messages()` |
| `.env` | Identifiants SMTP et URL de l'application |

Les trois pages utilisent `require_once __DIR__ . '/includes/auth.php'` en première ligne.
Cela ouvre la session, charge PDO et fournit les fonctions communes.

---

## 3. Modèle de données

### Table `password_resets`

```sql
CREATE TABLE password_resets (
  id         INT NOT NULL AUTO_INCREMENT,
  email      VARCHAR(255) NOT NULL,   -- adresse du compte concerné
  token      VARCHAR(255) NOT NULL,   -- jeton aléatoire de 64 caractères hex
  code       VARCHAR(6) NOT NULL,     -- code OTP à 6 chiffres
  ip         VARCHAR(45) DEFAULT NULL,-- IP de la demande
  expires_at DATETIME NOT NULL,       -- date d'expiration (15 min)
  used       TINYINT(1) DEFAULT 0,    -- 0 = utilisable, 1 = consommé/invalidé
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY email (email), KEY ip (ip), KEY expires_at (expires_at)
);
```

### Champs de `utilisateurs` impliqués

| Champ | Rôle |
|---|---|
| `email` | Clé de recherche du compte |
| `mot_de_passe` | Hash `password_hash()` remplacé à l'étape 3 |
| `reset_attempts` | Nombre de codes erronés saisis (max 3) |
| `reset_lock_until` | Date jusqu'à laquelle la réinitialisation est bloquée (10 min) |
| `session_version` | Doit être incrémenté pour invalider les autres sessions (voir §10) |

Le code OTP est stocké **en clair** dans `password_resets.code`. Ce choix est discuté en §10.

---

## 4. Étape 1 — `forgot_password.php`

Fichier : `forgot_password.php`. En-tête :

```php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/send_mail.php';
```

### 4.1 Les contrôles, dans l'ordre

```php
1. CSRF                → hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')
2. Format de l'e-mail  → filter_var($email, FILTER_VALIDATE_EMAIL)
3. Limitation de débit → 3 demandes / e-mail / heure, 5 demandes / IP / heure
4. Recherche du compte → SELECT id, TIMESTAMPDIFF(SECOND, NOW(), reset_lock_until) AS reste
5. Contrôle du blocage → si reste > 0, aucun nouvel envoi
6. Génération          → code + jeton + expiration
7. Invalidations       → tous les codes précédents passent à used = 1
8. INSERT              → nouvelle ligne dans password_resets
9. Envoi SMTP          → sendVerificationCode($email, $code)
10. Session            → reset_email, code_attempts = 0, redirection
```

### 4.2 Le CSRF

```php
if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
    $error = 'Requête invalide, veuillez réessayer.';
}
```

Le projet possède `csrf_verifier()` dans `fonctions.php`, mais cette page fait la
vérification directement. Le résultat est identique. Le jeton est créé en fin de page par
`csrf_champ()` et inséré dans le formulaire.

### 4.3 Limitation de débit

```php
$perEmail = SELECT COUNT(*) FROM password_resets
            WHERE email = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR);
$perIp    = SELECT COUNT(*) FROM password_resets
            WHERE ip = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR);

if ($perEmail >= 3 || $perIp >= 5) { ... }
```

Le comptage porte sur les **lignes créées** dans `password_resets`. Conséquence : une
demande pour une adresse inexistante ne crée aucune ligne et n'est donc pas comptée (voir §10).

### 4.4 Anti-énumération

```php
if (!$user) {
    $success = 'Si cette adresse est enregistrée, un code de vérification vient de vous être envoyé.';
}
```

Le message est **strictement identique** à celui du cas normal. L'objectif est d'empêcher
un visiteur de déterminer si une adresse possède un compte.

### 4.5 Blocage en cours

```sql
SELECT id, TIMESTAMPDIFF(SECOND, NOW(), reset_lock_until) AS reste
FROM utilisateurs WHERE email = ? LIMIT 1
```

Le délai restant est calculé **côté MySQL**, pas par PHP. C'est intentionnel : cela évite
tout décalage de fuseau horaire entre le serveur web et la base.

### 4.6 Génération du code

```php
$code  = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
$token = bin2hex(random_bytes(32));
$expiresAt = date('Y-m-d H:i:s', time() + 15 * 60);
```

- `random_int()` : générateur cryptographique, contrairement à `rand()` / `mt_rand()`.
- `str_pad(..., '0', STR_PAD_LEFT)` : garantit six caractères (`000042`, pas `42`).
- Le jeton fait 64 caractères hexadécimaux (32 octets aléatoires).

### 4.7 Un seul code valide

```sql
UPDATE password_resets SET used = 1 WHERE email = ? AND used = 0;
INSERT INTO password_resets (email, token, code, ip, expires_at) VALUES (?, ?, ?, ?, ?);
```

Demander plusieurs codes successifs invalide automatiquement les précédents.

### 4.8 Envoi et session

```php
if (sendVerificationCode($email, $code)) {
    $_SESSION['reset_email'] = $email;
    $_SESSION['code_attempts'] = 0;
    header('Location: verify_code.php');
    exit;
} else {
    $error = "Impossible d'envoyer le code. Veuillez réessayer plus tard.";
}
```

Les détails d'erreur SMTP ne sont jamais affichés à l'utilisateur.

---

## 5. Étape 2 — `verify_code.php`

Fichier : `verify_code.php`. Constantes en tête de page :

```php
const MAX_TENTATIVES  = 3;
const BLOCAGE_MINUTES = 10;
```

### 5.1 Garde d'accès

```php
if (empty($_SESSION['reset_email'])) {
    header('Location: forgot_password.php');
    exit;
}
```

### 5.2 État du compte

```sql
SELECT reset_attempts,
       TIMESTAMPDIFF(SECOND, NOW(), reset_lock_until) AS reste
FROM utilisateurs WHERE email = ? LIMIT 1
```

Le compteur est stocké **en base**, pas en session : supprimer ses cookies ne permet pas
de contourner la limite de trois essais.

### 5.3 Validation du code

```php
if (!preg_match('/^\d{6}$/', $code)) { ... }

SELECT id, token FROM password_resets
WHERE email = ? AND code = ? AND used = 0 AND expires_at > NOW()
ORDER BY id DESC LIMIT 1
```

Quatre conditions : bon e-mail, bon code, non consommé, non expiré.

### 5.4 Succès

```php
UPDATE password_resets SET used = 1 WHERE id = ?;                    // usage unique
UPDATE utilisateurs SET reset_attempts = 0, reset_lock_until = NULL WHERE email = ?;
unset($_SESSION['code_attempts']);
session_regenerate_id(true);                                         // anti-fixation
$_SESSION['reset_token'] = $row['token'];
header('Location: reset_password.php');
```

`session_regenerate_id(true)` change l'identifiant de session : c'est la protection
classique contre la fixation de session.

### 5.5 Échec

```php
$essaisConsommes++;
if ($essaisConsommes >= MAX_TENTATIVES) {
    UPDATE utilisateurs SET reset_attempts = 0,
           reset_lock_until = DATE_ADD(NOW(), INTERVAL 10 MINUTE) WHERE email = ?;
    UPDATE password_resets SET used = 1 WHERE email = ? AND used = 0;
    unset($_SESSION['reset_email'], $_SESSION['reset_token'], $_SESSION['code_attempts']);
    // message flash puis retour à l'étape 1
} else {
    UPDATE utilisateurs SET reset_attempts = ? WHERE email = ?;
}
```

Au troisième échec : blocage de 10 minutes, **tous** les codes en attente sont invalidés,
la session est vidée et l'utilisateur est renvoyé à l'étape 1.

L'interface affiche le nombre d'essais restants et désactive le formulaire pendant le blocage.

---

## 6. Étape 3 — `reset_password.php`

### 6.1 Garde d'accès

```php
if (empty($_SESSION['reset_email']) || empty($_SESSION['reset_token'])) {
    header('Location: forgot_password.php');
    exit;
}
```

Il faut avoir validé le code à l'étape 2. L'adresse e-mail vient uniquement de la session,
jamais d'un champ du formulaire : on ne peut pas réinitialiser le compte de quelqu'un d'autre
en modifiant le HTML.

### 6.2 Validation et enregistrement

```php
if (strlen($pass) < 8)                    $error = '...8 caractères minimum';
elseif ($pass !== $pass2)                 $error = '...ne correspondent pas';
else {
    $hash = password_hash($pass, PASSWORD_DEFAULT);
    UPDATE utilisateurs
       SET mot_de_passe = ?, reset_attempts = 0, reset_lock_until = NULL
     WHERE email = ?;
    unset($_SESSION['reset_email'], $_SESSION['reset_token']);
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
```

Le nouveau mot de passe est haché avec `password_hash()` (bcrypt par défaut). La session est
nettoyée et un nouveau jeton CSRF est généré : recharger la page ne permet plus de
réinitialiser une seconde fois.

---

## 7. Envoi de l'e-mail

`send_mail.php` → `sendVerificationCode($toEmail, $code)` :

```php
$mail->isSMTP();
$mail->Host       = MAIL_HOST;                          // .env
$mail->SMTPAuth   = true;
$mail->Username   = MAIL_USER;
$mail->Password   = MAIL_PASS;
$mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;        // SSL, pas STARTTLS
$mail->Port       = MAIL_PORT;                          // 465
$mail->CharSet    = 'UTF-8';
```

Les constantes `MAIL_*` sont définies dans `config.php` à partir du `.env` :

```dotenv
MAIL_HOST=smtp.gmail.com
MAIL_PORT=465
MAIL_USER=...
MAIL_PASS=...          # mot de passe d'application, jamais le mot de passe du compte
MAIL_FROM=...
MAIL_FROM_NAME="EST Dakhla"
APP_URL=http://localhost/gestion_notes
```

Le corps du message est en français, contient le code en gros caractères et rappelle la
validité de 15 minutes. En cas d'échec, `$GLOBALS['mailError']` et `error_log()` conservent
le détail pour `test_mail.php`, sans l'exposer à l'utilisateur.

> Le `.env` du projet contient de vrais identifiants SMTP. Ne le partagez pas et ne le
> versionnez pas.

---

## 8. Tableau des protections

| Menace | Contre-mesure | Localisation |
|---|---|---|
| Falsification de requête | Jeton CSRF vérifié (`hash_equals`) | 3 pages |
| Énumération de comptes | Message identique pour e-mail connu / inconnu | étape 1 |
| Inondation d'e-mails | 3/e-mail/h et 5/IP/h | étape 1 |
| Force brute du code | 3 essais → 10 min de blocage, en base | étape 2 |
| Code devinable | `random_int()` + 6 chiffres | étape 1 |
| Code réutilisé | `used = 1` dès la validation | étape 2 |
| Code périmé | `expires_at > NOW()`, 15 min | étape 2 |
| Anciens codes valides | Invalidés à chaque nouvelle demande | étape 1 |
| Fixation de session | `session_regenerate_id(true)` | étape 2 |
| Contournement par cookies | Compteurs stockés en base | étapes 1 et 2 |
| Décalage d'horloge | Délais calculés par MySQL | étapes 1 et 2 |
| Fuite de détails SMTP | `error_log()` uniquement | `send_mail.php` |

---

## 9. Parcours utilisateur

1. Sur `login.php`, cliquer sur **« Mot de passe oublié ? »**.
2. Saisir son adresse e-mail et valider.
3. Message affiché : *« Si cette adresse est enregistrée, un code de vérification vient de vous être envoyé. »*
4. Recevoir l'e-mail avec un code à 6 chiffres.
5. Saisir le code sur `verify_code.php`.
   - Erreur : le nombre d'essais restants est indiqué.
   - 3 erreurs : blocage de 10 minutes, retour à l'étape 1.
6. Choisir un nouveau mot de passe (8 caractères minimum) et le confirmer.
7. Message de succès, lien vers `login.php`.
8. Se connecter avec le nouveau mot de passe.

---

## 10. Points faibles identifiés

Ces points sont observés dans le code. Ils ne bloquent pas le fonctionnement mais méritent
d'être traités.

### 10.1 `session_version` non incrémenté — priorité haute

`reset_password.php` fait :

```sql
UPDATE utilisateurs SET mot_de_passe = ?, reset_attempts = 0, reset_lock_until = NULL WHERE email = ?
```

Il n'y a pas de `session_version = session_version + 1`. Or `includes/auth.php` vérifie ce
champ à chaque page : **une session volée reste valide après une réinitialisation**. Les autres
chemins le font correctement (`profil.php`, `utilisateurs/liste.php`, `deconnexion.php`).

Correctif :

```php
$pdo->prepare('UPDATE utilisateurs
               SET mot_de_passe = ?, session_version = session_version + 1,
                   reset_attempts = 0, reset_lock_until = NULL
               WHERE email = ?')->execute([$hash, $email]);
```

### 10.2 Aucune trace dans le journal d'audit

Aucun appel à `auditer()` dans les trois pages. Une réinitialisation n'apparaît donc pas
dans `logs_audit`, contrairement à la connexion, au changement de mot de passe via
`profil.php` ou à la saisie de notes.

### 10.3 `$_SESSION['code_attempts']` est du code mort

Écrit à l'étape 1 (`= 0`), supprimé à l'étape 2, **jamais lu**. Le vrai compteur est
`utilisateurs.reset_attempts`. Ces trois lignes peuvent être supprimées.

### 10.4 Le `token` n'est jamais vérifié contre la base

Il est généré, stocké dans `password_resets`, copié en session à l'étape 2, puis seulement
testé comme « non vide » à l'étape 3. Son rôle se limite donc à un drapeau de session.

### 10.5 Codes stockés en clair

`password_resets.code` contient le code OTP en clair. Une lecture de la table pendant la
fenêtre de 15 minutes permet de prendre la main sur un compte en cours de réinitialisation.
Un hash du code serait préférable.

### 10.6 Limitation par IP incomplète

Les lignes de `password_resets` ne sont créées que pour les e-mails existants. Une recherche
sur des adresses inexistantes n'est donc jamais comptée dans la limite de 5/IP/heure.

### 10.7 Oracle temporel

Une adresse inconnue renvoie immédiatement ; une adresse connue déclenche l'envoi SMTP
(~1 seconde). Le message identique ne suffit pas à masquer l'existence du compte.

### 10.8 Longueur minimale incohérente

8 caractères dans `reset_password.php`, mais `minlength="6"` dans `utilisateurs/liste.php`
pour la création et la réinitialisation par l'administrateur.

### 10.9 Pas de purge de `password_resets`

La table ne fait que grandir ; il n'existe pas d'index unique par e-mail. Un nettoyage
périodique des lignes expirées est recommandé.

---

## 11. Comment tester

### 11.1 Test manuel

1. Aller sur `http://localhost/gestion_notes/login.php` → « Mot de passe oublié ? ».
2. Saisir `administrateur@edu.uiz.ac.ma`.
3. Si l'e-mail n'arrive pas, lancer `test_mail.php` (affiche `$mail->ErrorInfo`).
4. Saisir le code reçu, puis un nouveau mot de passe.
5. Vérifier la connexion avec le nouveau mot de passe.

### 11.2 Inspection en base

```sql
-- Codes en attente
SELECT email, code, used, expires_at, created_at
FROM password_resets ORDER BY id DESC LIMIT 5;

-- État du compte
SELECT email, reset_attempts, reset_lock_until, session_version
FROM utilisateurs WHERE email = 'administrateur@edu.uiz.ac.ma';
```

### 11.3 Scénarios à couvrir

| Scénario | Résultat attendu |
|---|---|
| E-mail inexistant | Même message que pour un e-mail existant, aucun envoi |
| 4 demandes en une heure | Message « Trop de tentatives » |
| Code erroné | Compteur d'essais restants décrémenté |
| 3 codes erronés | Blocage 10 min + redirection vers l'étape 1 |
| Code expiré après 15 min | « Code incorrect ou expiré » |
| Deux demandes successives | Seul le dernier code fonctionne |
| Accès direct à `reset_password.php` sans session | Redirection vers `forgot_password.php` |
| Rechargement de `reset_password.php` après succès | Redirection vers l'étape 1 |

### 11.4 Modifier les paramètres

| Paramètre | Fichier |
|---|---|
| Durée de validité (15 min) | `forgot_password.php` (`15 * 60`), `send_mail.php`, `verify_code.php` |
| Nombre d'essais (3) | `verify_code.php` (`MAX_TENTATIVES`) |
| Durée de blocage (10 min) | `verify_code.php` (`BLOCAGE_MINUTES`) |
| Limites de débit | `forgot_password.php` (`>= 3`, `>= 5`) |
| Configuration SMTP | `.env` |

---

## 12. Annexe — correspondance code / comportement

| Ligne / fonction | Comportement observé |
|---|---|
| `forgot_password.php` — `filter_var()` | Refuse une adresse mal formée avant toute requête |
| `forgot_password.php` — `COUNT(*) ... 1 HOUR` | 3 demandes par e-mail, 5 par IP |
| `forgot_password.php` — `TIMESTAMPDIFF` | Délai calculé par MySQL |
| `forgot_password.php` — `random_int()` | Code imprévisible |
| `forgot_password.php` — `UPDATE used = 1` | Un seul code actif par adresse |
| `send_mail.php` — `ENCRYPTION_SMTPS` | SMTP SSL sur le port 465 |
| `verify_code.php` — `used = 0 AND expires_at > NOW()` | Code à usage unique et non expiré |
| `verify_code.php` — `session_regenerate_id(true)` | Protection contre la fixation de session |
| `verify_code.php` — `DATE_ADD(NOW(), INTERVAL 10 MINUTE)` | Blocage après 3 erreurs |
| `reset_password.php` — `WHERE email = ?` | Adresse issue de la session, pas du formulaire |
| `reset_password.php` — `password_hash()` | Mot de passe jamais stocké en clair |

---

## 13. Explication du code, instruction par instruction

Cette section commente les instructions réelles des trois pages. Les extraits sont fidèles
au source ; seul le formatage a été ajusté pour la lisibilité.

### 13.1 `forgot_password.php` — étape 1

| Instruction (extrait du code) | Explication |
|---|---|
| `require_once __DIR__ . '/includes/auth.php';` | Première ligne obligatoire : ouvre la session (`HttpOnly`, `SameSite=Lax`), crée `$pdo`, charge `e()`, `url()`, `csrf_champ()`. |
| `require_once __DIR__ . '/send_mail.php';` | Charge PHPMailer et rend `sendVerificationCode()` disponible. |
| `$error = ''; $success = '';` | Deux variables de sortie. `$error` (rouge) et `$success` (vert) sont affichées plus bas dans le HTML. |
| `if ($_SERVER['REQUEST_METHOD'] === 'POST') {` | Tout le traitement est ignoré lors d'un simple affichage de la page. |
| `hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')` | Compare le jeton en temps constant (résistant aux attaques par timing). Le `?? ''` évite un avertissement si le champ est absent. |
| `$email = trim($_POST['email'] ?? '');` | Supprime les espaces parasites saisis autour de l'adresse. |
| `$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';` | Adresse IP conservée dans `password_resets.ip` pour la limite de 5 demandes/heure. |
| `filter_var($email, FILTER_VALIDATE_EMAIL)` | Valide le format de l'e-mail avant toute requête SQL. |
| `SELECT COUNT(*) FROM password_resets WHERE email = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)` | Première limite : 3 demandes maximum pour la même adresse en une heure. |
| `SELECT COUNT(*) FROM password_resets WHERE ip = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)` | Deuxième limite : 5 demandes maximum par IP en une heure. |
| `if ($perEmail >= 3 \|\| $perIp >= 5)` | Si une limite est atteinte, aucune requête utilisateur n'est faite : on sort directement avec un message. |
| `TIMESTAMPDIFF(SECOND, NOW(), reset_lock_until) AS reste` | Calcule le temps de blocage restant **côté MySQL**, ce qui évite les décalages de fuseau entre PHP et la base. |
| `$user = $stmt->fetch();` | La requête est préparée : l'adresse saisie ne peut pas modifier la requête (injection SQL impossible). |
| `if (!$user) { $success = 'Si cette adresse est enregistrée, …'; }` | **Anti-énumération** : même texte que dans le cas normal, aucun e-mail n'est envoyé. |
| `elseif ($secondesRestantes > 0)` | Si un blocage est en cours, on refuse le renvoi d'un code et on affiche le décompte en minutes (`ceil`). |
| `str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT)` | Génère un code imprévisible, complété à gauche par des zéros pour obtenir exactement 6 caractères. |
| `bin2hex(random_bytes(32))` | Jeton de 64 caractères hexadécimaux, lui aussi issu d'une source cryptographique. |
| `date('Y-m-d H:i:s', time() + 15 * 60)` | Date d'expiration : 15 minutes après la demande. |
| `UPDATE password_resets SET used = 1 WHERE email = ? AND used = 0` | Invalide tous les codes encore actifs de cette adresse : seul le nouveau sera accepté. |
| `INSERT INTO password_resets (email, token, code, ip, expires_at) VALUES (?, ?, ?, ?, ?)` | Enregistre le nouveau code. Les cinq valeurs sont passées en paramètres liés. |
| `if (sendVerificationCode($email, $code))` | Le code n'est réellement activé (session + redirection) que si l'envoi SMTP a réussi. |
| `$_SESSION['reset_email'] = $email;` | Mémorise l'adresse : c'est la clé utilisée par les étapes 2 et 3. |
| `$_SESSION['code_attempts'] = 0;` | Remise à zéro **inutile** : cette variable n'est jamais lue ailleurs (voir §10.3). |
| `header('Location: verify_code.php'); exit;` | Redirection puis arrêt immédiat du script. |
| `$error = "Impossible d'envoyer le code…";` | Message volontairement vague : `$mail->ErrorInfo` reste dans les logs. |
| `csrf_champ();` | Crée le jeton s'il n'existe pas déjà, et le renvoie pour le formulaire. |

### 13.2 `verify_code.php` — étape 2

| Instruction (extrait du code) | Explication |
|---|---|
| `if (empty($_SESSION['reset_email'])) { header('Location: forgot_password.php'); exit; }` | Garde d'accès : sans demande en cours, retour à l'étape 1. |
| `const MAX_TENTATIVES = 3; const BLOCAGE_MINUTES = 10;` | Les deux règles anti-brute-force, définies une seule fois en haut de page. |
| `$email = $_SESSION['reset_email'];` | L'adresse vient de la session, jamais du formulaire. |
| `SELECT reset_attempts, TIMESTAMPDIFF(SECOND, NOW(), reset_lock_until) AS reste FROM utilisateurs WHERE email = ?` | Lit l'état du compte. Le compteur est **en base**, pas en session. |
| `$etat = $stmt->fetch() ?: ['reset_attempts' => 0, 'reste' => null];` | Valeurs par défaut si le compte a disparu entre-temps : évite les indexes indéfinis. |
| `$verrouille = $secondesRestantes > 0;` | Transforme le délai en booléen utilisé pour désactiver le formulaire. |
| `$restantes = max(0, MAX_TENTATIVES - $essaisConsommes);` | Nombre d'essais affiché à l'utilisateur, plancher à 0. |
| `if ($verrouille) { $error = …; }` | Pendant le blocage, aucun code n'est même vérifié. |
| `preg_match('/^\d{6}$/', $code)` | Le code doit être exactement six chiffres — rien d'autre. |
| `WHERE email = ? AND code = ? AND used = 0 AND expires_at > NOW() ORDER BY id DESC LIMIT 1` | Quatre conditions cumulées : bonne adresse, bon code, non consommé, non expiré. Le `ORDER BY … DESC` prend le plus récent si plusieurs lignes existent. |
| `UPDATE password_resets SET used = 1 WHERE id = ?` | Le code devient inutilisable immédiatement (usage unique). |
| `UPDATE utilisateurs SET reset_attempts = 0, reset_lock_until = NULL WHERE email = ?` | Succès : on efface l'historique d'échecs et le verrou. |
| `unset($_SESSION['code_attempts']);` | Nettoyage d'une variable devenue inutile. |
| `session_regenerate_id(true);` | Change l'identifiant de session et détruit l'ancien : protection contre la fixation de session. |
| `$_SESSION['reset_token'] = $row['token'];` | Le jeton de la ligne est conservé en session pour l'étape 3. |
| `$essaisConsommes++;` | Chaque code erroné incrémente le compteur **en mémoire**, puis en base plus bas. |
| `DATE_ADD(NOW(), INTERVAL ' . BLOCAGE_MINUTES . ' MINUTE)` | Au 3ᵉ échec, verrouille le compte pour 10 minutes. La constante est concaténée dans une requête préparée : aucune donnée utilisateur n'est injectée ici. |
| `UPDATE password_resets SET used = 1 WHERE email = ? AND used = 0` | Tous les codes en attente sont invalidés lors du blocage. |
| `unset($_SESSION['reset_email'], $_SESSION['reset_token'], …)` | La session est vidée : il faut recommencer depuis l'étape 1. |
| `$_SESSION['messages'][] = [ 'type' => 'erreur', … ];` | Message flash affiché une seule fois par `afficher_messages()` sur la page suivante. |
| `$pdo->prepare('UPDATE utilisateurs SET reset_attempts = ? WHERE email = ?')` | Enregistre le nouveau compteur pour les échecs 1 et 2. |
| `$error = 'Code incorrect ou expiré. Il vous reste …';` | Message distinct pour un code invalide et pour un code expiré — volontaire, l'utilisateur doit savoir qu'il peut en demander un autre. |

### 13.3 `reset_password.php` — étape 3

| Instruction (extrait du code) | Explication |
|---|---|
| `if (empty($_SESSION['reset_email']) \|\| empty($_SESSION['reset_token']))` | Double garde : il faut avoir demandé un code **et** l'avoir validé. |
| `$email = $_SESSION['reset_email'];` | L'adresse cible vient de la session, pas d'un champ caché modifiable. |
| `hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')` | Le formulaire est protégé comme les deux autres étapes. |
| `$pass = $_POST['password'] ?? ''; $pass2 = $_POST['password2'] ?? '';` | Les deux saisies ; `?? ''` évite les avertissements si un champ manque. |
| `if (strlen($pass) < 8)` | Longueur minimale, vérifiée côté serveur (`minlength="8"` côté HTML n'est qu'une aide). |
| `elseif ($pass !== $pass2)` | Comparaison stricte des deux mots de passe. |
| `$hash = password_hash($pass, PASSWORD_DEFAULT);` | Hachage avec bcrypt ; le mot de passe en clair n'est jamais stocké. |
| `UPDATE utilisateurs SET mot_de_passe = ?, reset_attempts = 0, reset_lock_until = NULL WHERE email = ?` | Enregistre le hash et remet à zéro l'état de réinitialisation. **Note : `session_version` n'est pas incrémenté ici** (§10.1). |
| `unset($_SESSION['reset_email'], $_SESSION['reset_token']);` | Le droit de réinitialiser est supprimé : recharger la page redirige vers l'étape 1. |
| `$_SESSION['csrf'] = bin2hex(random_bytes(32));` | Nouveau jeton CSRF après la fin du parcours. |
| `$termine = true;` | Bascule l'affichage vers l'écran « Mot de passe modifié » avec le lien de connexion. |

### 13.4 `send_mail.php` — fonction `sendVerificationCode()`

| Instruction (extrait du code) | Explication |
|---|---|
| `$GLOBALS['mailError'] = '';` | Remet à zéro la dernière erreur conservée pour `test_mail.php`. |
| `$mail = new PHPMailer(true);` | Le paramètre `true` active les exceptions : une erreur SMTP lève une exception au lieu de renvoyer `false`. |
| `$mail->isSMTP();` | Utilise SMTP au lieu de la fonction `mail()` de PHP. |
| `$mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;` | Chiffrement SSL (port 465), et non STARTTLS (port 587). |
| `$mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);` | Expéditeur lu dans le `.env` via `config.php`. |
| `$mail->addAddress($toEmail);` | Destinataire : l'adresse saisie à l'étape 1. |
| `$mail->isHTML(true);` | Le corps est un e-mail HTML ; `$mail->AltBody` fournit la version texte. |
| `htmlspecialchars($code, ENT_QUOTES, 'UTF-8')` | Le code est échappé avant insertion dans le HTML — ici c'est un nombre, mais l'habitude est bonne. |
| `$mail->send(); return true;` | Retourne `true` uniquement si le serveur SMTP a accepté le message. |
| `catch (Exception $e) { $GLOBALS['mailError'] = $mail->ErrorInfo; error_log(...); return false; }` | Le détail technique va dans les logs serveur ; l'appelant n'affiche qu'un message générique. |

### 13.5 Ce que fait `config.php` pour ce parcours

```php
$dotenv = Dotenv::createImmutable(__DIR__);
$dotenv->safeLoad();
define('MAIL_HOST',      $_ENV['MAIL_HOST']      ?? 'smtp.gmail.com');
define('MAIL_PORT',      (int)($_ENV['MAIL_PORT'] ?? 465));
define('MAIL_USER',      $_ENV['MAIL_USER']      ?? '');
define('MAIL_PASS',      $_ENV['MAIL_PASS']      ?? '');
define('APP_URL',        $_ENV['APP_URL']        ?? 'http://localhost/gestion_notes');
```

`safeLoad()` ne fait pas planter l'application si le `.env` est absent ou mal formaté : les
valeurs par défaut prennent le relais. Les mots de passe ne sont jamais écrits en dur dans
`send_mail.php` — ils viennent exclusivement du `.env`.

---

*Document établi à partir de l'analyse du code source. Aucun comportement décrit ici n'est
supposé : chaque affirmation correspond à une instruction présente dans les fichiers cités.*
