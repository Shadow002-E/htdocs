-- ============================================================
-- IPNETP - Gestion des Présences, Absences et Congés
-- Script SQL complet - Schéma de base de données
-- ============================================================

CREATE DATABASE IF NOT EXISTS ipnetp
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE ipnetp;

-- ============================================================
-- TABLE SERVICE
-- ============================================================
CREATE TABLE IF NOT EXISTS service (
    code_service VARCHAR(10) PRIMARY KEY,
    libelle VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE AGENT
-- ============================================================
CREATE TABLE IF NOT EXISTS agent (
    matricule VARCHAR(10) PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    prenom VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    mot_de_passe_hache VARCHAR(255) NOT NULL,
    date_embauche DATE NOT NULL,
    solde_conges INT NOT NULL DEFAULT 25,
    est_responsable BOOLEAN NOT NULL DEFAULT FALSE,
    is_admin BOOLEAN NOT NULL DEFAULT FALSE,
    code_service VARCHAR(10) NOT NULL,
    actif BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT chk_solde CHECK (solde_conges >= 0),
    FOREIGN KEY (code_service) REFERENCES service(code_service)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE POINTAGE
-- ============================================================
CREATE TABLE IF NOT EXISTS pointage (
    id_pointage INT AUTO_INCREMENT PRIMARY KEY,
    date_heure TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    type ENUM('E', 'S') NOT NULL,
    matricule VARCHAR(10) NOT NULL,
    motif_retard TEXT,
    FOREIGN KEY (matricule) REFERENCES agent(matricule)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE JOURNEE_TRAVAIL
-- ============================================================
CREATE TABLE IF NOT EXISTS journee_travail (
    id_journee INT AUTO_INCREMENT PRIMARY KEY,
    date DATE NOT NULL,
    heure_arrivee TIME,
    heure_depart TIME,
    statut ENUM('P','A','C') NOT NULL DEFAULT 'A',
    matricule VARCHAR(10) NOT NULL,
    FOREIGN KEY (matricule) REFERENCES agent(matricule)
        ON DELETE CASCADE ON UPDATE CASCADE,
    UNIQUE KEY unique_journee_agent (date, matricule)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE TYPE_ABSENCE
-- ============================================================
CREATE TABLE IF NOT EXISTS type_absence (
    code_type VARCHAR(10) PRIMARY KEY,
    libelle_type VARCHAR(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE ABSENCE
-- ============================================================
CREATE TABLE IF NOT EXISTS absence (
    id_absence INT AUTO_INCREMENT PRIMARY KEY,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    motif TEXT,
    justificatif VARCHAR(255),
    statut_validation ENUM('en_attente', 'validee', 'refusee') NOT NULL DEFAULT 'en_attente',
    commentaire_validateur TEXT,
    matricule VARCHAR(10) NOT NULL,
    code_type VARCHAR(10) NOT NULL,
    date_declaration TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (matricule) REFERENCES agent(matricule)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (code_type) REFERENCES type_absence(code_type)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE TYPE_CONGE
-- ============================================================
CREATE TABLE IF NOT EXISTS type_conge (
    code_type_c VARCHAR(10) PRIMARY KEY,
    libelle VARCHAR(50) NOT NULL,
    duree_max_jours INT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE DEMANDE_CONGE
-- ============================================================
CREATE TABLE IF NOT EXISTS demande_conge (
    id_demande INT AUTO_INCREMENT PRIMARY KEY,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    motif TEXT,
    date_demande TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    statut ENUM('en_attente', 'validee', 'refusee') NOT NULL DEFAULT 'en_attente',
    commentaire_validateur TEXT,
    matricule VARCHAR(10) NOT NULL,
    matricule_validateur VARCHAR(10),
    code_type_c VARCHAR(10) NOT NULL,
    FOREIGN KEY (matricule) REFERENCES agent(matricule)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (matricule_validateur) REFERENCES agent(matricule)
        ON DELETE SET NULL ON UPDATE CASCADE,
    FOREIGN KEY (code_type_c) REFERENCES type_conge(code_type_c)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- DONNÉES INITIALES : SERVICES
-- ============================================================
INSERT IGNORE INTO service (code_service, libelle) VALUES
('ADM',  'Administration Générale'),
('FIN',  'Direction Financière'),
('RH',   'Ressources Humaines'),
('INFO', 'Informatique'),
('PEDAG','Direction Pédagogique');

-- ============================================================
-- DONNÉES INITIALES : TYPES D'ABSENCE
-- ============================================================
INSERT IGNORE INTO type_absence (code_type, libelle_type) VALUES
('MAL',  'Maladie'),
('FAM',  'Événement familial'),
('ACC',  'Accident de travail'),
('FORM', 'Formation externe'),
('AUT',  'Autre');

-- ============================================================
-- DONNÉES INITIALES : TYPES DE CONGÉ
-- ============================================================
INSERT IGNORE INTO type_conge (code_type_c, libelle) VALUES
('CA',   'Congé annuel'),
('CM',   'Congé maternité/paternité'),
('CSS',  'Congé sans solde'),
('CEC',  'Congé exceptionnel'),
('CR',   'Congé de récupération');
