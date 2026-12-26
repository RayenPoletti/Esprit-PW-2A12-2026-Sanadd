-- Sanad · schéma MySQL (une table par classe du diagramme de classes)
-- Import : phpMyAdmin > Importer > ce fichier. ATTENTION : la base « sanad » existante est supprimée puis recréée.
DROP DATABASE IF EXISTS sanad;
CREATE DATABASE IF NOT EXISTS sanad CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sanad;

-- Utilisateur · Module commun · toute l’équipe
-- motDePasse : empreinte password_hash() (jamais le mot de passe en clair) → VARCHAR(255)
CREATE TABLE utilisateur (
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

-- Passeport · Module commun · toute l’équipe (Utilisateur 1 — 0..1 Passeport : utilisateurId UNIQUE)
CREATE TABLE passeport (
  id INT AUTO_INCREMENT PRIMARY KEY,
  fauteuilRoulant TINYINT(1) NOT NULL DEFAULT 0,
  mobiliteReduite TINYINT(1) NOT NULL DEFAULT 0,
  malvoyance TINYINT(1) NOT NULL DEFAULT 0,
  surdite TINYINT(1) NOT NULL DEFAULT 0,
  accompagneAidant TINYINT(1) NOT NULL DEFAULT 0,
  precisions TEXT,
  partageAutorise TINYINT(1) NOT NULL DEFAULT 0,
  dateMiseAJour TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  utilisateurId INT NOT NULL UNIQUE,
  CONSTRAINT fk_passeport_utilisateur FOREIGN KEY (utilisateurId) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Fiche médicale · une par patient (Utilisateur 1 — 0..1 FicheMedicale)
-- partageAutorise : le patient autorise les professionnels de santé à consulter ses antécédents
CREATE TABLE ficheMedicale (
  id INT AUTO_INCREMENT PRIMARY KEY,
  groupeSanguin VARCHAR(3) NOT NULL DEFAULT '',
  allergies TEXT,
  maladiesChroniques TEXT,
  traitementsEnCours TEXT,
  partageAutorise TINYINT(1) NOT NULL DEFAULT 0,
  dateMiseAJour TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  utilisateurId INT NOT NULL UNIQUE,
  CONSTRAINT fk_fiche_utilisateur FOREIGN KEY (utilisateurId) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Consultation · antécédent écrit par un professionnel (FicheMedicale 1 — 0..* Consultation)
-- professionnelId : compte « professionnel » auteur ; SET NULL garde l'historique si ce compte est supprimé
CREATE TABLE consultation (
  id INT AUTO_INCREMENT PRIMARY KEY,
  dateConsultation DATE NOT NULL,
  specialite VARCHAR(60) NOT NULL,
  motif VARCHAR(150) NOT NULL,
  diagnostic TEXT NOT NULL,
  traitement TEXT,
  observations TEXT,
  dateCreation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ficheId INT NOT NULL,
  professionnelId INT NULL,
  CONSTRAINT fk_consultation_fiche FOREIGN KEY (ficheId) REFERENCES ficheMedicale(id) ON DELETE CASCADE,
  CONSTRAINT fk_consultation_professionnel FOREIGN KEY (professionnelId) REFERENCES utilisateur(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Lieu · Module 1 · Rayen Poletti
-- scoreAccessibilite (sur 5) est recalculé à partir des audits validés
CREATE TABLE lieu (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  adresse VARCHAR(200) NOT NULL,
  ville VARCHAR(50) NOT NULL,
  latitude DECIMAL(9,6) NULL,
  longitude DECIMAL(9,6) NULL,
  scoreAccessibilite DECIMAL(3,1) NULL,
  aReverifier TINYINT(1) NOT NULL DEFAULT 0  -- 1 = travaux terminés depuis le dernier audit validé : contre-audit demandé
) ENGINE=InnoDB;

-- Audit · Module 1 · Rayen Poletti (Lieu 1 — 0..* Audit, réalisé par un ambassadeur)
CREATE TABLE audit (
  id INT AUTO_INCREMENT PRIMARY KEY,
  dateAudit DATE NOT NULL,
  rampe TINYINT(1) NOT NULL DEFAULT 0,
  porteLarge TINYINT(1) NOT NULL DEFAULT 0,
  ascenseur TINYINT(1) NOT NULL DEFAULT 0,
  toilettesAdaptees TINYINT(1) NOT NULL DEFAULT 0,
  parkingPMR TINYINT(1) NOT NULL DEFAULT 0,
  accueilLSF TINYINT(1) NOT NULL DEFAULT 0,
  -- critères ajoutés (v4) : accès extérieur, circulation, sanitaires, communication, soins
  cheminement TINYINT(1) NOT NULL DEFAULT 0,
  porteAuto TINYINT(1) NOT NULL DEFAULT 0,
  couloirsLarges TINYINT(1) NOT NULL DEFAULT 0,
  solAntiderapant TINYINT(1) NOT NULL DEFAULT 0,
  eclairage TINYINT(1) NOT NULL DEFAULT 0,
  barresAppui TINYINT(1) NOT NULL DEFAULT 0,
  signaletique TINYINT(1) NOT NULL DEFAULT 0,
  boucleMagnetique TINYINT(1) NOT NULL DEFAULT 0,
  personnelForme TINYINT(1) NOT NULL DEFAULT 0,
  tableReglable TINYINT(1) NOT NULL DEFAULT 0,
  salleAttente TINYINT(1) NOT NULL DEFAULT 0,
  chienGuide TINYINT(1) NOT NULL DEFAULT 0,
  -- mesures relevées sur place
  largeurPorte SMALLINT NULL,          -- en cm
  nbMarches TINYINT NULL,              -- marches à l'entrée
  noteAccueil TINYINT NULL,            -- 1 à 5
  commentaire TEXT NOT NULL,
  nbPhotos INT NOT NULL DEFAULT 0,
  photo VARCHAR(100) NOT NULL DEFAULT '',
  contreAudit TINYINT(1) NOT NULL DEFAULT 0,  -- 1 = audit validé alors que le lieu attendait un contre-audit après travaux
  statut ENUM('en_attente','valide','refuse') NOT NULL DEFAULT 'en_attente',
  lieuId INT NOT NULL,
  utilisateurId INT NOT NULL,
  CONSTRAINT fk_audit_lieu FOREIGN KEY (lieuId) REFERENCES lieu(id) ON DELETE CASCADE,
  CONSTRAINT fk_audit_utilisateur FOREIGN KEY (utilisateurId) REFERENCES utilisateur(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Intervention · Module 1 · Rayen Poletti : travaux à faire au cabinet (Lieu 1 — 0..* Intervention ;
-- créée automatiquement à la validation d'un Audit qui révèle un manque : Audit 0..1 — 0..* Intervention)
CREATE TABLE intervention (
  id INT AUTO_INCREMENT PRIMARY KEY,
  type ENUM('rampe','porte','ascenseur','sanitaires','parking','cheminement','signaletique','boucle_magnetique','formation','equipement','autre') NOT NULL,
  titre VARCHAR(120) NOT NULL,
  description TEXT NOT NULL,
  priorite ENUM('urgente','haute','normale','basse') NOT NULL DEFAULT 'normale',
  statut ENUM('a_faire','planifiee','en_cours','terminee','annulee') NOT NULL DEFAULT 'a_faire',
  coutEstime DECIMAL(10,2) NULL,
  datePrevue DATE NULL,
  dateRealisation DATE NULL,
  prestataire VARCHAR(100) NOT NULL DEFAULT '',
  dateCreation DATETIME NOT NULL,
  lieuId INT NOT NULL,
  auditId INT NULL,
  CONSTRAINT fk_intervention_lieu FOREIGN KEY (lieuId) REFERENCES lieu(id) ON DELETE CASCADE,
  CONSTRAINT fk_intervention_audit FOREIGN KEY (auditId) REFERENCES audit(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Professionnel · Module 2 · Aziz Kouki (exerce dans un Lieu)
CREATE TABLE professionnel (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(50) NOT NULL,
  prenom VARCHAR(50) NOT NULL,
  specialite VARCHAR(50) NOT NULL,
  telephone VARCHAR(20) NOT NULL,
  valide TINYINT(1) NOT NULL DEFAULT 0,
  numeroOrdre VARCHAR(30) NOT NULL DEFAULT '',
  carteProfessionnelle VARCHAR(100) NOT NULL DEFAULT '',
  motifRefus VARCHAR(255) NOT NULL DEFAULT '',
  description VARCHAR(500) NOT NULL DEFAULT '',
  lieuId INT NOT NULL,
  utilisateurId INT NULL UNIQUE,
  CONSTRAINT fk_professionnel_lieu FOREIGN KEY (lieuId) REFERENCES lieu(id) ON DELETE RESTRICT,
  CONSTRAINT fk_professionnel_utilisateur FOREIGN KEY (utilisateurId) REFERENCES utilisateur(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Tâche · Module 2 · Aziz Kouki (liste de tâches de l'espace professionnel : Professionnel 1 — 0..* Tache)
CREATE TABLE tache (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(120) NOT NULL,
  echeance DATE NULL,
  priorite ENUM('basse','normale','haute') NOT NULL DEFAULT 'normale',
  faite TINYINT(1) NOT NULL DEFAULT 0,
  dateCreation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  professionnelId INT NOT NULL,
  CONSTRAINT fk_tache_professionnel FOREIGN KEY (professionnelId) REFERENCES professionnel(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- RendezVous · Module 2 · Aziz Kouki (Professionnel 1 — 0..* RendezVous, pris par un Utilisateur)
CREATE TABLE rendez_vous (
  id INT AUTO_INCREMENT PRIMARY KEY,
  dateHeure DATETIME NOT NULL,
  motif VARCHAR(150) NOT NULL,
  statut ENUM('en_attente','confirme','refuse','annule','termine') NOT NULL DEFAULT 'en_attente',
  passeportTransmis TINYINT(1) NOT NULL DEFAULT 0,
  professionnelId INT NOT NULL,
  utilisateurId INT NOT NULL,
  CONSTRAINT fk_rendez_vous_professionnel FOREIGN KEY (professionnelId) REFERENCES professionnel(id) ON DELETE RESTRICT,
  CONSTRAINT fk_rendez_vous_utilisateur FOREIGN KEY (utilisateurId) REFERENCES utilisateur(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Programme · Module 3 · Rayen Marzougi
-- formats : liste séparée par des virgules (video,audio,facile)
CREATE TABLE programme (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(100) NOT NULL,
  description TEXT NOT NULL,
  niveau ENUM('Débutant','Intermédiaire','Tous niveaux') NOT NULL DEFAULT 'Tous niveaux',
  formats VARCHAR(50) NOT NULL DEFAULT ''
) ENGINE=InnoDB;

-- Seance · Module 3 · Rayen Marzougi (Programme 1 — 1..* Seance, composition)
CREATE TABLE seance (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(100) NOT NULL,
  ordre INT NOT NULL DEFAULT 1,
  dureeMin INT NOT NULL,
  urlVideo VARCHAR(255) NOT NULL DEFAULT '',
  urlAudio VARCHAR(255) NOT NULL DEFAULT '',
  programmeId INT NOT NULL,
  CONSTRAINT fk_seance_programme FOREIGN KEY (programmeId) REFERENCES programme(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Publication · Module 4 · Houssem Hafsi
CREATE TABLE publication (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(120) NOT NULL DEFAULT '',
  categorie VARCHAR(20) NOT NULL DEFAULT 'autre',
  contenu TEXT NOT NULL,
  datePublication DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  statut ENUM('publie','signale','masque') NOT NULL DEFAULT 'publie',
  utilisateurId INT NOT NULL,
  typeMedia ENUM('photo','vocal') NULL,          -- publication texte si NULL
  mime VARCHAR(32) NULL,
  donnees MEDIUMBLOB NULL,                        -- photo ou message vocal (2 Mo maximum)
  reactions JSON NULL,                            -- {"idUtilisateur": "adore" | "pas_daccord"}
  solutionCommentaireId INT NULL,                 -- commentaire retenu comme réponse par l'auteur
  CONSTRAINT fk_publication_utilisateur FOREIGN KEY (utilisateurId) REFERENCES utilisateur(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Commentaire · Module 4 · Houssem Hafsi (Publication 1 — 0..* Commentaire, composition)
CREATE TABLE commentaire (
  id INT AUTO_INCREMENT PRIMARY KEY,
  contenu TEXT NOT NULL,
  dateCommentaire DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  statut ENUM('publie','signale','masque') NOT NULL DEFAULT 'publie',
  publicationId INT NOT NULL,
  utilisateurId INT NOT NULL,
  parentId INT NULL,                              -- réponse à un autre commentaire
  CONSTRAINT fk_commentaire_parent FOREIGN KEY (parentId) REFERENCES commentaire(id) ON DELETE CASCADE,
  CONSTRAINT fk_commentaire_publication FOREIGN KEY (publicationId) REFERENCES publication(id) ON DELETE CASCADE,
  CONSTRAINT fk_commentaire_utilisateur FOREIGN KEY (utilisateurId) REFERENCES utilisateur(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Produit · Module 5 · Karim Bousetta
CREATE TABLE produit (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  description TEXT NOT NULL,
  etat ENUM('Reconditionné','Don') NOT NULL DEFAULT 'Reconditionné',
  prix DECIMAL(10,2) NOT NULL DEFAULT 0,
  stock INT NOT NULL DEFAULT 0,
  poidsKg DECIMAL(10,2) NULL,
  image VARCHAR(100) NOT NULL DEFAULT ''          -- photo du produit (dossier uploads/produits/)
) ENGINE=InnoDB;

-- Commande · Module 5 · Karim Bousetta
CREATE TABLE commande (
  id INT AUTO_INCREMENT PRIMARY KEY,
  dateCommande DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  montantTotal DECIMAL(10,2) NOT NULL DEFAULT 0,
  pointsUtilises INT NOT NULL DEFAULT 0,
  statut ENUM('en_attente','preparation','livree','annulee') NOT NULL DEFAULT 'en_attente',
  utilisateurId INT NOT NULL,
  CONSTRAINT fk_commande_utilisateur FOREIGN KEY (utilisateurId) REFERENCES utilisateur(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Classe d'association Inscription (Utilisateur 0..* — 0..* Programme) · Module 3
CREATE TABLE inscription (
  utilisateurId INT NOT NULL,
  programmeId INT NOT NULL,
  dateInscription DATE NOT NULL,
  progression INT NOT NULL DEFAULT 0,
  PRIMARY KEY (utilisateurId, programmeId),
  CONSTRAINT fk_inscription_utilisateur FOREIGN KEY (utilisateurId) REFERENCES utilisateur(id) ON DELETE CASCADE,
  CONSTRAINT fk_inscription_programme FOREIGN KEY (programmeId) REFERENCES programme(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Classe d'association LigneCommande (Commande 0..* — 1..* Produit) · Module 5
CREATE TABLE ligneCommande (
  commandeId INT NOT NULL,
  produitId INT NOT NULL,
  quantite INT NOT NULL DEFAULT 1,
  prixUnitaire DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (commandeId, produitId),
  CONSTRAINT fk_ligne_commande FOREIGN KEY (commandeId) REFERENCES commande(id) ON DELETE CASCADE,
  CONSTRAINT fk_ligne_produit FOREIGN KEY (produitId) REFERENCES produit(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =====================================================================
-- Comptes de démonstration (mots de passe hachés avec password_hash)
--   admin@sanad.tn        / Admin@1234   → rôle admin  (Back Office)
--   les autres comptes    / Membre@1234  → Front Office
-- =====================================================================
-- Sécurité (module commun)
-- =====================================================================
-- Passkey : clé d'accès WebAuthn (Face ID, Touch ID, Windows Hello, empreinte). Utilisateur 1 — 0..* Passkey
-- On ne stocke QUE la clé publique : la donnée biométrique ne quitte jamais l'appareil.
CREATE TABLE passkey (
  id INT AUTO_INCREMENT PRIMARY KEY,
  credentialId VARCHAR(255) NOT NULL UNIQUE,
  clePublique TEXT NOT NULL,
  compteur INT UNSIGNED NOT NULL DEFAULT 0,
  nom VARCHAR(60) NOT NULL,
  dateCreation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  dernierUsage DATETIME NULL,
  utilisateurId INT NOT NULL,
  CONSTRAINT fk_passkey_utilisateur FOREIGN KEY (utilisateurId) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Tentatives de connexion échouées (anti force brute : 5 échecs en 15 min = blocage temporaire)
CREATE TABLE tentativeConnexion (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  dateTentative TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_tentative_email (email),
  INDEX idx_tentative_ip (ip)
) ENGINE=InnoDB;

-- Historique des connexions réussies (affiché dans « Mon compte › Sécurité »)
CREATE TABLE journalConnexion (
  id INT AUTO_INCREMENT PRIMARY KEY,
  methode ENUM('motdepasse','google','passkey') NOT NULL,
  ip VARCHAR(45) NOT NULL,
  navigateur VARCHAR(255) NOT NULL DEFAULT '',
  dateConnexion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  utilisateurId INT NOT NULL,
  CONSTRAINT fk_journal_utilisateur FOREIGN KEY (utilisateurId) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
INSERT INTO utilisateur (nom, prenom, email, motDePasse, telephone, ville, role, statut, points) VALUES
('Sanad', 'Admin', 'admin@sanad.tn', '$2y$10$5EKE9np7FqiQQLAjJzGc6eqLIbrYlOL12FZfCHmmScJALPtG5EqMu', '+216 71 000 000', 'Tunis', 'admin', 'actif', 0),
('Ben Ali', 'Amira', 'amira@exemple.tn', '$2y$10$DbLbBcoStQ4WZuFu7FA3wee9OKs14veYxueyEO6Ec/H8m5YMdLgN2', '+216 20 123 456', 'Tunis', 'ambassadeur', 'actif', 120),
('Mejri', 'Hédi', 'hedi@exemple.tn', '$2y$10$DbLbBcoStQ4WZuFu7FA3wee9OKs14veYxueyEO6Ec/H8m5YMdLgN2', '+216 22 456 789', 'Béja', 'membre', 'actif', 60),
('Kefi', 'Salma', 'salma@exemple.tn', '$2y$10$DbLbBcoStQ4WZuFu7FA3wee9OKs14veYxueyEO6Ec/H8m5YMdLgN2', '', 'Tunis', 'aidant', 'actif', 20),
('Ben Salah', 'Leila', 'leila@exemple.tn', '$2y$10$DbLbBcoStQ4WZuFu7FA3wee9OKs14veYxueyEO6Ec/H8m5YMdLgN2', '+216 98 765 432', 'Tunis', 'professionnel', 'actif', 0),
('Toumi', 'Mourad', 'mourad@exemple.tn', '$2y$10$DbLbBcoStQ4WZuFu7FA3wee9OKs14veYxueyEO6Ec/H8m5YMdLgN2', '', 'Sfax', 'membre', 'bloque', 0),
('Haddad', 'Nizar', 'nizar@exemple.tn', '$2y$10$DbLbBcoStQ4WZuFu7FA3wee9OKs14veYxueyEO6Ec/H8m5YMdLgN2', '+216 55 321 654', 'Sousse', 'professionnel', 'actif', 0);

INSERT INTO passeport (utilisateurId, fauteuilRoulant, mobiliteReduite, malvoyance, surdite, accompagneAidant, precisions, partageAutorise) VALUES
(2, 1, 0, 0, 0, 1, 'Fauteuil manuel de 68 cm de large. Ma sœur m’accompagne.', 1),
(3, 0, 1, 0, 0, 0, 'Je ne peux pas monter plus de 3 marches.', 1);

-- Produits de la boutique solidaire (module 5)
-- Photos de démonstration : uploads/produits/ (illustrations créées pour le projet)
INSERT INTO produit (nom, description, etat, prix, stock, poidsKg, image) VALUES
('Fauteuil roulant pliant', 'Fauteuil manuel révisé, largeur d’assise 45 cm, freins neufs. Retrait à Tunis.', 'Reconditionné', 350, 4, 18, '18f5e2fed2df6b711fe583439b09c1c0.png'),
('Déambulateur 4 roues', 'Déambulateur avec siège et panier, hauteur réglable.', 'Reconditionné', 120, 6, 8, 'ee91926f6914c6793fa254dc4b30bf4a.png'),
('Siège de douche pliant', 'Siège mural rabattable, offert par un membre. Réservé aux membres.', 'Don', 0, 3, 4, '56fd2a388d744e21519aac3d459269bc.png'),
('Loupe électronique', 'Écran 5 pouces, zoom x2 à x22, contrastes réglables. Idéale pour la malvoyance.', 'Reconditionné', 90, 5, 1, '843807ce2ebb575196d8e77eed167e07.png'),
('Lit médicalisé', 'Lit électrique 3 fonctions avec barrières. Livraison à organiser avec le donateur.', 'Don', 0, 1, 65, '42dfc5892ff4addad29201aa27e7959b.png'),
('Coussin anti-escarres', 'Coussin à mémoire de forme, housse lavable neuve.', 'Reconditionné', 45, 10, 2, '9a6df28eb30bac81395d85d7e0ce89a2.png');

-- Fiches médicales de démonstration (Leila Ben Salah, id 5, est le compte « professionnel »)
INSERT INTO ficheMedicale (utilisateurId, groupeSanguin, allergies, maladiesChroniques, traitementsEnCours, partageAutorise) VALUES
(2, 'O+', 'Pénicilline', 'Paraplégie (lésion médullaire D10)', 'Baclofène 10 mg matin et soir', 1),
(3, 'A-', '', 'Hypertension artérielle', 'Amlodipine 5 mg', 0);

INSERT INTO consultation (ficheId, professionnelId, dateConsultation, specialite, motif, diagnostic, traitement, observations) VALUES
(1, 5, '2026-10-02', 'Cardiologie', 'Palpitations à l’effort', 'ECG normal, tachycardie sinusale isolée.', 'Pas de traitement. Hydratation.', 'Revoir si les symptômes reviennent. Accès au cabinet par la rampe latérale.'),
(1, 5, '2026-11-05', 'Cardiologie', 'Contrôle', 'Bilan rassurant, tension 12/8.', '', 'Contrôle dans un an.');

-- =====================================================================
-- Données de démonstration des modules 1 à 5
-- (utilisateurs : 1 admin, 2 Amira ambassadrice, 3 Hédi, 4 Salma, 5 Leila professionnelle, 6 Mourad bloqué, 7 Nizar professionnel en attente)
-- =====================================================================
INSERT INTO lieu (nom, adresse, ville, latitude, longitude, scoreAccessibilite) VALUES
('Cabinet Ben Salah', '12 rue de Marseille', 'Tunis', 36.800800, 10.180000, 3.8),
('Clinique El Menzah', 'Avenue Taieb Mhiri, El Menzah 6', 'Tunis', 36.842000, 10.170000, 5.0),
('Cabinet Gharbi', '5 avenue Habib Bourguiba', 'Béja', 36.725600, 9.181700, 2.3),
('Centre Jaziri', '20 rue Ibn Khaldoun', 'Sousse', 35.825600, 10.636000, NULL),
('Cabinet Chaouch', '8 rue de Rome', 'Bizerte', 37.274400, 9.873900, 1.5),
('Cabinet Haddad', '14 avenue Léopold Senghor', 'Sousse', 35.830500, 10.630200, NULL);
-- Cabinet Gharbi (lieu 3) : la place PMR a été créée après le dernier audit → contre-audit demandé
UPDATE lieu SET aReverifier = 1 WHERE id = 3;

INSERT INTO audit (lieuId, utilisateurId, dateAudit, rampe, porteLarge, ascenseur, toilettesAdaptees, parkingPMR, accueilLSF,
  cheminement, porteAuto, couloirsLarges, solAntiderapant, eclairage, barresAppui, signaletique, boucleMagnetique, personnelForme, tableReglable, salleAttente, chienGuide,
  largeurPorte, nbMarches, noteAccueil, commentaire, statut) VALUES
(1, 2, '2026-10-12', 1, 1, 1, 1, 1, 0,  1, 0, 1, 1, 1, 1, 0, 0, 1, 0, 1, 1,  95, 0, 4, 'Rampe à l’entrée, ascenseur large, toilettes adaptées au 1er étage. Pas d’accueil en langue des signes ni de boucle magnétique.', 'valide'),
(2, 2, '2026-10-20', 1, 1, 1, 1, 1, 1,  1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 110, 0, 5, 'Clinique entièrement accessible, personnel formé à la langue des signes.', 'valide'),
(3, 2, '2026-11-02', 1, 1, 0, 1, 0, 0,  1, 0, 0, 1, 1, 0, 0, 0, 0, 0, 1, 1,  90, 0, 4, 'Cabinet au rez-de-chaussée mais pas de place de parking réservée ni de barres d’appui aux toilettes.', 'valide'),
(4, 2, '2026-11-15', 1, 0, 0, 0, 1, 0,  0, 0, 0, 0, 1, 0, 0, 0, 0, 0, 0, 0,  70, 2, 3, 'Porte trop étroite pour un fauteuil (70 cm) et deux marches à l’entrée.', 'en_attente'),
-- Cabinet Chaouch (lieu 5) : deux audits de 2025 → comparaison sur la fiche, et dernier audit de plus d'un an (« à revérifier »)
(5, 2, '2025-03-08', 0, 0, 0, 0, 0, 0,  1, 0, 0, 1, 1, 0, 0, 0, 0, 0, 1, 1,  75, 3, 2, 'Trois marches à l’entrée et porte étroite : inaccessible en fauteuil.', 'valide'),
(5, 2, '2025-09-03', 1, 0, 0, 0, 1, 0,  1, 0, 0, 1, 1, 0, 1, 0, 1, 0, 1, 1,  75, 0, 4, 'Une rampe a été posée et une place PMR créée. La porte reste trop étroite (75 cm).', 'valide');

-- Plan de travaux (interventions) : créées à la validation des audits ci-dessus
INSERT INTO intervention (type, titre, description, priorite, statut, coutEstime, datePrevue, dateRealisation, prestataire, dateCreation, lieuId, auditId) VALUES
('formation', 'Former l’accueil à la langue des signes', 'Aucun membre de l’accueil ne signe (audit du 12/10/2026).', 'normale', 'planifiee', 500.00, '2026-12-14', NULL, 'Association Voix des Sourds', '2026-10-13 09:00:00', 1, 1),
('boucle_magnetique', 'Installer une boucle magnétique à l’accueil', 'Pour les patients appareillés (audit du 12/10/2026).', 'normale', 'a_faire', 600.00, NULL, NULL, '', '2026-10-13 09:00:00', 1, 1),
('parking', 'Créer une place de parking PMR', 'Aucune place réservée devant le cabinet (audit du 02/11/2026).', 'haute', 'terminee', 300.00, '2026-11-20', '2026-11-22', 'Municipalité de Sfax', '2026-11-03 10:00:00', 3, 3),
('sanitaires', 'Poser des barres d’appui aux toilettes', 'Toilettes sans barres d’appui (audit du 02/11/2026).', 'haute', 'en_cours', 450.00, '2026-12-05', NULL, 'Plomberie Ben Amor', '2026-11-03 10:00:00', 3, 3),
-- Travaux urgents oubliés (prévus il y a plus de 30 jours, jamais commencés) → alerte dans l'administration
('porte', 'Élargir la porte d’entrée à 90 cm', 'Porte de 75 cm, infranchissable en fauteuil (audit du 03/09/2025).', 'urgente', 'a_faire', 1800.00, '2025-11-15', NULL, 'Menuiserie Chaouch', '2025-09-04 09:00:00', 5, 6);

-- Leila (utilisateur 5) est reliée à sa fiche professionnelle : elle a accès à l'espace professionnel.
-- Nizar (utilisateur 7) vient de s'inscrire : sa carte professionnelle attend la vérification de l'administrateur.
INSERT INTO professionnel (nom, prenom, specialite, telephone, valide, numeroOrdre, carteProfessionnelle, description, lieuId, utilisateurId) VALUES
('Ben Salah', 'Leila', 'Cardiologie', '+216 71 100 200', 1, 'CNOM-11842', '', 'Cardiologue, consultations adaptées aux personnes à mobilité réduite.', 1, 5),
('Trabelsi', 'Mehdi', 'Dermatologie', '+216 71 300 400', 1, '', '', '', 2, NULL),
('Gharbi', 'Sonia', 'Médecine générale', '+216 78 450 120', 1, '', '', '', 3, NULL),
('Jaziri', 'Karim', 'Kinésithérapie', '+216 73 220 330', 1, '', '', '', 4, NULL),
('Chaouch', 'Amel', 'Ophtalmologie', '+216 72 440 550', 0, '', '', '', 5, NULL),
('Haddad', 'Nizar', 'Psychologie', '+216 55 321 654', 0, 'CNOM-20517', 'demo-carte-nizar.png', 'Psychologue clinicien.', 6, 7);

INSERT INTO tache (titre, echeance, priorite, faite, professionnelId) VALUES
('Rappeler Mme Ben Ali pour ses résultats', '2026-12-01', 'haute', 0, 1),
('Commander une rampe amovible pour le cabinet', '2026-12-15', 'normale', 0, 1),
('Mettre à jour mes horaires de décembre', NULL, 'basse', 1, 1);

INSERT INTO rendez_vous (dateHeure, motif, statut, passeportTransmis, professionnelId, utilisateurId) VALUES
-- Dates en 2027 pour que les demandes restent « à venir » pendant toute l'année de projet
('2027-01-14 10:00:00', 'Contrôle annuel', 'confirme', 1, 1, 2),
('2027-01-20 15:30:00', 'Douleurs au genou', 'en_attente', 1, 4, 3),
('2027-01-15 09:00:00', 'Essoufflement à l’effort', 'en_attente', 1, 1, 3),
('2027-01-15 14:30:00', 'Suivi de tension', 'en_attente', 0, 1, 4),
('2026-11-20 11:00:00', 'Bilan cardiaque', 'termine', 1, 1, 2);

INSERT INTO programme (titre, description, niveau, formats) VALUES
('Yoga sur chaise', 'Des mouvements doux, assis, pour gagner en souplesse sans risque de chute.', 'Débutant', 'video,audio,facile'),
('Gestion du stress', 'Respiration, relaxation et petites habitudes pour mieux vivre la maladie au quotidien.', 'Tous niveaux', 'audio,facile'),
('Marche douce seniors', 'Un programme progressif pour reprendre la marche en sécurité.', 'Débutant', 'video,facile');

INSERT INTO seance (programmeId, titre, ordre, dureeMin, urlVideo, urlAudio) VALUES
(1, 'Réveil des épaules', 1, 10, 'https://www.youtube.com/watch?v=exemple1', ''),
(1, 'Dos et nuque', 2, 12, 'https://www.youtube.com/watch?v=exemple2', ''),
(1, 'Respiration et détente', 3, 8, '', 'https://exemple.tn/audio/respiration.mp3'),
(2, 'Respirer en carré', 1, 6, '', 'https://exemple.tn/audio/carre.mp3'),
(2, 'Scanner corporel', 2, 15, '', 'https://exemple.tn/audio/scanner.mp3'),
(3, 'Premiers pas', 1, 15, 'https://www.youtube.com/watch?v=exemple3', '');

INSERT INTO inscription (utilisateurId, programmeId, dateInscription, progression) VALUES
(2, 1, '2026-11-01', 2), (3, 2, '2026-11-05', 1);

INSERT INTO publication (titre, categorie, contenu, datePublication, statut, utilisateurId, reactions) VALUES
('Kiné accessible à Sousse ?', 'reeducation', 'Quel kinésithérapeute accessible recommandez-vous à Sousse ? Je suis en fauteuil.', '2026-11-10 09:15:00', 'publie', 3, '{"2": "adore"}'),
('Merci à la Clinique El Menzah', 'soutien', 'Merci à l’équipe de la Clinique El Menzah : accueil en langue des signes parfait pour mon fils.', '2026-11-12 18:40:00', 'publie', 4, '{"2": "adore", "3": "adore"}'),
('Médicaments pas chers', 'autre', 'Vends des médicaments pas chers, contactez-moi en privé.', '2026-11-14 22:05:00', 'signale', 6, NULL);

INSERT INTO commentaire (contenu, dateCommentaire, statut, publicationId, utilisateurId) VALUES
('Le Centre Jaziri a une rampe, mais la porte est étroite. Un audit est en cours.', '2026-11-10 11:00:00', 'publie', 1, 2),
('Très contente de lire ça !', '2026-11-13 08:30:00', 'publie', 2, 2),
('Merci, je vais attendre le résultat de l’audit avant d’y aller.', '2026-11-10 14:20:00', 'publie', 1, 3);

-- La réponse du commentaire 3 est une réponse au commentaire 1
UPDATE commentaire SET parentId = 1 WHERE id = 3;

INSERT INTO commande (dateCommande, montantTotal, pointsUtilises, statut, utilisateurId) VALUES
('2026-11-08 14:20:00', 45.00, 0, 'livree', 3),
('2026-11-16 10:05:00', 0.00, 900, 'en_attente', 2);

INSERT INTO ligneCommande (commandeId, produitId, quantite, prixUnitaire) VALUES
(1, 6, 1, 45.00),
(2, 4, 1, 90.00);
