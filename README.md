# 🎓 Gestion des notes — EST Dakhla

Application web de gestion pédagogique pour l'**École Supérieure de Technologie de Dakhla**
(Université Ibn Zohr) : filières, modules, étudiants, notes, absences, relevés et comptes
utilisateurs.

![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-8.0%2B-4479A1?logo=mysql&logoColor=white)
![Composer](https://img.shields.io/badge/Composer-2.x-885630?logo=composer&logoColor=white)

---

## Sommaire

- [Présentation](#présentation)
- [Fonctionnalités](#fonctionnalités)
- [Stack technique](#stack-technique)
- [Structure du projet](#structure-du-projet)
- [Prérequis](#prérequis)
- [Installation](#installation)
- [Base de données](#base-de-données)
- [Configuration `.env`](#configuration-env)
- [Comptes de démonstration](#comptes-de-démonstration)
- [Utilisation](#utilisation)
- [Règles de gestion](#règles-de-gestion)
- [Réinitialisation du mot de passe](#réinitialisation-du-mot-de-passe)
- [Envoi des e-mails (SMTP)](#envoi-des-e-mails-smtp)
- [Sécurité](#sécurité)
- [Dépannage](#dépannage)
- [Tests fonctionnels](#tests-fonctionnels)
- [Maintenance](#maintenance)
- [Déploiement en production](#déploiement-en-production)
- [Rapport de projet](#rapport-de-projet)
- [Licence](#licence)

---

## Présentation

**Gestion des notes** est une application PHP/MySQL conçue pour fonctionner sous **XAMPP**.
Elle couvre l'ensemble du parcours pédagogique :

- gestion des **filières** (DUT et Bachelor) et des **modules** avec coefficients ;
- gestion des **étudiants** et de leurs comptes ;
- **saisie des notes** en session normale et en rattrapage ;
- **import/export CSV** des notes ;
- **relevés de notes** consultables, imprimables et exportables en **PDF** et **CSV** ;
- suivi des **absences et retards** ;
- **tableau de bord** avec indicateurs et graphiques ;
- **réinitialisation du mot de passe par code OTP** envoyé par e-mail (Brevo ou Gmail).

L'interface est responsive (mobile/tablette) et propose trois espaces distincts :
**administrateur**, **enseignant** et **étudiant**.

---

## Fonctionnalités

### Accès par rôle

| Rôle | Fonctionnalités |
|---|---|
| **Administrateur** | Tableau de bord, CRUD étudiants, filières, modules et utilisateurs, saisie/import/export des notes, absences, relevés de tous les étudiants, réinitialisation des mots de passe |
| **Enseignant** | Tableau de bord, consultation des étudiants (lecture seule), saisie et import des notes **de ses modules uniquement**, export CSV, absences de ses modules, relevés |
| **Étudiant** | Son relevé de notes (écran, impression, CSV, PDF), ses absences, son profil et le changement de son mot de passe |

### Fonctions transverses

- **Tableau de bord** : nombre d'étudiants, modules, filières et notes ; moyennes par filière
  et par module ; taux de réussite ; répartition des décisions ; classement. Les données sont
  également exposées en JSON par `dashboard/api.php` pour le rafraîchissement dynamique.
- **Import massif de notes** par CSV (`notes/import.php`), avec vérification du CNE, du
  semestre et des droits de l'enseignant.
- **Export CSV** filtré par filière, module et semestre (`notes/export.php`).
- **Relevé de notes** par semestre : DUT **S1–S4**, Bachelor **S5–S6**, avec moyenne générale,
  mention, rang et décision (`releve.php`).
- **Notification e-mail** de l'étudiant lors de la saisie d'une nouvelle note (une seule fois
  par note ; le champ `notes.notifie` évite les doublons).
- **Inscription publique** d'un étudiant (`inscription.php`) : crée la fiche étudiant et le
  compte utilisateur associé, avec le rôle `etudiant` forcé.
- **Journal d'audit** : les actions sensibles sont enregistrées dans la table `logs_audit`
  (utilisateur, action, table concernée, IP, date).
- **Script de pré-remplissage** des notes (`scripts/remplir_notes.php`).

---

## Stack technique

| Élément | Version / choix |
|---|---|
| Langage | PHP **8.0+** (testé avec PHP 8.5) |
| Base de données | MySQL 8 ou MariaDB 10.4+ |
| Accès aux données | **PDO** (requêtes préparées, `ATTR_EMULATE_PREPARES = false`) |
| Front-end | HTML5, CSS3, JavaScript vanilla (aucun framework) |
| E-mails | **PHPMailer 7** (SMTP SSL) |
| PDF | **Dompdf 3** |
| Configuration | **phpdotenv 5** (fichier `.env`) |
| Gestionnaire de dépendances | **Composer** |
| Serveur local | **XAMPP** (Apache + MySQL/MariaDB) |

---

## Structure du projet

```text
gestion_notes/
├── absences/
│   ├── liste.php              Consultation des absences et retards
│   └── saisie.php             Saisie par module / semestre / date
├── assets/
│   ├── css/
│   │   ├── style.css          Feuille de style principale
│   │   └── dashboard.css      Styles spécifiques au tableau de bord
│   ├── img/                   Logo, bandeau et image d'accueil
│   └── js/
│       ├── script.js          Menu mobile, confirmations, interactions
│       └── dashboard.js       Graphiques, filtres, matrice, auto-rafraîchissement
├── config/
│   ├── connexion.php          Session sécurisée + PDO + BASE_URL
│   └── openai.php             Client OpenAI optionnel (non requis)
├── dashboard/
│   └── api.php                API JSON du tableau de bord (utilise dashboard_data())
├── database/
│   └── schema.sql             Schéma SQL complet (base + 8 tables)
├── etudiants/
│   ├── ajouter.php            Ajout (admin)
│   ├── liste.php              Recherche + filtre par filière
│   ├── modifier.php           Modification (admin)
│   ├── supprimer.php          Suppression en POST (admin)
│   └── _formulaire.php        Formulaire partagé
├── filieres/                  Liste, modification, suppression
├── includes/
│   ├── auth.php               exiger_connexion(), exiger_role()
│   ├── dashboard_data.php     Données du tableau de bord (source unique)
│   ├── dashboard/             Partiels HTML du tableau de bord
│   │   ├── intro.php          En-tête de page
│   │   ├── kpi.php            Cartes d'indicateurs
│   │   ├── graphiques.php     Quatre graphiques Chart.js
│   │   ├── tableaux.php       Moyennes par module et top 5
│   │   ├── alertes.php        Notes manquantes + actions rapides
│   │   └── matrice.php        Matrice des notes de tous les étudiants
│   ├── fonctions.php          e(), url(), CSRF, audit, calculs, décision
│   ├── notes_utils.php        Semestres, mentions, classement
│   ├── releve_html.php        Fragment HTML du relevé (écran/PDF)
│   ├── header.php             En-tête et navigation
│   └── footer.php             Pied de page
├── modules/                   Liste, modification, suppression
├── notes/
│   ├── saisie.php             Saisie / modification / suppression
│   ├── import.php             Import CSV
│   └── export.php             Export CSV
├── rapport/                   Rapport de projet (PDF, DOCX, scripts Python)
├── scripts/
│   └── remplir_notes.php      Pré-remplissage des notes manquantes
├── utilisateurs/              Gestion des comptes (admin)
├── vendor/                    Dépendances Composer (généré)
├── config.php                 Chargement .env + PDO + constantes e-mail
├── dashboard.php              Tableau de bord (orchestrateur : données + partiels)
├── index.php                  Redirection accueil
├── login.php / logout.php     Connexion / déconnexion
├── inscription.php            Création de compte étudiant
├── profil.php                 Profil + changement de mot de passe
├── releve.php                 Relevé de notes (HTML, CSV, PDF)
├── forgot_password.php        Étape 1 : demande du code OTP
├── verify_code.php            Étape 2 : vérification du code
├── reset_password.php         Étape 3 : nouveau mot de passe
├── send_mail.php              Envoi SMTP (PHPMailer)
├── test_mail.php              Test SMTP (à supprimer en production)
├── .env.example               Modèle de configuration (à copier en .env)
├── .gitignore                 Exclut .env et vendor/
├── composer.json / composer.lock
└── README.md
```

> **Architecture du tableau de bord** : `dashboard.php` ne contient ni SQL, ni HTML de
> panneau, ni JavaScript. Il contrôle l'accès, appelle `dashboard_data()` puis assemble les
> six partiels de `includes/dashboard/`. `dashboard/api.php` appelle la même fonction : les
> indicateurs affichés au chargement et après le rafraîchissement de 30 s sont donc
> identiques. Le JavaScript est dans `assets/js/dashboard.js`, les styles spécifiques dans
> `assets/css/dashboard.css`.

---

## Prérequis

- **PHP 8.0 ou supérieur** avec les extensions :
  `pdo_mysql`, `mbstring`, `openssl`, `dom`, `libxml`, `fileinfo`.
- **MySQL 8** ou **MariaDB 10.4+**.
- **Composer 2**.
- **XAMPP** (ou équivalent Apache + MySQL) pour le développement local.
- Un compte **Brevo** (recommandé) ou **Gmail** avec validation en deux étapes pour l'envoi
  des codes OTP.

> Sous XAMPP, les extensions PHP se vérifient dans `php.ini` (fichier
> `C:\xampp\php\php.ini`) : retirez le `;` devant `extension=pdo_mysql`, `extension=mbstring`,
> `extension=openssl` et `extension=fileinfo` si nécessaire.

---

## Installation

### 1. Placer le projet

Copiez le dossier `gestion_notes` dans le répertoire web de XAMPP :

```text
C:\xampp\htdocs\gestion_notes
```

Démarrez **Apache** et **MySQL** depuis le panneau de contrôle XAMPP.

### 2. Installer les dépendances

À la racine du projet :

```bash
composer install
```

Cela crée le dossier `vendor/` et installe PHPMailer, Dompdf et phpdotenv.

### 3. Créer la base de données

Le schéma complet (base + 8 tables) est fourni dans `database/schema.sql`. Importez-le
une seule fois sur une base vide, depuis phpMyAdmin (<http://localhost/phpmyadmin>,
onglet **Importer**) ou en ligne de commande :

```bash
mysql -u root -p < database/schema.sql
```

Le détail des tables est également disponible dans la section
[Base de données](#base-de-données).

### 4. Créer le fichier `.env`

Copiez le modèle `.env.example` en `.env` à la racine du projet, puis renseignez vos valeurs
(base de données, SMTP) :

```bash
copy .env.example .env
```

Le détail des variables est dans la section [Configuration `.env`](#configuration-env).
Ce fichier **ne doit jamais être versionné** (il figure déjà dans `.gitignore`).

### 5. Créer le premier administrateur

Si vous partez d'une base vide, créez un compte administrateur. Générez d'abord un hash :

```bash
php -r "echo password_hash('VotreMotDePasse', PASSWORD_DEFAULT), PHP_EOL;"
```

Puis exécutez la requête en remplaçant `<HASH>` :

```sql
INSERT INTO utilisateurs (nom, email, mot_de_passe, role)
VALUES ('Administrateur', 'admin@example.com', '<HASH>', 'admin');
```

> Si vous utilisez la base de démonstration déjà installée sur ce poste, des comptes prêts à
> l'emploi existent (voir [Comptes de démonstration](#comptes-de-démonstration)).

### 6. Lancer l'application

Ouvrez : <http://localhost/gestion_notes>

L'URL de base est calculée automatiquement à partir du chemin du projet. Si le projet est
placé ailleurs, adaptez `APP_URL` dans `.env`.

---

## Base de données

### Tables

| Table | Rôle |
|---|---|
| `filieres` | Filières DUT / Bachelor |
| `etudiants` | Fiches étudiants (CNE, identité, filière) |
| `utilisateurs` | Comptes (admin, enseignant, étudiant) |
| `modules` | Modules, coefficients et enseignant affecté |
| `notes` | Notes par étudiant, module, semestre et session |
| `absences` | Absences et retards |
| `password_resets` | Codes OTP de réinitialisation |
| `logs_audit` | Journal des actions sensibles |

### Schéma SQL complet

```sql
CREATE DATABASE IF NOT EXISTS gestion_notes
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE gestion_notes;

-- ------------------------------------------------------------
-- Filières
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS filieres (
  id     INT(11) NOT NULL AUTO_INCREMENT,
  nom    VARCHAR(100) NOT NULL,
  type   ENUM('DUT','BACHELOR') NOT NULL DEFAULT 'DUT',
  PRIMARY KEY (id),
  UNIQUE KEY nom (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Étudiants
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS etudiants (
  id             INT(11) NOT NULL AUTO_INCREMENT,
  cne            VARCHAR(20) NOT NULL,
  nom            VARCHAR(50) NOT NULL,
  prenom         VARCHAR(50) NOT NULL,
  date_naissance DATE DEFAULT NULL,
  email          VARCHAR(100) DEFAULT NULL,
  filiere_id     INT(11) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY cne (cne),
  KEY filiere_id (filiere_id),
  CONSTRAINT etudiants_ibfk_1
    FOREIGN KEY (filiere_id) REFERENCES filieres (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Utilisateurs
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS utilisateurs (
  id                INT(11) NOT NULL AUTO_INCREMENT,
  nom               VARCHAR(100) NOT NULL,
  email             VARCHAR(100) NOT NULL,
  mot_de_passe      VARCHAR(255) NOT NULL,
  role              ENUM('admin','enseignant','etudiant') NOT NULL DEFAULT 'enseignant',
  etudiant_id       INT(11) DEFAULT NULL,
  failed_attempts   INT(11) NOT NULL DEFAULT 0,
  lock_until        DATETIME DEFAULT NULL,
  reset_attempts    TINYINT(3) UNSIGNED NOT NULL DEFAULT 0,
  reset_lock_until  DATETIME DEFAULT NULL,
  session_version   INT(10) UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY email (email),
  KEY etudiant_id (etudiant_id),
  CONSTRAINT utilisateurs_ibfk_1
    FOREIGN KEY (etudiant_id) REFERENCES etudiants (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Modules
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS modules (
  id            INT(11) NOT NULL AUTO_INCREMENT,
  nom           VARCHAR(100) NOT NULL,
  coefficient   DECIMAL(3,1) NOT NULL DEFAULT 1.0,
  filiere_id    INT(11) NOT NULL,
  enseignant_id INT(11) DEFAULT NULL,
  PRIMARY KEY (id),
  KEY filiere_id (filiere_id),
  KEY enseignant_id (enseignant_id),
  CONSTRAINT modules_ibfk_1
    FOREIGN KEY (filiere_id) REFERENCES filieres (id) ON DELETE CASCADE,
  CONSTRAINT modules_ibfk_2
    FOREIGN KEY (enseignant_id) REFERENCES utilisateurs (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Notes
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS notes (
  id          INT(11) NOT NULL AUTO_INCREMENT,
  etudiant_id INT(11) NOT NULL,
  module_id   INT(11) NOT NULL,
  semestre    ENUM('S1','S2','S3','S4','S5','S6') NOT NULL DEFAULT 'S1',
  valeur      DECIMAL(4,2) NOT NULL CHECK (valeur BETWEEN 0 AND 20),
  session     ENUM('normale','rattrapage') NOT NULL DEFAULT 'normale',
  notifie     TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY unik_note (etudiant_id, module_id, semestre, session),
  KEY module_id (module_id),
  CONSTRAINT notes_ibfk_1
    FOREIGN KEY (etudiant_id) REFERENCES etudiants (id) ON DELETE CASCADE,
  CONSTRAINT notes_ibfk_2
    FOREIGN KEY (module_id) REFERENCES modules (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Absences et retards
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS absences (
  id            INT(11) NOT NULL AUTO_INCREMENT,
  etudiant_id   INT(11) NOT NULL,
  module_id     INT(11) NOT NULL,
  semestre      ENUM('S1','S2','S3','S4','S5','S6') NOT NULL,
  date_absence  DATE NOT NULL,
  type          ENUM('absence','retard') NOT NULL DEFAULT 'absence',
  motif         VARCHAR(255) DEFAULT NULL,
  enseignant_id INT(11) DEFAULT NULL,
  created_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY etudiant_id (etudiant_id),
  KEY module_id (module_id),
  KEY date_absence (date_absence),
  KEY fk_abs_ens (enseignant_id),
  CONSTRAINT fk_abs_ens
    FOREIGN KEY (enseignant_id) REFERENCES utilisateurs (id) ON DELETE SET NULL,
  CONSTRAINT fk_abs_etu
    FOREIGN KEY (etudiant_id) REFERENCES etudiants (id) ON DELETE CASCADE,
  CONSTRAINT fk_abs_mod
    FOREIGN KEY (module_id) REFERENCES modules (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Codes de réinitialisation du mot de passe
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS password_resets (
  id         INT(11) NOT NULL AUTO_INCREMENT,
  email      VARCHAR(255) NOT NULL,
  token      VARCHAR(255) NOT NULL,
  code       VARCHAR(6) NOT NULL,
  ip         VARCHAR(45) DEFAULT NULL,
  expires_at DATETIME NOT NULL,
  used       TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY email (email),
  KEY ip (ip),
  KEY expires_at (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Journal d'audit
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS logs_audit (
  id                INT(11) NOT NULL AUTO_INCREMENT,
  utilisateur_id    INT(11) DEFAULT NULL,
  action            VARCHAR(50) NOT NULL,
  table_concernee   VARCHAR(50) NOT NULL,
  enregistrement_id INT(11) DEFAULT NULL,
  details           TEXT DEFAULT NULL,
  adresse_ip        VARCHAR(45) NOT NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_utilisateur (utilisateur_id),
  KEY idx_action (action),
  KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
```

> **Remarque** : une note à `0` est considérée par l'application comme « non évaluée » et
> ignorée dans les moyennes. Le script `scripts/remplir_notes.php` utilise cette convention
> pour créer les lignes manquantes.

---

## Configuration `.env`

Créez un fichier `.env` à la racine (même dossier que `composer.json`) :

```env
# --- Application ---
APP_URL=http://localhost/gestion_notes
APP_DEBUG=1

# --- Base de données ---
DB_HOST=localhost
DB_NAME=gestion_notes
DB_USER=root
DB_PASS=

# --- SMTP (Brevo recommandé) ---
MAIL_HOST=smtp-relay.brevo.com
MAIL_PORT=465
MAIL_USER=votre_compte@example.com
MAIL_PASS=VOTRE_CLE_SMTP
MAIL_FROM=expediteur_verifie@example.com
MAIL_FROM_NAME="EST Dakhla"

# --- Optionnel (config/openai.php) ---
OPENAI_API_KEY=
```

Points importants :

- `MAIL_PORT=465` : le code utilise **SMTPS (SSL)**. Le port 587 en STARTTLS n'est pas géré.
- Les valeurs contenant des espaces doivent être entre guillemets
  (`MAIL_FROM_NAME="EST Dakhla"`), sinon phpdotenv échoue.
- `APP_DEBUG=0` en production : les erreurs ne sont alors plus affichées, seulement journalisées.
- En cas de `.env` absent ou mal formé, l'application **ne s'arrête pas** : `safeLoad()` est
  utilisé et des valeurs par défaut s'appliquent.
- Ne versionnez jamais `.env` : ajoutez-le à votre `.gitignore` avec `vendor/` et `*.log`.

---

## Comptes de démonstration

Si la base de démonstration utilisée pour le développement est présente, elle contient les
comptes suivants :

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur | `administrateur@edu.uiz.ac.ma` | `admin123` |
| Enseignant | `el.idrissi@edu.uiz.ac.ma` | `prof123` |
| Étudiant | `sara.alaoui@edu.uiz.ac.ma` | `etud123` |

> ⚠️ **À modifier avant toute mise en ligne.** Ces comptes n'existent pas sur une base vide :
> dans ce cas, créez l'administrateur comme indiqué plus haut.

---

## Utilisation

### Administrateur

1. Se connecter avec le compte admin.
2. Créer les **filières** (`filieres/liste.php`) : nom + type DUT ou Bachelor.
3. Créer les **modules** (`modules/liste.php`) : nom, coefficient, filière et enseignant.
4. Ajouter les **étudiants** (`etudiants/ajouter.php`) : CNE, identité, e-mail, filière.
5. Créer les **comptes** (`utilisateurs/liste.php`) : rôle, e-mail, mot de passe, et lier les
   comptes étudiants à leur fiche.
6. Saisir les notes (`notes/saisie.php`) ou importer un CSV (`notes/import.php`).
7. Consulter les relevés (`releve.php?id=NUMERO`), le tableau de bord et les absences.

### Enseignant

- Voit uniquement les modules qui lui sont affectés.
- Peut saisir, modifier, supprimer les notes de ces modules et importer un CSV.
- Peut consulter les étudiants et saisir les absences de ses modules.
- Ne peut pas gérer les filières, modules, utilisateurs ni supprimer un étudiant.

### Étudiant

- Accède directement à **son** relevé (`releve.php`), sans pouvoir consulter celui d'un autre.
- Consulte ses absences et met à jour son profil.
- Peut exporter son relevé en **CSV** ou **PDF** et l'imprimer.

### Format d'import CSV

Séparateur point-virgule, encodage UTF-8, en-tête facultatif :

```csv
cne;semestre;module;session;valeur
R100001;S2;Programmation PHP;normale;14.5
R100001;S2;Programmation PHP;rattrapage;12
```

- `semestre` : `S1` à `S4` pour un DUT, `S5`/`S6` pour un Bachelor.
- `session` : `normale` ou `rattrapage`.
- `valeur` : nombre entre `0` et `20` (virgule ou point accepté).
- Un enseignant ne peut importer que pour ses propres modules.

### Script de pré-remplissage

Pour créer les notes manquantes (valeur `0` = non évaluée) :

```bash
php scripts/remplir_notes.php          # valeur 0, sans écraser l'existant
php scripts/remplir_notes.php 10       # valeur 10
php scripts/remplir_notes.php 0 --force # écrase aussi les notes existantes
```

---

## Règles de gestion

- **Notes** : comprises entre **0 et 20**, validées côté JavaScript, PHP **et** SQL
  (`CHECK`). Une note vide supprime la note correspondante.
- **Unicité** : une seule note par `étudiant + module + semestre + session`.
- **Semestres** : DUT = `S1`–`S4`, Bachelor = `S5`–`S6`.
- **Note retenue** : meilleure note entre session normale et rattrapage.
- **Moyenne** : `Σ(note retenue × coefficient) / Σ(coefficients)`.
- **Décision** :
  - **Validé** : moyenne ≥ 10 et toutes les notes saisies ;
  - **Rattrapage** : 8 ≤ moyenne < 10 ;
  - **Non validé** : moyenne < 8, ou < 10 après rattrapage ;
  - **Incomplet** / **En attente** : notes manquantes ou moyenne indisponible.
- **Mentions** : ≥ 16 Très bien, ≥ 14 Bien, ≥ 12 Assez bien, ≥ 10 Passable.
- **Classement** : par filière, sur la moyenne générale de tous les semestres du type.
- Le seuil de rattrapage (`8`) est défini dans `decision()` (`includes/fonctions.php`).

---

## Réinitialisation du mot de passe

Parcours en trois étapes :

1. **`forgot_password.php`** : l'utilisateur saisit son e-mail. Un code à **6 chiffres** est
   généré avec `random_int()` et envoyé par SMTP. Validité : **15 minutes**.
2. **`verify_code.php`** : vérification du code. S'il est correct, non utilisé et non expiré,
   un jeton `random_bytes(32)` est conservé en session.
3. **`reset_password.php`** : choix du nouveau mot de passe, enregistré avec
   `password_hash()`. Le jeton de session est ensuite supprimé.

Protections :

- un seul code actif par adresse e-mail (les précédents sont invalidés) ;
- code à **usage unique** (`used = 1`) ;
- **3 essais maximum**, puis blocage de **10 minutes** en base
  (`reset_attempts`, `reset_lock_until`) ;
- limitation à **3 demandes par e-mail et par heure** et **5 par IP et par heure** ;
- message identique que l'adresse existe ou non (pas de fuite d'information) ;
- CSRF sur tous les formulaires POST.

> Documentation détaillée : [`docs/mot-de-passe-oublie.md`](docs/mot-de-passe-oublie.md)
> — parcours complet ligne par ligne, modèle de données, tableau des protections,
> scénarios de test et points faibles identifiés.

---

## Envoi des e-mails (SMTP)

### Brevo (recommandé)

1. Créer un compte sur <https://www.brevo.com>.
2. Vérifier l'adresse expéditrice (**Sender**).
3. Récupérer la clé SMTP dans **SMTP & API → SMTP** (elle commence par `xsmtpsib-`).
4. Renseigner `MAIL_USER` (e-mail du compte), `MAIL_PASS` (clé SMTP) et `MAIL_FROM`
   (expéditeur vérifié).

### Gmail (alternative)

1. Activer la validation en deux étapes.
2. Générer un **mot de passe d'application** sur
   <https://myaccount.google.com/apppasswords>.
3. Coller les 16 caractères **sans espaces** dans `MAIL_PASS`.

### Test

Ouvrez <http://localhost/gestion_notes/test_mail.php> : un ✅ de succès doit s'afficher.
Vérifiez aussi le dossier **Spam**.

> ⚠️ Supprimez `test_mail.php` avant la mise en production.

---

## Sécurité

- Mots de passe hachés avec `password_hash()` et vérifiés avec `password_verify()`.
- Requêtes **préparées PDO** ; émulation désactivée.
- Échappement des sorties avec `htmlspecialchars()` (helper `e()`) contre le XSS.
- Jeton **CSRF** sur tous les formulaires POST.
- Suppressions uniquement en **POST**.
- Contrôle du rôle sur chaque page via `exiger_role()` (`includes/auth.php`).
- `session_regenerate_id(true)` à la connexion.
- **Version de session** en base (`session_version`) : un changement de mot de passe ou une
  réinitialisation invalide les sessions ouvertes ailleurs.
- Verrouillage de connexion : **3 échecs → 10 minutes** (`failed_attempts`, `lock_until`).
- Cookies de session `HttpOnly`, `SameSite=Lax`, `Secure` automatiquement sous HTTPS.
- Codes OTP à usage unique, expirant en 15 minutes, avec limitation et verrouillage.
- `display_errors` désactivé sauf si `APP_DEBUG=1`.
- Journal d'audit `logs_audit`.
- `.env` jamais versionné.

---

## Dépannage

| Problème | Cause probable | Solution |
|---|---|---|
| `Erreur de connexion à la base de données` | MySQL arrêté ou `.env` incorrect | Démarrer MySQL ; vérifier `DB_*` dans `.env` |
| `Class "PHPMailer\PHPMailer\PHPMailer" not found` | Dépendances absentes | Lancer `composer install` |
| `could not find driver` | Extension `pdo_mysql` désactivée | Activer `extension=pdo_mysql` dans `php.ini` |
| `Failed to parse dotenv file` | Valeur avec espaces sans guillemets | Écrire `MAIL_FROM_NAME="EST Dakhla"` |
| `Could not authenticate` (SMTP) | Mot de passe d'application erroné ou espaces | Régénérer la clé et supprimer les espaces |
| `SMTP connect() failed` | Port 587 bloqué | Utiliser le port **465** (SSL) |
| `Connection timed out` | Hébergement gratuit bloquant SMTP | Utiliser Brevo ou Mailtrap |
| Messages en spam | Domaine non authentifié | Configurer SPF/DKIM (Brevo/Mailgun) |
| « Votre session a été fermée » | Mot de passe changé ailleurs | Se reconnecter (comportement normal) |
| Page blanche | Erreur PHP masquée | Mettre `APP_DEBUG=1` et consulter les logs Apache/PHP |

---

## Tests fonctionnels

Plan de recette rapide (à cocher avant livraison) :

| N° | Cas de test | Résultat attendu | Statut |
|---|---|---|---|
| T1 | Connexion avec un compte valide | Accès au tableau de bord | ☐ |
| T2 | Connexion avec un mauvais mot de passe | Message d'erreur, compteur d'échecs | ☐ |
| T3 | Ajout d'un étudiant valide | Étudiant enregistré | ☐ |
| T4 | Ajout d'un étudiant avec un CNE existant | Message de doublon | ☐ |
| T5 | Saisie d'une note de 25 | Refus (0 à 20) | ☐ |
| T6 | Suppression d'un étudiant | Fiche et notes supprimées (cascade) | ☐ |
| T7 | Calcul d'une moyenne pondérée | `Σ(note × coefficient) / Σ(coefficients)` | ☐ |
| T8 | Accès à `dashboard.php` sans connexion | Redirection vers `login.php` | ☐ |
| T9 | Connexion avec `' OR 1=1 --` | Connexion refusée | ☐ |
| T10 | Étudiant ouvrant `releve.php?id=AUTRE_ID` | Voit uniquement son propre relevé | ☐ |
| T11 | Enseignant ouvrant `utilisateurs/liste.php` | Accès refusé (403) | ☐ |
| T12 | 4ᵉ demande OTP pour le même e-mail en 1 h | 4ᵉ demande refusée | ☐ |
| T13 | 3 codes OTP erronés | Blocage de 10 minutes | ☐ |
| T14 | Réutilisation d'un code OTP consommé | Refus | ☐ |
| T15 | Import CSV valide | Notes créées, rapport d'import affiché | ☐ |
| T16 | Export PDF d'un relevé | Fichier PDF téléchargé | ☐ |

---

## Maintenance

Nettoyage périodique des codes OTP expirés ou consommés :

```sql
DELETE FROM password_resets
WHERE expires_at < NOW() OR used = 1;
```

Exemple de tâche planifiée (cron) :

```cron
0 * * * * mysql -u root -pVOTRE_MOT_DE_PASSE gestion_notes -e "DELETE FROM password_resets WHERE expires_at < NOW() OR used = 1;"
```

Sauvegarde de la base :

```bash
mysqldump -u root -p gestion_notes > sauvegarde_gestion_notes.sql
```

---

## Déploiement en production

- [ ] Créer un utilisateur MySQL dédié (pas `root`) avec un mot de passe fort.
- [ ] Activer **HTTPS** et forcer les redirections.
- [ ] Mettre `APP_DEBUG=0` et `display_errors=0`.
- [ ] Remplir `.env` avec les valeurs de production (base, SMTP, `APP_URL`).
- [ ] Lancer `composer install --no-dev --optimize-autoloader`.
- [ ] Changer tous les mots de passe de démonstration.
- [ ] Supprimer `test_mail.php`.
- [ ] Configurer SPF et DKIM sur le domaine d'envoi.
- [ ] Vérifier que `.env` et `vendor/` ne sont pas exposés publiquement.
- [ ] Mettre en place une sauvegarde régulière de la base.

### Liste de contrôle rapide

- [ ] Base `gestion_notes` créée, schéma importé
- [ ] `composer install` terminé
- [ ] `.env` créé et rempli
- [ ] Connexion admin fonctionnelle
- [ ] `test_mail.php` affiche ✅
- [ ] OTP reçu, valable 15 minutes et utilisable une seule fois
- [ ] Verrouillage après 3 essais erronés
- [ ] Import CSV et export PDF testés
- [ ] `test_mail.php` supprimé avant mise en ligne

---

## Rapport de projet

Le dossier `rapport/` contient :

- `Rapport_projet_gestion_notes.pdf` — rapport complet ;
- `Rapport_projet_gestion_notes.docx` — version modifiable ;
- les scripts Python de génération et de capture utilisés pour le rapport.

---

## Licence

MIT — voir le fichier [`LICENSE`](LICENSE).

---

**Projet académique — École Supérieure de Technologie de Dakhla, Université Ibn Zohr.**
