-- ============================================================
-- Gestion des notes - EST Dakhla
-- Schéma complet de la base de données (MySQL 8 / MariaDB 10.4+)
-- Usage : mysql -u root -p < database/schema.sql
-- ============================================================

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
