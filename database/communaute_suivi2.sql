-- Mise à jour du module Communauté sur la base sanad de l’équipe.
SET @sanad_migration = IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'sanad' AND TABLE_NAME = 'publication' AND COLUMN_NAME = 'titre'),
  'SELECT 1 WHERE 1 = 0',
  'ALTER TABLE sanad.publication ADD COLUMN titre VARCHAR(120) NOT NULL DEFAULT '''''
);
PREPARE migration FROM @sanad_migration;
EXECUTE migration;
DEALLOCATE PREPARE migration;

SET @sanad_migration = IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'sanad' AND TABLE_NAME = 'publication' AND COLUMN_NAME = 'categorie'),
  'SELECT 1 WHERE 1 = 0',
  'ALTER TABLE sanad.publication ADD COLUMN categorie VARCHAR(20) NOT NULL DEFAULT ''autre'''
);
PREPARE migration FROM @sanad_migration;
EXECUTE migration;
DEALLOCATE PREPARE migration;

SET @sanad_migration = IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'sanad' AND TABLE_NAME = 'publication' AND COLUMN_NAME = 'typeMedia'),
  'SELECT 1 WHERE 1 = 0',
  'ALTER TABLE sanad.publication ADD COLUMN typeMedia ENUM(''photo'',''vocal'') NULL'
);
PREPARE migration FROM @sanad_migration;
EXECUTE migration;
DEALLOCATE PREPARE migration;

SET @sanad_migration = IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'sanad' AND TABLE_NAME = 'publication' AND COLUMN_NAME = 'mime'),
  'SELECT 1 WHERE 1 = 0',
  'ALTER TABLE sanad.publication ADD COLUMN mime VARCHAR(32) NULL'
);
PREPARE migration FROM @sanad_migration;
EXECUTE migration;
DEALLOCATE PREPARE migration;

SET @sanad_migration = IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'sanad' AND TABLE_NAME = 'publication' AND COLUMN_NAME = 'donnees'),
  'SELECT 1 WHERE 1 = 0',
  'ALTER TABLE sanad.publication ADD COLUMN donnees MEDIUMBLOB NULL'
);
PREPARE migration FROM @sanad_migration;
EXECUTE migration;
DEALLOCATE PREPARE migration;

SET @sanad_migration = IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'sanad' AND TABLE_NAME = 'publication' AND COLUMN_NAME = 'reactions'),
  'SELECT 1 WHERE 1 = 0',
  'ALTER TABLE sanad.publication ADD COLUMN reactions JSON NULL'
);
PREPARE migration FROM @sanad_migration;
EXECUTE migration;
DEALLOCATE PREPARE migration;

SET @sanad_migration = IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'sanad' AND TABLE_NAME = 'publication' AND COLUMN_NAME = 'solutionCommentaireId'),
  'SELECT 1 WHERE 1 = 0',
  'ALTER TABLE sanad.publication ADD COLUMN solutionCommentaireId INT NULL'
);
PREPARE migration FROM @sanad_migration;
EXECUTE migration;
DEALLOCATE PREPARE migration;

SET @sanad_migration = IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'sanad' AND TABLE_NAME = 'commentaire' AND COLUMN_NAME = 'parentId'),
  'SELECT 1 WHERE 1 = 0',
  'ALTER TABLE sanad.commentaire ADD COLUMN parentId INT NULL'
);
PREPARE migration FROM @sanad_migration;
EXECUTE migration;
DEALLOCATE PREPARE migration;

SET @sanad_migration = IF(
  EXISTS (SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = 'sanad' AND TABLE_NAME = 'commentaire' AND CONSTRAINT_NAME = 'fk_commentaire_parent'),
  'SELECT 1 WHERE 1 = 0',
  'ALTER TABLE sanad.commentaire ADD CONSTRAINT fk_commentaire_parent FOREIGN KEY (parentId) REFERENCES sanad.commentaire(id) ON DELETE CASCADE'
);
PREPARE migration FROM @sanad_migration;
EXECUTE migration;
DEALLOCATE PREPARE migration;
