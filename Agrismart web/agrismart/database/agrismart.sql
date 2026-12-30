-- ============================================================
-- AgriSmart - Base de données MySQL / MariaDB (Version intégrée)
-- Import : phpMyAdmin > onglet Importer, ou  mysql -u root < database/agrismart.sql
-- Contient tous les modules :
--   - Utilisateurs / Exploitations / Parcelles (Membre 1)
--   - Consultations / Conseils / Experts (Membre 2)
--   - Rendez-vous / Conseils de rendez-vous (Membre 2 - intégré)
--   - Cultures / Irrigations / Interventions (Membre 3 - intégré)
--   - Communauté : Catégories / Publications / Commentaires / Réactions / Signalements (Membre 4 - intégré)
-- ============================================================
CREATE DATABASE IF NOT EXISTS agrismart CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE agrismart;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS signalement;
DROP TABLE IF EXISTS reaction;
DROP TABLE IF EXISTS commentaire;
DROP TABLE IF EXISTS publication;
DROP TABLE IF EXISTS categorie;
DROP TABLE IF EXISTS intervention;
DROP TABLE IF EXISTS irrigation;
DROP TABLE IF EXISTS culture;
DROP TABLE IF EXISTS conseil_rdv;
DROP TABLE IF EXISTS rendez_vous;
DROP TABLE IF EXISTS conseil;
DROP TABLE IF EXISTS consultation;
DROP TABLE IF EXISTS reinitialisation_mdp;
DROP TABLE IF EXISTS tentative_connexion;
DROP TABLE IF EXISTS parcelle;
DROP TABLE IF EXISTS exploitation;
DROP TABLE IF EXISTS utilisateur;

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- 1. Utilisateurs (Agriculteur + Expert + Administrateur)
-- Le rôle n'est JAMAIS choisi par le visiteur : forcé à 'agriculteur' à l'inscription.
-- ------------------------------------------------------------
CREATE TABLE utilisateur (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    nom                VARCHAR(100) NOT NULL,
    email              VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe       VARCHAR(255) NOT NULL,              -- hachage password_hash() (bcrypt)
    role               ENUM('agriculteur','expert','administrateur') NOT NULL DEFAULT 'agriculteur',
    telephone          VARCHAR(20)  NOT NULL DEFAULT '',
    adresse            VARCHAR(255) NOT NULL DEFAULT '',
    region             VARCHAR(60)  NOT NULL DEFAULT '',
    niveau_acces       TINYINT      NOT NULL DEFAULT 1,    -- utilisé par les administrateurs
    specialite         VARCHAR(100) NOT NULL DEFAULT '',   -- utilisé par les experts
    experience         INT          NOT NULL DEFAULT 0,    -- années d'expérience (experts)
    disponibilite      TINYINT(1)   NOT NULL DEFAULT 1,    -- expert disponible ou non
    actif              TINYINT(1)   NOT NULL DEFAULT 1,    -- 0 = compte bloqué par un admin
    derniere_connexion DATETIME NULL,
    created_at         TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_role (role)
) ENGINE=InnoDB;

CREATE TABLE exploitation (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    agriculteur_id  INT NOT NULL,
    nom             VARCHAR(100) NOT NULL,
    localisation    VARCHAR(150) NOT NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_exploitation_user FOREIGN KEY (agriculteur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE parcelle (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    exploitation_id  INT NOT NULL,
    nom              VARCHAR(100) NOT NULL,
    surface          DECIMAL(8,2) NOT NULL,                 -- hectares
    type_sol         ENUM('Argileux','Sablonneux','Limoneux','Calcaire') NOT NULL,
    CONSTRAINT fk_parcelle_exploitation FOREIGN KEY (exploitation_id) REFERENCES exploitation(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Protection contre la force brute sur la connexion (voir UserController::login)
CREATE TABLE tentative_connexion (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    email       VARCHAR(150) NOT NULL,
    ip          VARCHAR(45)  NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_ip (ip)
) ENGINE=InnoDB;

-- Mot de passe oublié
CREATE TABLE IF NOT EXISTS reinitialisation_mdp (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id  INT NOT NULL,
    code_hash       VARCHAR(255) NOT NULL,
    expire_at       DATETIME NOT NULL,
    essais          TINYINT NOT NULL DEFAULT 0,
    utilise         TINYINT(1) NOT NULL DEFAULT 0,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reinit_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 2. Module Consultations / Conseils (Membre 2 - principal)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS consultation (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    agriculteur_id  INT NOT NULL,
    expert_id       INT NULL,                              -- NULL tant qu'aucun expert ne l'a prise en charge
    exploitation_id INT NULL,                              -- exploitation concernée (optionnelle)
    sujet           VARCHAR(150) NOT NULL,
    description     TEXT NOT NULL,
    date_demande    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    statut          ENUM('ouverte','en_cours','cloturee') NOT NULL DEFAULT 'ouverte',
    INDEX idx_consultation_statut (statut),
    CONSTRAINT fk_consultation_agriculteur  FOREIGN KEY (agriculteur_id)  REFERENCES utilisateur(id)  ON DELETE CASCADE,
    CONSTRAINT fk_consultation_expert       FOREIGN KEY (expert_id)       REFERENCES utilisateur(id)  ON DELETE SET NULL,
    CONSTRAINT fk_consultation_exploitation FOREIGN KEY (exploitation_id) REFERENCES exploitation(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS conseil (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    consultation_id INT NOT NULL,
    expert_id       INT NULL,
    contenu         TEXT NOT NULL,
    date_envoi      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    sensible        TINYINT(1) NOT NULL DEFAULT 0,         -- 1 = doit être validé par un administrateur avant diffusion
    valide          TINYINT(1) NOT NULL DEFAULT 0,         -- 1 = visible par l'agriculteur
    INDEX idx_conseil_valide (valide),
    CONSTRAINT fk_conseil_consultation FOREIGN KEY (consultation_id) REFERENCES consultation(id) ON DELETE CASCADE,
    CONSTRAINT fk_conseil_expert       FOREIGN KEY (expert_id)       REFERENCES utilisateur(id)  ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 3. Module Rendez-vous / Conseils de suivi (Membre 2 - intégré)
-- Note : table nommée conseil_rdv pour ne pas entrer en conflit avec la table conseil des consultations.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS rendez_vous (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    agriculteur_id  INT          NOT NULL,
    expert_nom      VARCHAR(100) NOT NULL,
    date_heure      DATETIME     NOT NULL,
    sujet           VARCHAR(255) NOT NULL,
    lieu            VARCHAR(150) NOT NULL DEFAULT '',
    statut          ENUM('en_attente','confirme','annule','termine') NOT NULL DEFAULT 'en_attente',
    notes           TEXT         NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_rdv_agriculteur FOREIGN KEY (agriculteur_id) REFERENCES utilisateur(id) ON DELETE CASCADE,
    INDEX idx_rdv_agriculteur (agriculteur_id),
    INDEX idx_rdv_statut (statut)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS conseil_rdv (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    rendez_vous_id  INT          NOT NULL,
    titre           VARCHAR(150) NOT NULL,
    contenu         TEXT         NOT NULL,
    priorite        ENUM('basse','moyenne','haute') NOT NULL DEFAULT 'moyenne',
    date_suivi      DATE         NULL,
    applique        TINYINT(1)   NOT NULL DEFAULT 0,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_conseil_rdv_rdv FOREIGN KEY (rendez_vous_id) REFERENCES rendez_vous(id) ON DELETE CASCADE,
    INDEX idx_conseil_rdv (rendez_vous_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 4. Module Suivi agricole : Cultures / Irrigations / Interventions (Membre 3)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS culture (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    parcelle_id  INT NOT NULL,
    nom          VARCHAR(100) NOT NULL,
    type_culture VARCHAR(80)  NOT NULL DEFAULT '',
    date_semis   DATE NOT NULL,
    date_recolte DATE NULL,
    statut       ENUM('planifiee','en_cours','terminee') NOT NULL DEFAULT 'en_cours',
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_culture_parcelle FOREIGN KEY (parcelle_id) REFERENCES parcelle(id) ON DELETE CASCADE,
    INDEX idx_culture_parcelle (parcelle_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS irrigation (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    culture_id      INT NOT NULL,
    date_irrigation DATE NOT NULL,
    quantite_eau    DECIMAL(10,2) NOT NULL,                -- litres
    methode         ENUM('Goutte-à-goutte','Aspersion','Gravitaire','Manuelle') NOT NULL,
    duree           INT NOT NULL,                          -- minutes
    statut          ENUM('planifiee','realisee') NOT NULL DEFAULT 'planifiee',
    INDEX idx_irrigation_date (date_irrigation),
    CONSTRAINT fk_irrigation_culture FOREIGN KEY (culture_id) REFERENCES culture(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS intervention (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    culture_id        INT NOT NULL,
    type_intervention ENUM('irrigation','fertilisation','traitement','autre') NOT NULL,
    date_intervention DATE         NOT NULL,
    description       VARCHAR(500) NOT NULL,
    quantite          DECIMAL(10,2) NULL,
    unite             VARCHAR(30)  NOT NULL DEFAULT '',
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_intervention_culture FOREIGN KEY (culture_id) REFERENCES culture(id) ON DELETE CASCADE,
    INDEX idx_intervention_culture (culture_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 5. Module Communauté (Membre 4 - intégré)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categorie (
    id_categorie INT AUTO_INCREMENT PRIMARY KEY,
    nom          VARCHAR(100) NOT NULL UNIQUE,
    description  VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS publication (
    id_publication   INT AUTO_INCREMENT PRIMARY KEY,
    titre            VARCHAR(150) NOT NULL,
    contenu          TEXT NOT NULL,
    image            VARCHAR(255) NULL,
    date_publication DATETIME NOT NULL,
    statut           ENUM('en_attente','publiee','refusee') NOT NULL DEFAULT 'en_attente',
    verifiee         TINYINT(1) NOT NULL DEFAULT 0,
    motif_ia         VARCHAR(255) NULL,
    id_categorie     INT NOT NULL,
    id_utilisateur   INT NOT NULL,
    CONSTRAINT fk_publication_categorie   FOREIGN KEY (id_categorie)   REFERENCES categorie(id_categorie) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_publication_utilisateur FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS commentaire (
    id_commentaire   INT AUTO_INCREMENT PRIMARY KEY,
    contenu          TEXT NOT NULL,
    date_commentaire DATETIME NOT NULL,
    id_publication   INT NOT NULL,
    id_utilisateur   INT NOT NULL,
    CONSTRAINT fk_commentaire_publication FOREIGN KEY (id_publication) REFERENCES publication(id_publication) ON DELETE CASCADE,
    CONSTRAINT fk_commentaire_utilisateur FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reaction (
    id_reaction    INT AUTO_INCREMENT PRIMARY KEY,
    type           ENUM('utile','adoptee') NOT NULL,
    date_reaction  DATETIME NOT NULL,
    id_publication INT NOT NULL,
    id_utilisateur INT NOT NULL,
    UNIQUE KEY uq_reaction (id_publication, id_utilisateur, type),
    CONSTRAINT fk_reaction_publication FOREIGN KEY (id_publication) REFERENCES publication(id_publication) ON DELETE CASCADE,
    CONSTRAINT fk_reaction_utilisateur FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS signalement (
    id_signalement   INT AUTO_INCREMENT PRIMARY KEY,
    motif            VARCHAR(255) NOT NULL,
    date_signalement DATETIME NOT NULL,
    statut           ENUM('en_attente','traite','rejete') NOT NULL DEFAULT 'en_attente',
    id_publication   INT NOT NULL,
    id_utilisateur   INT NOT NULL,
    CONSTRAINT fk_signalement_publication FOREIGN KEY (id_publication) REFERENCES publication(id_publication) ON DELETE CASCADE,
    CONSTRAINT fk_signalement_utilisateur FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Données de démonstration
--   Administrateur : admin@agrismart.tn / Admin@1234
--   Agriculteurs   : ahmed@agrismart.tn, fatma@agrismart.tn, mohamed@agrismart.tn / demo1234
--   Expert         : expert@agrismart.tn / Expert@1234
-- ------------------------------------------------------------
INSERT INTO utilisateur (id, nom, email, mot_de_passe, role, telephone, adresse, region, niveau_acces) VALUES
(1, 'Ahmed Ben Salah', 'ahmed@agrismart.tn',   '$2y$12$TiqTxL6rFVbf9iENBpU8MOtCIkrrU0etwJPmsAitVfkdCuoEFX5MG', 'agriculteur',   '+216 98 123 456', 'Rue de la Liberté, Sidi Bouzid',      'Sidi Bouzid', 1),
(2, 'Fatma Trabelsi',  'fatma@agrismart.tn',   '$2y$12$TiqTxL6rFVbf9iENBpU8MOtCIkrrU0etwJPmsAitVfkdCuoEFX5MG', 'agriculteur',   '+216 97 654 321', 'Route de Sousse, Kairouan',           'Kairouan',    1),
(3, 'Mohamed Gharbi',  'mohamed@agrismart.tn', '$2y$12$TiqTxL6rFVbf9iENBpU8MOtCIkrrU0etwJPmsAitVfkdCuoEFX5MG', 'agriculteur',   '+216 55 222 111', 'Avenue Habib Bourguiba, Nabeul',      'Nabeul',      1),
(4, 'Admin AgriSmart', 'admin@agrismart.tn',   '$2y$12$rsAidkOcP5YdetFQ8FRLWu3bt6KePXWBVGD/p5FyG9aMz/g6Z27Qa', 'administrateur','',                '',                                '',            1);

INSERT INTO utilisateur (id, nom, email, mot_de_passe, role, specialite, experience, disponibilite) VALUES
(5, 'Dr Sami Ben Youssef', 'expert@agrismart.tn', '$2y$12$ZfHDkIcUG75XiYfitMcD8e2UfEXigfC1M306nyLXgoPcPnCDBt8ou', 'expert', 'Irrigation et gestion de l''eau', 12, 1);

INSERT INTO exploitation (id, agriculteur_id, nom, localisation) VALUES
(1, 1, 'Ferme El Baraka',   'Sidi Bouzid'),
(2, 1, 'Verger Ben Salah',  'Regueb'),
(3, 2, 'Domaine Trabelsi',  'Kairouan'),
(4, 3, 'Serres du Cap Bon', 'Nabeul');

INSERT INTO parcelle (exploitation_id, nom, surface, type_sol) VALUES
(1, 'Parcelle Nord',  4.50, 'Argileux'),
(1, 'Parcelle Sud',   3.00, 'Sablonneux'),
(2, 'Oliveraie',      6.20, 'Calcaire'),
(3, 'Champ de blé',   8.00, 'Limoneux'),
(4, 'Serre tomates',  1.20, 'Limoneux'),
(4, 'Serre poivrons', 0.90, 'Sablonneux');

-- Consultations / Conseils (Membre 2)
INSERT INTO consultation (id, agriculteur_id, expert_id, exploitation_id, sujet, description, statut) VALUES
(1, 1, 5, 1, 'Jaunissement des feuilles de tomates', 'Depuis une semaine, les feuilles du bas jaunissent sur la parcelle Nord. J''arrose tous les matins. Est-ce un excès d''eau ou une carence ?', 'en_cours'),
(2, 2, NULL, 3, 'Calendrier d''irrigation pour le blé', 'Quelle fréquence d''irrigation recommandez-vous pour du blé en sol limoneux pendant la période sèche ?', 'ouverte');

INSERT INTO conseil (consultation_id, expert_id, contenu, sensible, valide) VALUES
(1, 5, 'Réduisez l''arrosage à un jour sur deux et vérifiez le drainage de la parcelle : le jaunissement du bas des plants est souvent lié à un excès d''eau.', 0, 1),
(1, 5, 'Si le jaunissement persiste après 10 jours, appliquez un apport d''azote organique (compost mûr) en faible dose, au pied des plants.', 1, 0);

-- Rendez-vous / Conseils de rendez-vous (Membre 2 - intégré)
INSERT INTO rendez_vous (id, agriculteur_id, expert_nom, date_heure, sujet, lieu, statut, notes) VALUES
(1, 1, 'Dr. Slim Ayari',   '2026-12-05 09:00:00', 'Analyse sol et fertilisation parcelle Nord', 'Délégation de Sidi Bouzid', 'confirme',   'Apporter les résultats des analyses de la saison dernière.'),
(2, 1, 'Ing. Nadia Hamdi', '2026-12-18 14:00:00', 'Stratégie irrigation goutte-à-goutte',       'En ligne (Zoom)',           'en_attente', NULL),
(3, 2, 'Ing. Karim Mhiri', '2026-11-20 10:30:00', 'Diagnostic phytosanitaire champ de blé',     'Ferme Domaine Trabelsi',    'termine',    'Résultats fournis. Traitement recommandé.');

INSERT INTO conseil_rdv (rendez_vous_id, titre, contenu, priorite, date_suivi, applique) VALUES
(1, 'Chaulage du sol argileux',          'Apporter 2 t/ha de calcaire broyé avant les pluies d''automne pour corriger l''acidité.',        'haute',   '2027-01-15', 0),
(1, 'Rotation blé / légumineuse',        'Introduire une année de légumineuses pour fixer l''azote atmosphérique et réduire les intrants.', 'moyenne', NULL,         0),
(3, 'Fongicide contre la rouille jaune', 'Application de propiconazole (0,5 L/ha) dès les premiers symptômes foliaires.',                  'haute',   '2026-12-01', 1),
(3, 'Suivi hebdomadaire',                'Observer l''évolution des taches foliaires chaque semaine pendant 4 semaines.',                   'basse',   NULL,         0);

-- Cultures / Irrigations / Interventions (Membre 3)
INSERT INTO culture (id, parcelle_id, nom, type_culture, date_semis, date_recolte, statut) VALUES
(1, 1, 'Tomates',            'Maraîchage',   '2026-03-15', '2026-07-20', 'terminee'),
(2, 3, 'Oliviers',           'Arboriculture','2020-11-01', NULL,         'en_cours'),
(3, 4, 'Blé dur',            'Céréales',     '2026-11-10', '2027-06-15', 'en_cours'),
(4, 5, 'Tomates sous serre', 'Maraîchage',   '2026-09-01', NULL,         'en_cours');

INSERT INTO irrigation (culture_id, date_irrigation, quantite_eau, methode, duree, statut) VALUES
(1, '2026-06-01', 3200.00, 'Goutte-à-goutte', 90,  'realisee'),
(1, '2026-06-08', 3000.00, 'Goutte-à-goutte', 85,  'realisee'),
(2, '2026-07-10', 8000.00, 'Goutte-à-goutte', 180, 'realisee'),
(3, '2026-12-05', 5000.00, 'Aspersion',       120, 'planifiee'),
(4, '2026-12-01', 1800.00, 'Goutte-à-goutte', 60,  'planifiee');

INSERT INTO intervention (culture_id, type_intervention, date_intervention, description, quantite, unite) VALUES
(2, 'fertilisation', '2026-11-15', 'Apport de compost mûr au pied des oliviers.',                     250.00, 'kg'),
(3, 'traitement',    '2026-12-02', 'Surveillance préventive et traitement anti-rouille sur blé dur.', 0.50,   'L/ha'),
(4, 'irrigation',    '2026-10-12', 'Ajustement des goutteurs et arrosage matinal sous serre.',        1800.00,'L');

-- Communauté (Membre 4 - intégré)
INSERT INTO categorie (id_categorie, nom, description) VALUES
(1, 'Eau et irrigation',     'Économiser l''eau : goutte-à-goutte, horaires, récupération des pluies'),
(2, 'Sols et fertilisation', 'Compost, engrais verts, couverture des sols'),
(3, 'Cultures et rotation',  'Rotation, associations de cultures, semences locales'),
(4, 'Énergie',               'Pompage solaire, réduction de la consommation'),
(5, 'Biodiversité',          'Haies, auxiliaires, protection naturelle des cultures');

INSERT INTO publication (id_publication, titre, contenu, image, date_publication, statut, verifiee, motif_ia, id_categorie, id_utilisateur) VALUES
(1, 'Irriguer tôt le matin pour limiter l''évaporation',
   'Depuis que j''irrigue mes oliviers entre 5h et 7h du matin, j''ai réduit ma consommation d''eau d''environ 20 %.',
   NULL, '2026-11-20 08:15:00', 'publiee', 1, NULL, 1, 2),
(2, 'Paillage avec les résidus de taille',
   'Je broie les branches de taille des oliviers et les étale au pied des arbres. Le sol garde mieux son humidité.',
   NULL, '2026-11-25 17:40:00', 'publiee', 0, NULL, 2, 1),
(3, 'Rotation blé / fève sur mes parcelles',
   'Alterner le blé avec la fève enrichit le sol en azote naturellement. Beaucoup moins d''engrais cette année.',
   NULL, '2026-12-01 10:05:00', 'publiee', 1, NULL, 3, 2);

INSERT INTO reaction (type, date_reaction, id_publication, id_utilisateur) VALUES
('utile',   '2026-11-21 09:01:00', 1, 1),
('adoptee', '2026-11-21 09:02:00', 1, 1),
('utile',   '2026-11-26 08:11:00', 2, 2),
('utile',   '2026-12-02 12:00:00', 3, 1);
