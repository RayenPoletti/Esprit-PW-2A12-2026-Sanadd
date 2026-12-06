# Tâches du projet (tableau GitHub Projects)

État à la validation « utilisateurs, sécurité et sessions ». Le module commun est découpé en 5 parties, une par membre, pour que chacun ait des commits à son nom (voir `docs/GIT-EQUIPE.md`). Colonnes du tableau : **Todo**, **In Progress**, **Done**.

## Done

| Tâche | Module | Responsable |
|---|---|---|
| Diagramme de cas d’utilisation général et détaillés | general | Toute l’équipe |
| Diagramme de classes | general | Toute l’équipe |
| README structuré selon le guide Esprit | general | Toute l’équipe |
| Intégration du template Back Office TailAdmin en MVC (Controllers, Models, Views/includes, layout) | general | Toute l’équipe |
| Schéma de la base de données MySQL (database/sanad.sql) | general | Toute l’équipe |
| Module commun · pages Front : inscription, connexion, passeport | module-commun | Toute l’équipe |
| Module commun · pages Back : utilisateurs, ajout, passeports | module-commun | Toute l’équipe |
| Module 1 · pages Front : formulaire d’audit, mes audits | module-1 | Rayen Poletti |
| Module 1 · pages Back : lieux, ajout lieu, audits, ajout audit | module-1 | Rayen Poletti |
| Module 2 · pages Front : professionnels, prise de rendez-vous | module-2 | Aziz Kouki |
| Module 2 · pages Back : professionnels, rendez-vous, formulaires | module-2 | Aziz Kouki |
| Module 3 · pages Front : programmes | module-3 | Rayen Marzougi |
| Module 3 · pages Back : programmes, séances, formulaires | module-3 | Rayen Marzougi |
| Module 4 · pages Front : communauté (publier, commenter, signaler) | module-4 | Houssem Hafsi |
| Module 4 · pages Back : publications, commentaires, modération | module-4 | Houssem Hafsi |
| Module 5 · pages Front : boutique solidaire | module-5 | Karim Bousetta |
| Module 5 · pages Back : produits, ajout produit, commandes | module-5 | Karim Bousetta |
| Intégration du template Front Office Medilab en MVC (includes, navbar dynamique) | general | Toute l’équipe |
| Création du dépôt GitHub (nom, description, topics, tuteurs invités) | general | Toute l’équipe |
| Module commun · socle sécurité : Database singleton, bootstrap (session, expiration, en-têtes) | module-commun | Rayen Poletti |
| Module commun · authentification : inscription, connexion, déconnexion, CSRF | module-commun | Aziz Kouki |
| Module commun · rôles et contrôle d’accès (requireAuth, requireRole, pages 403) | module-commun | Rayen Marzougi |
| Module commun · CRUD utilisateurs Back Office (recherche, filtres, pagination, blocage) | module-commun | Houssem Hafsi |
| Module commun · Mon compte + Mon passeport (Front Office) | module-commun | Karim Bousetta |
| Contrôle de saisie : validation.js + Validator.php (module commun) | general | Toute l’équipe |
| Structure MVC du workshop (Controllers, Models, Views/assets, Views/includes, config.php) dans les deux espaces | general | Toute l’équipe |
| Module 5 · CRUD Produit (Back Office) + boutique du Front Office lue en base | module-5 | Karim Bousetta |
| Module 2 · Fiche médicale et antécédents (patient, médecin, consentement au partage) | module-2 | Aziz Kouki |
| Module 1 · CRUD Lieu et Audit, validation des audits, points et score des lieux (FO + BO) | module-1 | Rayen Poletti |
| Module 2 · CRUD Professionnel et RendezVous, recherche selon le passeport, prise de rendez-vous (FO + BO) | module-2 | Aziz Kouki |
| Module 3 · CRUD Programme et Séance, inscription et progression (FO + BO) | module-3 | Rayen Marzougi |
| Module 4 · Publications et commentaires, signalement et modération (FO + BO) | module-4 | Houssem Hafsi |
| Module 5 · Panier, commandes en dinars ou en points, suivi des commandes (FO + BO) | module-5 | Karim Bousetta |
| Validation PHP + JavaScript de tous les formulaires | general | Toute l’équipe |
| Tableau de bord du Back Office branché sur la base | general | Toute l’équipe |

## In Progress

| Tâche | Module | Responsable |
|---|---|---|

## v2 · Corrections demandées par le tuteur (à déplacer en Done une fois fusionnées)

| Tâche | Module | Responsable |
|---|---|---|
| v2 · Structure MVC unique (site + administration dans un seul index.php) | general | Toute l’équipe |
| v2 · Nouveau design du site (clair / sombre, animations) | general | Toute l’équipe |
| v2 · Sécurité des sessions : empreinte, régénération, durée max, anti force brute | module-commun | Rayen Poletti |
| v2 · Inscription membre / aidant / professionnel avec photo de la carte professionnelle | module-commun | Aziz Kouki |
| v2 · Connexion avec Google (OAuth 2.0) | module-commun | Karim Bousetta |
| v2 · Face ID / empreinte (passkeys WebAuthn) + page Sécurité | module-commun | Karim Bousetta |
| v2 · Recherche instantanée dans les listes de l’administration | module-commun | Houssem Hafsi |
| v2 · Recherche dynamique + carte des cabinets (Leaflet / OpenStreetMap) | module-2 | Aziz Kouki |
| v2 · Espace professionnel : tableau de bord, rendez-vous à accepter, agenda, tâches, cabinet | module-2 | Aziz Kouki |
| v2 · Vérification des professionnels par l’administrateur | module-2 | Aziz Kouki |
| Module 1 · Grille d’audit de 18 critères, mesures et photo | module-1 | Rayen Poletti |
| Module 1 · CRUD Intervention (plan de travaux) | module-1 | Rayen Poletti |
| Module 1 · Travaux créés automatiquement à la validation d’un audit | module-1 | Rayen Poletti |
| Module 1 · Contre-audit après travaux et pages publiques Lieux / fiche lieu | module-1 | Rayen Poletti |
| Module 1 · Statistiques d’accessibilité (graphiques) | module-1 | Rayen Poletti |
| Module 1 · Carte des lieux et filtre par score | module-1 | Rayen Poletti |
| Module 1 · Rapport d’accessibilité imprimable (PDF) | module-1 | Rayen Poletti |
| Module 1 · Badges des ambassadeurs | module-1 | Rayen Poletti |
| Module 1 · Comparaison de deux audits d’un lieu | module-1 | Rayen Poletti |
| Module 1 · Règles : propre cabinet, urgences oubliées, audit de plus d’un an | module-1 | Rayen Poletti |
| Module 1 · Tri et pagination des audits (administration) | module-1 | Rayen Poletti |

## Todo

| Tâche | Module | Responsable |
|---|---|---|
| Fonctionnalités IA : orientation et recommandations | general | Toute l’équipe |
