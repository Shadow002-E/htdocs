-- ============================================================
-- IPNETP - Jeu de données de test
-- ============================================================

USE ipnetp;

-- ============================================================
-- AGENTS DE TEST (mot de passe: test123 pour tous)

-- ============================================================

-- ============================================================
-- COMPTE ADMINISTRATEUR PAR DÉFAUT
-- Email: admin@ipnetp.ci / Mot de passe: admin123
-- Hash bcrypt de 'admin123'
-- ============================================================
INSERT IGNORE INTO agent (matricule, nom, prenom, email, mot_de_passe_hache, date_embauche, solde_conges, est_responsable, is_admin, code_service, actif)
VALUES (
    'ADMIN',
    'Administrateur',
    'Système',
    'admin@ipnetp.ci',
    '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- admin123
    '2020-01-01',
    25,
    TRUE,
    TRUE,
    'ADM',
    TRUE
);

-- Responsable RH
INSERT INTO agent (matricule, nom, prenom, email, mot_de_passe_hache, date_embauche, solde_conges, est_responsable, is_admin, code_service, actif)
VALUES ('RH001', 'KOUASSI', 'Ama', 'a.kouassi@ipnetp.ci',
        '$2y$12$LQv3c1yqBWVHxkd0LHAkCeacp.5KVmHFGSFGBHJVDzHCBfHXvXXXi', -- test123
        '2019-03-15', 25, TRUE, FALSE, 'RH', TRUE);

-- Responsable FIN
INSERT INTO agent (matricule, nom, prenom, email, mot_de_passe_hache, date_embauche, solde_conges, est_responsable, is_admin, code_service, actif)
VALUES ('FIN001', 'BAMBA', 'Seydou', 's.bamba@ipnetp.ci',
        '$2y$12$LQv3c1yqBWVHxkd0LHAkCeacp.5KVmHFGSFGBHJVDzHCBfHXvXXXi',
        '2018-06-01', 25, TRUE, FALSE, 'FIN', TRUE);

-- Agent RH 1
INSERT INTO agent (matricule, nom, prenom, email, mot_de_passe_hache, date_embauche, solde_conges, est_responsable, is_admin, code_service, actif)
VALUES ('RH002', 'DIALLO', 'Fatou', 'f.diallo@ipnetp.ci',
        '$2y$12$LQv3c1yqBWVHxkd0LHAkCeacp.5KVmHFGSFGBHJVDzHCBfHXvXXXi',
        '2021-09-01', 20, FALSE, FALSE, 'RH', TRUE);

-- Agent RH 2
INSERT INTO agent (matricule, nom, prenom, email, mot_de_passe_hache, date_embauche, solde_conges, est_responsable, is_admin, code_service, actif)
VALUES ('RH003', 'TRAORE', 'Moussa', 'm.traore@ipnetp.ci',
        '$2y$12$LQv3c1yqBWVHxkd0LHAkCeacp.5KVmHFGSFGBHJVDzHCBfHXvXXXi',
        '2022-01-10', 25, FALSE, FALSE, 'RH', TRUE);

-- Agent FIN (inactif pour test)
INSERT INTO agent (matricule, nom, prenom, email, mot_de_passe_hache, date_embauche, solde_conges, est_responsable, is_admin, code_service, actif)
VALUES ('FIN002', 'KONE', 'Ibrahim', 'i.kone@ipnetp.ci',
        '$2y$12$LQv3c1yqBWVHxkd0LHAkCeacp.5KVmHFGSFGBHJVDzHCBfHXvXXXi',
        '2020-05-20', 15, FALSE, FALSE, 'FIN', FALSE);

-- ============================================================
-- POINTAGES DE TEST (aujourd'hui et hier)
-- ============================================================
INSERT INTO pointage (date_heure, type, matricule) VALUES
(DATE_SUB(NOW(), INTERVAL 1 DAY) + INTERVAL '08:05:00' HOUR_SECOND, 'E', 'RH002'),
(DATE_SUB(NOW(), INTERVAL 1 DAY) + INTERVAL '12:30:00' HOUR_SECOND, 'S', 'RH002'),
(DATE_SUB(NOW(), INTERVAL 1 DAY) + INTERVAL '14:00:00' HOUR_SECOND, 'E', 'RH002'),
(DATE_SUB(NOW(), INTERVAL 1 DAY) + INTERVAL '17:15:00' HOUR_SECOND, 'S', 'RH002'),
(NOW() - INTERVAL 3 HOUR, 'E', 'RH002'),
(DATE_SUB(NOW(), INTERVAL 1 DAY) + INTERVAL '07:55:00' HOUR_SECOND, 'E', 'RH003'),
(DATE_SUB(NOW(), INTERVAL 1 DAY) + INTERVAL '17:30:00' HOUR_SECOND, 'S', 'RH003');

-- ============================================================
-- DEMANDES DE CONGÉ DE TEST
-- ============================================================
INSERT INTO demande_conge (date_debut, date_fin, motif, statut, matricule, code_type_c) VALUES
('2026-03-01', '2026-03-10', 'Congé annuel planifié', 'en_attente', 'RH002', 'CA'),
('2026-02-15', '2026-02-20', 'Repos familial', 'validee', 'RH003', 'CA'),
('2026-01-10', '2026-01-12', 'Événement personnel', 'refusee', 'RH002', 'CEC');

-- Mettre à jour la demande validée avec le validateur
UPDATE demande_conge SET matricule_validateur = 'RH001', commentaire_validateur = 'Approuvé' WHERE statut = 'validee';
UPDATE demande_conge SET matricule_validateur = 'RH001', commentaire_validateur = 'Période chargée, reporter' WHERE statut = 'refusee';

-- ============================================================
-- ABSENCES DE TEST
-- ============================================================
INSERT INTO absence (date_debut, date_fin, motif, statut_validation, matricule, code_type) VALUES
('2026-02-10', '2026-02-11', 'Grippe', 'validee', 'RH002', 'MAL'),
('2026-02-17', '2026-02-18', 'Rendez-vous médical', 'en_attente', 'RH003', 'MAL');
