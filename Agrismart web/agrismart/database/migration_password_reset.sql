-- Mot de passe oublié : à importer dans la base agrismart existante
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
