-- Sanad : deux tables métier et le compte utilisateur partagé.
CREATE DATABASE IF NOT EXISTS sanad_comptes CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sanad_comptes.utilisateur (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(50) NOT NULL,
  prenom VARCHAR(50) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  motDePasse VARCHAR(255) NOT NULL,
  telephone VARCHAR(20) NOT NULL DEFAULT '',
  ville VARCHAR(50) NOT NULL DEFAULT '',
  role ENUM('membre','aidant','ambassadeur','professionnel','admin') NOT NULL DEFAULT 'membre',
  googleId VARCHAR(64) NULL UNIQUE,
  statut ENUM('actif','bloque') NOT NULL DEFAULT 'actif',
  points INT NOT NULL DEFAULT 0,
  dateInscription TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE DATABASE IF NOT EXISTS sanad_module CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sanad_module.publication (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(120) NOT NULL DEFAULT '',
  categorie VARCHAR(20) NOT NULL DEFAULT 'autre',
  contenu TEXT NOT NULL,
  datePublication DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  statut ENUM('publie','signale','masque') NOT NULL DEFAULT 'publie',
  utilisateurId INT NOT NULL,
  typeMedia ENUM('photo','vocal') NULL,
  mime VARCHAR(32) NULL,
  donnees MEDIUMBLOB NULL,
  reactions JSON NULL,
  solutionCommentaireId INT NULL,
  CONSTRAINT fk_publication_utilisateur FOREIGN KEY (utilisateurId) REFERENCES sanad_comptes.utilisateur(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sanad_module.commentaire (
  id INT AUTO_INCREMENT PRIMARY KEY,
  contenu TEXT NOT NULL,
  dateCommentaire DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  statut ENUM('publie','signale','masque') NOT NULL DEFAULT 'publie',
  publicationId INT NOT NULL,
  utilisateurId INT NOT NULL,
  parentId INT NULL,
  CONSTRAINT fk_commentaire_parent FOREIGN KEY (parentId) REFERENCES sanad_module.commentaire(id) ON DELETE CASCADE,
  CONSTRAINT fk_commentaire_publication FOREIGN KEY (publicationId) REFERENCES sanad_module.publication(id) ON DELETE CASCADE,
  CONSTRAINT fk_commentaire_utilisateur FOREIGN KEY (utilisateurId) REFERENCES sanad_comptes.utilisateur(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Ajoute les champs aux publications de la version Deux Tables déjà installée.
SET @migration_champ = IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS
          WHERE TABLE_SCHEMA = 'sanad_module' AND TABLE_NAME = 'publication' AND COLUMN_NAME = 'titre'),
  'SELECT 1 WHERE 1 = 0',
  'ALTER TABLE sanad_module.publication ADD COLUMN titre VARCHAR(120) NOT NULL DEFAULT '''''
);
PREPARE ajouter_champ FROM @migration_champ;
EXECUTE ajouter_champ;
DEALLOCATE PREPARE ajouter_champ;

SET @migration_champ = IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS
          WHERE TABLE_SCHEMA = 'sanad_module' AND TABLE_NAME = 'publication' AND COLUMN_NAME = 'categorie'),
  'SELECT 1 WHERE 1 = 0',
  'ALTER TABLE sanad_module.publication ADD COLUMN categorie VARCHAR(20) NOT NULL DEFAULT ''autre'''
);
PREPARE ajouter_champ FROM @migration_champ;
EXECUTE ajouter_champ;
DEALLOCATE PREPARE ajouter_champ;

-- Copie unique de la version précédente si cette installation est vide.
-- La base source n'est pas modifiée.
DROP PROCEDURE IF EXISTS sanad_module.initialiser_sanad;
DELIMITER $$
CREATE PROCEDURE sanad_module.initialiser_sanad()
BEGIN
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  START TRANSACTION;
  IF NOT EXISTS (SELECT 1 FROM sanad_comptes.utilisateur)
     AND NOT EXISTS (SELECT 1 FROM sanad_module.publication)
     AND EXISTS (SELECT 1 FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = 'sanad_communaute' AND TABLE_NAME = 'utilisateur') THEN
    INSERT INTO sanad_comptes.utilisateur (id, nom, prenom, email, motDePasse, telephone, ville, role, googleId, statut, points, dateInscription)
      SELECT id, nom, prenom, email, motDePasse, telephone, ville, role, googleId, statut, points, dateInscription
      FROM sanad_communaute.utilisateur;
    INSERT INTO sanad_module.publication (id, contenu, datePublication, statut, utilisateurId)
      SELECT id, contenu, datePublication, statut, utilisateurId FROM sanad_communaute.publication;
    IF EXISTS (SELECT 1 FROM information_schema.COLUMNS
               WHERE TABLE_SCHEMA = 'sanad_communaute' AND TABLE_NAME = 'commentaire' AND COLUMN_NAME = 'parentId') THEN
      INSERT INTO sanad_module.commentaire (id, contenu, dateCommentaire, statut, publicationId, utilisateurId, parentId)
        SELECT id, contenu, dateCommentaire, statut, publicationId, utilisateurId, parentId
        FROM sanad_communaute.commentaire ORDER BY id;
    ELSE
      INSERT INTO sanad_module.commentaire (id, contenu, dateCommentaire, statut, publicationId, utilisateurId)
        SELECT id, contenu, dateCommentaire, statut, publicationId, utilisateurId FROM sanad_communaute.commentaire;
    END IF;
    IF EXISTS (SELECT 1 FROM information_schema.TABLES
               WHERE TABLE_SCHEMA = 'sanad_communaute' AND TABLE_NAME = 'media_publication') THEN
      UPDATE sanad_module.publication p JOIN sanad_communaute.media_publication m ON m.publicationId = p.id
         SET p.typeMedia = m.typeMedia, p.mime = m.mime, p.donnees = m.donnees;
    END IF;
    IF EXISTS (SELECT 1 FROM information_schema.TABLES
               WHERE TABLE_SCHEMA = 'sanad_communaute' AND TABLE_NAME = 'reaction_publication') THEN
      UPDATE sanad_module.publication p
      JOIN (
        SELECT publicationId, JSON_OBJECTAGG(utilisateurId, IF(typeReaction = 'pas_daccord', 'pas_daccord', 'adore')) AS details
          FROM sanad_communaute.reaction_publication GROUP BY publicationId
      ) r ON r.publicationId = p.id
         SET p.reactions = r.details;
    END IF;
    IF EXISTS (SELECT 1 FROM information_schema.TABLES
               WHERE TABLE_SCHEMA = 'sanad_communaute' AND TABLE_NAME = 'solution_publication') THEN
      UPDATE sanad_module.publication p JOIN sanad_communaute.solution_publication s ON s.publicationId = p.id
      JOIN sanad_module.commentaire c ON c.id = s.commentaireId AND c.publicationId = p.id
         SET p.solutionCommentaireId = c.id;
    END IF;
  END IF;

  INSERT INTO sanad_comptes.utilisateur (prenom, nom, email, motDePasse, role)
  SELECT prenom, nom, email, motDePasse, role
  FROM (
    SELECT 'Membre' AS prenom, 'Démo' AS nom, 'membre@communaute.test' AS email, '$2b$12$hEPZhoguQtrdKj57nxZWTOhu.sZRLEl3uVo5T7aK.W5Nr4fXI6LIK' AS motDePasse, 'membre' AS role
    UNION ALL
    SELECT 'Admin', 'Démo', 'admin@communaute.test', '$2b$12$p.ISMquILt4nJ46R.g3Ex.JB9.JRyAxYRTDJfQOPL2L4gRX9wIEVe', 'admin'
  ) AS demo
  WHERE NOT EXISTS (SELECT 1 FROM sanad_comptes.utilisateur);
  COMMIT;
END$$
DELIMITER ;
CALL sanad_module.initialiser_sanad();
DROP PROCEDURE sanad_module.initialiser_sanad;
