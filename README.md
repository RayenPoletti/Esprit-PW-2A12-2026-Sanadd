# Sanad – Plateforme de santé accessible

> **La santé accessible, vérifiée par ceux qui la vivent.**
> Projet développé à **Esprit School of Engineering – Tunisia** · Projet Technologies Web 2A · Année universitaire 2026–2027.

## Table des matières

- [Overview](#overview)
- [Features](#features)
- [Tech Stack](#tech-stack)
- [Architecture](#architecture)
- [Contributors](#contributors)
- [Academic Context](#academic-context)
- [Sécurité, rôles et sessions](#sécurité-rôles-et-sessions)
- [Getting Started](#getting-started)
- [Utilisation](#utilisation)
- [Contribution](#contribution)
- [Acknowledgments](#acknowledgments)
- [Licence](#licence)

## Overview

This project was developed as part of the **Projet Technologies Web – 2nd Year Engineering Program** at **Esprit School of Engineering** (Academic Year 2026–2027).

**Sanad** (« soutien » en arabe) est une application web de santé et de bien-être inclusive.

**Le problème :** aujourd’hui, aucun site ne dit si un cabinet médical est vraiment accessible. Une personne en fauteuil, malvoyante ou sourde découvre souvent sur place que rien n’est prévu pour elle.

**Notre solution :**
- des **ambassadeurs**, des patients volontaires, vérifient sur place l’accessibilité des cabinets ;
- le **passeport d’accessibilité** du patient est transmis au cabinet avant chaque rendez-vous ;
- des **points solidaires** récompensent les audits et sont utilisables dans la boutique de matériel reconditionné.

Le projet contribue aux Objectifs de développement durable 3, 10, 11 et 12.

## Features

| Module | Responsable | Site (utilisateurs) | Administration | Jointure |
|---|---|---|---|---|
| Commun : comptes, sécurité, passeport | Toute l’équipe | Inscription **membre / aidant / professionnel**, connexion par mot de passe, **Google** ou **Face ID / empreinte** (passkeys), mon compte, page **Sécurité** (appareils, historique des connexions), mon passeport | CRUD utilisateurs, rôles, blocage, passeports, **recherche instantanée** | Utilisateur 1 — 0..1 Passeport · Utilisateur 1 — 0..* Passkey |
| 1 · Audits d’accessibilité et travaux | Rayen Poletti | L’ambassadeur audite un lieu avec une **grille de 18 critères en 5 catégories**, des mesures (largeur de porte, marches, note d’accueil) et une photo · pages publiques **Lieux** (recherche instantanée) et **fiche d’un lieu** (score par catégorie, plan de travaux, historique) · classement des ambassadeurs | CRUD lieux, audits et **interventions** (plan de travaux) ; validation d’un audit : **+50 points**, **score pondéré** recalculé et **travaux créés automatiquement** pour chaque manque | Lieu 1 — 0..* Audit · Lieu 1 — 0..* Intervention |
| 2 · Professionnels et rendez-vous | Aziz Kouki | **Recherche dynamique** + **carte des cabinets** (OpenStreetMap), filtre selon le passeport, prise de rendez-vous, fiche médicale · **Espace professionnel** : tableau de bord, demandes à accepter / refuser, agenda de la semaine, patients, tâches, cabinet sur la carte | **Vérification des professionnels** (photo de la carte professionnelle), CRUD professionnels et rendez-vous | Professionnel 1 — 0..* RendezVous · Professionnel 1 — 0..* Tache · FicheMedicale 1 — 0..* Consultation |
| 3 · Programmes bien-être | Rayen Marzougi | Catalogue, détail des séances, inscription, progression séance par séance | CRUD programmes et séances (un programme sans séance est invisible : 1..*) | Programme 1 — 1..* Séance · Inscription |
| 4 · Communauté d’entraide | Houssem Hafsi | Publier, commenter, signaler, supprimer ses messages | Modération : publier / masquer, modifier, supprimer | Publication 1 — 0..* Commentaire |
| 5 · Boutique solidaire | Karim Bousetta | Panier, commande payée **en dinars ou en points** (transaction, contrôle du stock), annulation | CRUD produits, suivi des commandes (annuler rend le stock et les points) | Commande 0..* — 1..* Produit (LigneCommande) |

Design : thème clair / sombre, animations à l’apparition (désactivées si l’utilisateur le demande dans son système), navigation au clavier, contrastes WCAG AA.

## Tech Stack

### Frontend
- HTML5, CSS3, JavaScript (sans framework)
- **Site :** design Sanad sur Bootstrap 5.3, Font Awesome (inclus dans `Views/assets/lib/`), carte [Leaflet](https://leafletjs.com/) + [OpenStreetMap](https://www.openstreetmap.org/)
- **Administration :** template [TailAdmin](https://github.com/TailAdmin/tailadmin-free-tailwind-dashboard-template) (Tailwind CSS v4, Alpine.js, ApexCharts)

### Backend
- PHP 8 en architecture **MVC unique** (un seul `Controllers/`, un seul `Models/`, un seul `index.php`)
- MySQL via **PDO** (classe `Database` en singleton, requêtes préparées) — schéma dans `database/sanad.sql`
- Sessions PHP renforcées, jeton CSRF, `password_hash()`, anti force brute, passkeys WebAuthn (OpenSSL), OAuth 2.0 Google (cURL) — voir [Sécurité](#sécurité-rôles-et-sessions)

## Architecture

Une **seule application MVC** pour le site, l’espace professionnel et l’administration (structure du workshop) :

```
Esprit-PW-2A12-2026-Sanad/
├── index.php                  # point d’entrée UNIQUE : table des routes + contrôle d’accès
│                              #   ?page=accueil … (site) · ?page=pro/… (professionnel) · ?page=admin/… (admin) · ?page=api/… (JSON)
├── config.php                 # base de données (Database), session sécurisée, en-têtes HTTP, clés externes
├── config.local.exemple.php   # modèle pour les clés Google (copie locale jamais envoyée sur GitHub)
├── Controllers/               # le « cerveau » : un contrôleur par entité, pour le site ET l’administration
│   ├── Controller.php         # classe de base : view() (site), render() (admin), json(), redirect()
│   ├── AuthController.php     # connexion, inscription, rôles, CSRF, anti force brute, ouverture de session
│   ├── Validator.php          # contrôle des saisies côté serveur
│   ├── WebAuthn.php           # outils passkeys : CBOR, clé COSE → PEM, vérification de signature
│   ├── GoogleController.php, PasskeyController.php, SecuriteController.php      # module commun (sécurité)
│   ├── EspaceProController.php, VerificationController.php                      # module 2 (espace pro)
│   └── AuditController.php, ProfessionnelController.php, …                       # modules 1 à 5
├── Models/                    # une classe par entité (attributs privés, getters, sans SQL)
├── Views/                     # TOUTES les vues, dans un seul dossier (comme le workshop)
│   ├── assets/
│   │   ├── css/               # main.css (site) · admin.css + admin-input.css (administration, Tailwind)
│   │   ├── img/               # logo, illustrations
│   │   ├── js/                # main.js, validation.js, passkey.js, recherche-pros.js, carte.js, espace-pro.js, admin.js…
│   │   └── lib/               # Bootstrap, Font Awesome, ApexCharts
│   ├── includes/              # head, navbar, footer, scripts, spinner (site)
│   │                          # admin_head, admin_sidebar, admin_navbar, admin_layout… (administration)
│   │                          # pro_debut, pro_fin, pro_rdv (espace professionnel)
│   ├── index.php, 404.php, connexion.php, inscription.php, professionnels.php, …   # pages du site
│   ├── pro_tableau.php, pro_rendezvous.php, pro_agenda.php, …                   # espace professionnel
│   └── admin_dashboard.php, admin_utilisateurs.php, admin_verifications.php, …   # administration
├── accueil.html, professionnels.html, connexion.html, inscription.html, 404.html, espace-pro.html, …
│                              # maquettes HTML statiques des pages (version sans base de données)
├── cacert.pem                 # autorités de certification (Mozilla) pour l’appel HTTPS à Google depuis XAMPP
├── uploads/cartes/            # photos des cartes professionnelles (accès direct interdit par .htaccess)
├── database/sanad.sql         # schéma + données de démonstration
└── docs/                      # diagramme de classes, tâches, guides Git / GitHub
```

Les classes homonymes de l’ancienne version (ex. : `ProfessionnelController` du site et de l’admin) sont **fusionnées** : `index()` sert la page du site, `gerer()`, `create()`, `edit()`, `delete()` servent l’administration.

![Diagramme de classes](docs/diagramme-classes.png)

## Contributors

- Rayen Poletti
- Aziz Kouki
- Rayen Marzougi
- Houssem Hafsi
- Karim Bousetta

## Academic Context

Developed at **Esprit School of Engineering – Tunisia**
Projet Technologies Web – 2A | 2026–2027

## Sécurité, rôles et sessions

Réalisé selon le workshop **« Session & Sécurité »**.

### Rôles et droits d’accès

| Page | Visiteur | Membre / Aidant / Professionnel | Ambassadeur | Admin |
|---|:-:|:-:|:-:|:-:|
| Accueil, professionnels, programmes, communauté (lecture), boutique | ✅ | ✅ | ✅ | ✅ |
| Inscription, connexion | ✅ | — | — | — |
| Mon compte, mon passeport, prendre rendez-vous, publier/commenter | ➜ connexion | ✅ | ✅ | ✅ |
| Prendre rendez-vous, panier et commandes, s’inscrire à un programme | ➜ connexion | ✅ | ✅ | ✅ |
| Ma fiche médicale (`?page=fiche`) | ➜ connexion | ✅ (la sienne) | ✅ (la sienne) | ✅ (la sienne) |
| Mes patients, dossier d’un patient (`?page=patients`) | ➜ connexion | ✅ rôle **professionnel** seulement, et si le patient a autorisé le partage | ⛔ 403 | ⛔ 403 |
| Auditer un lieu (`?page=audits`) | ➜ connexion | ⛔ 403 | ✅ | ✅ |
| Espace professionnel (`?page=pro/…`) | ➜ connexion | ✅ rôle **professionnel** (vérifié par l’admin pour les rendez-vous) | ⛔ 403 | ⛔ 403 |
| Administration (`?page=admin/…`) | ➜ connexion | ⛔ 403 | ⛔ 403 | ✅ |

- Le contrôle est fait **côté serveur à chaque requête** (`requireAuth()` / `requireRole()` dans `index.php` : préfixe `admin/` → admin, `pro/` → professionnel), pas seulement en cachant les liens.
- Le rôle et le statut sont **relus en base à chaque requête** : un compte bloqué ou supprimé par l’admin est déconnecté immédiatement.
- À l’inscription, le visiteur choisit **membre, aidant ou professionnel** ; le serveur refuse toute autre valeur (jamais « admin » ni « ambassadeur »). Seul un admin peut changer un rôle.
- Un **professionnel** remplit son cabinet (adresse + position sur la carte), son n° d’Ordre et envoie la **photo de sa carte professionnelle** (fichier ou webcam / appareil photo). Il n’apparaît aux patients qu’après **vérification par l’administrateur** (Administration › Vérifications), qui peut refuser avec un motif.
- Un admin ne peut ni se supprimer, ni se bloquer, ni se retirer le rôle admin.
- Après connexion : l’admin arrive dans l’administration, le professionnel dans son espace, les autres dans « Mon compte ».

### Audits et plan de travaux (module 1)

Règles simples :
- un critère n’est coché que s’il a été vérifié ; une porte **mesurée sous 90 cm** ne peut pas être cochée « 90 cm ou plus » ;
- un ambassadeur ne peut pas auditer **le même lieu deux fois en moins de 30 jours** ;
- sans aucun critère coché, le commentaire doit expliquer en au moins 30 caractères ce qui bloque l’accès ;
- intervention « planifiée » → date prévue obligatoire et pas dans le passé ; « terminée » → date de réalisation obligatoire, pas dans le futur ;
- les statuts des travaux avancent dans l’ordre : à faire → planifiée → en cours → terminée (ou annulée).

Règles avancées :
- **score pondéré** : les critères indispensables (rampe, porte, ascenseur, toilettes) comptent triple, les importants double ;
- un audit validé crée **automatiquement les travaux** pour chaque manque important, avec une priorité (urgente si l’entrée est bloquée) et un coût estimé, sans doublon ;
- des travaux terminés déclenchent un **contre-audit** : le lieu passe « à revérifier » et remonte en tête de la liste des ambassadeurs, jusqu’au prochain audit validé ;
- la fiche publique du lieu montre l’**avancement du plan de travaux** : les patients voient ce qui s’améliore.
- un ambassadeur qui exerce dans un lieu (fiche professionnelle reliée) **ne peut pas auditer son propre cabinet** ;
- des travaux **urgents** encore ouverts **plus de 30 jours** après leur date prévue déclenchent une **alerte** dans l’administration ;
- un lieu dont le dernier audit validé a **plus d’un an** est signalé « à revérifier » (liste des lieux, fiche, lieux prioritaires).

Fonctions ajoutées (v5) :
- **statistiques** (Administration › Audits › Statistiques) : score moyen par mois, critères les plus absents, score par ville, budget des travaux ;
- **carte des lieux** (page Lieux) avec marqueurs colorés selon le score, et filtre **score minimum** ;
- **comparaison** des deux derniers audits sur la fiche d’un lieu (critères ajoutés ou perdus, écart de score) ;
- **rapport d’accessibilité imprimable** (bouton « Rapport PDF » sur la fiche, puis « Imprimer / enregistrer en PDF ») ;
- **badges des ambassadeurs** : Premier pas, Ambassadeur confirmé (5 audits), Expert (10), Contre-auditeur, Photographe, Explorateur (3 villes) ;
- **tri** (date, score, lieu) et **pagination** (10 par page) de la liste des audits dans l’administration.

### Communauté (module 4 · Houssem Hafsi)

- Chaque publication a un **titre** (120 caractères maximum) et une **catégorie** (Accessibilité, Entraide, Rééducation…).
- Formats : **texte**, **photo** (JPEG, PNG ou WebP) ou **message vocal** (MP3, M4A, WAV, OGG ou WebM, ou enregistré au micro pendant 60 s maximum). Les fichiers font 2 Mo au plus ; leur type réel est vérifié, puis ils sont stockés dans la base (colonne `donnees`).
- **Réactions** « J’aime » et « Pas d’accord » : une seule par membre et par publication ; un second clic la retire.
- **Réponses** aux commentaires (colonne `commentaire.parentId`). Supprimer un commentaire supprime ses réponses.
- **Question résolue** : l’auteur choisit la meilleure réponse ; elle est affichée en premier et la discussion se ferme.
- **Filtres** : recherche par auteur, catégorie (puces cliquables avec le nombre de publications) et « Sans réponse ».
- **Affichage** : en-tête avec les chiffres de la communauté, avatars de couleurs différentes, dates relatives (« il y a 3 h »), colonne « Aidez un membre » et charte de la communauté.
- Un membre peut modifier ou supprimer ses publications et ses commentaires. L’administrateur modère : masquer, modifier, ajouter, supprimer.

### Boutique solidaire (module 5 · Karim Bousetta)

- **Photo** de chaque produit, ajoutée dans l’administration : JPG, PNG ou WEBP, 5 Mo maximum. Le type réel est vérifié et le fichier reçoit un nom aléatoire dans `uploads/produits/`. Les 6 produits de démonstration ont déjà une illustration ; la photo apparaît aussi dans le panier.
- **Recherche**, filtre **Don / Reconditionné** et **tri** (récents, prix, nom), instantanés dans la page.
- **Favoris** gardés dans le navigateur, avec le bouton ♡ « Mes favoris ».
- **Connexion avec l’e-mail ou le numéro de téléphone** (par exemple `+216 22 456 789` ou `22456789`).
- Panier, commande payée en dinars ou en points, stock vérifié dans une transaction ; l’annulation d’une commande rend le stock et les points.

### Espace professionnel

Le professionnel (ex. : `leila@exemple.tn`) a sa propre page, avec un menu dédié :
- **Tableau de bord** : demandes à traiter, rendez-vous du jour et de la semaine, patients suivis, prochaines tâches ;
- **Rendez-vous** : accepter / refuser une demande, marquer terminé ou annuler (sans recharger la page), avec les **besoins du passeport** du patient s’il a accepté de le transmettre ; pas deux rendez-vous confirmés sur le même créneau ;
- **Agenda** de la semaine ; **Mes patients** (fiche médicale partagée) ; **Tâches** (ajouter, cocher, supprimer) ; **Mon cabinet** (présentation, adresse, position sur la carte).

Un professionnel ne voit et ne modifie que **ses** rendez-vous et **ses** tâches (identifiant pris dans la session).

### Fiche médicale et antécédents

Chaque patient a une **fiche médicale** (groupe sanguin, allergies, maladies chroniques, traitements en cours) et la liste de ses **consultations**.

- **Le patient** (`Ma fiche médicale`) remplit sa fiche, lit ses consultations et choisit s’il **autorise les professionnels** à la consulter. Il peut retirer cette autorisation à tout moment.
- **Le médecin** (rôle « professionnel », `Mes patients`) retrouve un patient par son e-mail. Il ouvre la fiche **seulement si le patient l’a autorisé**, ce qui est vérifié à chaque requête. Il ajoute ce qu’il a fait (date, spécialité, motif, diagnostic, traitement, observations pour le prochain médecin).
- Un médecin ne peut **corriger que ses propres consultations**, et aucune consultation ne peut être supprimée : l’historique reste complet pour le médecin suivant.
- Les administrateurs n’ont **aucun accès** au contenu des fiches (secret médical).
- Si le compte d’un médecin est supprimé, ses consultations restent dans le dossier du patient (clé étrangère `ON DELETE SET NULL`).

Tables : `ficheMedicale` (Utilisateur 1 — 0..1 FicheMedicale) et `consultation` (FicheMedicale 1 — 0..* Consultation, rédigée par un Utilisateur de rôle professionnel).

### Gestion des utilisateurs (Back Office)

Liste avec **recherche** (nom, e-mail, ville), **filtres** (rôle, statut), **pagination** et compteurs par rôle · **ajout** · **modification** (mot de passe facultatif) · **blocage / déblocage** · **suppression** (le passeport est supprimé en cascade ; un compte ayant des audits ou des rendez-vous ne peut pas être supprimé, il faut le bloquer) · liste des **passeports** (jointure Utilisateur ↔ Passeport) · statistiques sur le tableau de bord.

Côté Front Office : inscription, connexion, déconnexion, **mon compte** (profil + changement de mot de passe avec vérification de l’ancien), **mon passeport** (création, mise à jour, suppression).

### Mesures de sécurité

| Risque | Protection | Où |
|---|---|---|
| Injection SQL | requêtes préparées PDO, `ATTR_EMULATE_PREPARES => false` | `config.php`, contrôleurs |
| Mots de passe volés | `password_hash()` / `password_verify()` (bcrypt) | `AuthController` |
| XSS | `e()` = `htmlspecialchars()` sur chaque valeur affichée + en-tête CSP | vues, `config.php` |
| CSRF | jeton aléatoire (`random_bytes`) vérifié avec `hash_equals()` sur chaque POST ; suppression/blocage uniquement en POST | `AuthController`, formulaires |
| Vol / fixation de session | `session_regenerate_id(true)` à la connexion **et toutes les 10 min**, cookie `SANADSESSID` `HttpOnly` + `SameSite=Lax` (+ `Secure` en HTTPS), `use_strict_mode`, `use_only_cookies` | `config.php`, `AuthController::ouvrirSession()` |
| Cookie de session volé | **empreinte du navigateur** enregistrée à la connexion : utilisée depuis un autre navigateur, la session est détruite | `config.php` |
| Session oubliée ouverte | expiration après **30 min** d’inactivité et **8 h maximum** ; pages personnelles en `Cache-Control: no-store` | `config.php` |
| Force brute sur les mots de passe | **5 échecs en 15 min** par e-mail (20 par adresse IP) → connexion bloquée 15 min ; avertissement avant le blocage | `AuthController`, table `tentativeConnexion` |
| Mot de passe faible ou réutilisé | connexion sans mot de passe par **passkey** (Face ID, Touch ID, Windows Hello, empreinte) : seule la **clé publique** est stockée, signature vérifiée avec OpenSSL, défi à usage unique, compteur anti-clonage | `PasskeyController`, `WebAuthn.php` |
| Connexion Google | OAuth 2.0 / OpenID Connect : `state` (anti CSRF), `nonce` (anti rejeu), audience, émetteur, expiration et e-mail vérifié contrôlés ; clés dans `config.local.php` (hors GitHub) | `GoogleController` |
| Fichier envoyé dangereux | carte professionnelle : type vérifié sur le **contenu** (`getimagesize`), 4 Mo max, nom aléatoire, dossier `uploads/` interdit d’accès, image servie seulement à l’admin et au propriétaire | `CompteController`, `VerificationController` |
| Activité suspecte | **historique des connexions** (méthode, appareil, IP) visible par l’utilisateur | page Sécurité, table `journalConnexion` |
| Clickjacking, MIME sniffing | `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, `Cross-Origin-Opener-Policy` (+ HSTS en HTTPS) | `config.php` |
| Énumération des comptes | message unique « E-mail ou mot de passe incorrect » | `AuthController::login()` |

### Contrôle des saisies

Chaque formulaire est contrôlé **deux fois** :
1. **JavaScript** (`Views/assets/js/validation.js`, le même fichier pour le site et l’administration) : message sous le champ dès qu’on le quitte et à l’envoi. Les règles sont écrites dans le HTML (`data-required`, `data-rule="email"`, `data-match="motDePasse"`…). Le formulaire porte `novalidate` pour ne pas utiliser les bulles du navigateur.
2. **PHP** (`Controllers/Validator.php`) : les mêmes règles sont refaites sur le serveur, car le JavaScript peut être désactivé ou contourné. Les erreurs s’affichent sous chaque champ et les valeurs saisies sont conservées.

> **Tous** les formulaires des deux espaces (modules commun et 1 à 5) sont validés en JavaScript **et** en PHP. Règles disponibles dans `Validator` : obligatoire, nom, email, téléphone, mot de passe, identique, liste autorisée, entier, décimal, coordonnée GPS, format (expression régulière), date passée, date future, URL (http/https seulement), longueur min/max. Côté JavaScript, en plus : n° d’Ordre et image (type et taille).

### Comptes de démonstration

| E-mail | Mot de passe | Rôle |
|---|---|---|
| admin@sanad.tn | `Admin@1234` | Administrateur (Back Office) |
| amira@exemple.tn | `Membre@1234` | Ambassadeur (fiche médicale partagée, 2 consultations) |
| hedi@exemple.tn | `Membre@1234` | Membre |
| salma@exemple.tn | `Membre@1234` | Aidant |
| leila@exemple.tn | `Membre@1234` | Professionnelle **vérifiée** : espace pro (2 demandes à traiter, agenda, tâches, dossier d’Amira) |
| nizar@exemple.tn | `Membre@1234` | Professionnel **en attente de vérification** (carte de démonstration à valider dans l’administration) |
| mourad@exemple.tn | `Membre@1234` | Membre **bloqué** (pour tester le refus de connexion) |

## Getting Started

### Prérequis
- [XAMPP](https://www.apachefriends.org/) ou WAMP (PHP 8 avec les extensions `pdo_mysql`, `openssl`, `curl`, `mbstring` — activées par défaut dans XAMPP)
- Git
- Une connexion Internet pour la carte (OpenStreetMap), les polices et Alpine.js de l’administration

### Installation

1. Clonez le dépôt dans le dossier `htdocs` de XAMPP (ou `www` de WAMP) :
   ```bash
   git clone https://github.com/RayenPoletti/Esprit-PW-2A12-2026-Sanad.git
   cd Esprit-PW-2A12-2026-Sanad
   ```
2. Créez la base de données : ouvrez phpMyAdmin (`http://localhost/phpmyadmin`) et importez `database/sanad.sql`.
3. Adaptez si besoin les constantes de connexion MySQL dans **`config.php`** (un seul fichier).
4. Lancez Apache et MySQL depuis XAMPP.

### Connexion avec Google
Google n’accepte une connexion que depuis un site qui a **ses propres clés** : il faut les créer une fois (5 minutes, gratuit).
Le plus simple : cliquez « Continuer avec Google » sur la page de connexion. Tant que les clés manquent, le site affiche une **page d’aide** avec l’adresse de retour exacte à copier et les étapes :
1. [console.cloud.google.com](https://console.cloud.google.com) → nouveau projet `Sanad` ;
2. « Écran de consentement OAuth » : type *Externe*, puis ajoutez les adresses Gmail de l’équipe dans **Utilisateurs test** ;
3. « Identifiants » → « ID client OAuth » → *Application Web* → **URI de redirection autorisé** = l’adresse affichée par la page d’aide (ex. `http://localhost/Esprit-PW-2A12-2026-Sanad/index.php?page=google-retour`) ;
4. copiez `config.local.exemple.php` en `config.local.php` et collez l’**ID client** et le **code secret**. Ce fichier est dans `.gitignore` : **ne le commitez jamais**.

`cacert.pem` (fourni) permet à PHP de vérifier le certificat de Google : sans lui, XAMPP sous Windows échoue souvent avec « SSL certificate problem ».

### Face ID / empreinte (passkeys)
1. Ouvrez le site avec **`http://localhost/…`** (pas `127.0.0.1` ni une adresse IP : les navigateurs refusent les passkeys).
2. Sous Windows, **Windows Hello** doit être configuré (Paramètres › Comptes › Options de connexion : code PIN, visage ou empreinte). Sinon le navigateur propose d’utiliser votre téléphone (QR code).
3. Connectez-vous **une première fois avec votre mot de passe**, puis menu de votre nom › **Sécurité et Face ID** › « Activer sur cet appareil ». La page indique si l’appareil est compatible.
4. Déconnectez-vous : « Se connecter avec Face ID / empreinte » fonctionne maintenant (tapez votre e-mail avant si l’appareil le demande).

## Utilisation

- **Site :** `http://localhost/Esprit-PW-2A12-2026-Sanad/index.php`
- **Espace professionnel :** se connecter avec `leila@exemple.tn` → `index.php?page=pro/tableau`
- **Administration :** se connecter avec `admin@sanad.tn` → `index.php?page=admin/dashboard`

Sans XAMPP, avec le serveur intégré de PHP (depuis la racine du dépôt) :
```bash
php -S localhost:8000
# http://localhost:8000/index.php
```

Une seule page de connexion pour tous : chacun est redirigé vers son espace selon son rôle.

### Ajouter une page d’administration
1. Créez la vue `Views/admin_ma_page.php` (HTML pur).
2. Ajoutez une méthode dans le contrôleur du module, qui définit `$this->page`, `$this->title` puis appelle `$this->render('ma_page')` (le préfixe `admin_` est ajouté automatiquement).
3. Déclarez la route `'admin/ma-page'` dans le tableau `$routes` de `index.php` (le préfixe `admin/` la réserve à l’administrateur).
4. Ajoutez le lien dans `Views/includes/admin_sidebar.php`.

### Recompiler le CSS de l’administration
`Views/assets/css/admin.css` est déjà compilé. Si vous ajoutez des classes Tailwind nouvelles, recompilez avec le [Tailwind CSS CLI](https://tailwindcss.com/docs/installation/tailwind-cli) :
```bash
cd Views/assets/css
npx @tailwindcss/cli -i admin-input.css -o admin.css --minify
```

## Contribution

1. Créez une branche pour votre module :
   ```bash
   git checkout -b module-1-audits
   ```
2. Faites des commits clairs :
   ```bash
   git add .
   git commit -m "Module 1 : liste des audits dans le Back Office"
   ```
3. Poussez la branche et ouvrez une Pull Request vers `main` :
   ```bash
   git push origin module-1-audits
   ```
4. Mettez à jour l’état de vos tâches dans le tableau **Projects** du dépôt.

Le guide pas à pas (branches, commits, fusion, conflits, validation sur une seule machine) est dans [`docs/GIT-EQUIPE.md`](docs/GIT-EQUIPE.md).

## Acknowledgments

- **Esprit School of Engineering** et les tuteurs du module Projet Technologies Web
- [TailAdmin](https://tailadmin.com) — template de l’administration (licence MIT)
- [Leaflet](https://leafletjs.com/) et les contributeurs [OpenStreetMap](https://www.openstreetmap.org/copyright) — carte des cabinets
- [Bootstrap](https://getbootstrap.com/), [Font Awesome](https://fontawesome.com/), [ApexCharts](https://apexcharts.com/), [Alpine.js](https://alpinejs.dev/), [Tailwind CSS](https://tailwindcss.com/)

## Licence

Le code de ce projet est distribué sous licence **MIT** (voir le fichier `LICENSE`).
Les bibliothèques gardent leur propre licence (TailAdmin, Bootstrap, Leaflet : MIT ; Font Awesome Free : CC BY 4.0 / SIL OFL ; tuiles © OpenStreetMap, ODbL).
