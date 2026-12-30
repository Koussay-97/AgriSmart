-- ============================================================
-- Migration d'intégration (pour une base agrismart-updated existante)
-- Ajoute : rendez_vous, conseil_rdv, intervention, colonnes culture,
--          et tables communauté (categorie, publication, commentaire, reaction, signalement)
-- SANS supprimer les données existantes.
-- ============================================================
USE agrismart;

-- Extension de la table culture existante
ALTER TABLE culture
    ADD COLUMN IF NOT EXISTS type_culture VARCHAR(80) NOT NULL DEFAULT '' AFTER nom,
    ADD COLUMN IF NOT EXISTS statut ENUM('planifiee','en_cours','terminee') NOT NULL DEFAULT 'en_cours' AFTER date_recolte;

-- Rendez-vous & Conseils de rendez-vous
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

-- Interventions agricoles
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

-- Communauté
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

-- Catégories par défaut (ignorées si déjà présentes)
INSERT IGNORE INTO categorie (id_categorie, nom, description) VALUES
(1, 'Eau et irrigation',     'Économiser l''eau : goutte-à-goutte, horaires, récupération des pluies'),
(2, 'Sols et fertilisation', 'Compost, engrais verts, couverture des sols'),
(3, 'Cultures et rotation',  'Rotation, associations de cultures, semences locales'),
(4, 'Énergie',               'Pompage solaire, réduction de la consommation'),
(5, 'Biodiversité',          'Haies, auxiliaires, protection naturelle des cultures');
