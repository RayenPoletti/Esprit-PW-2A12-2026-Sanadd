# Travailler en équipe avec Git : branches, commits, fusion

Les tuteurs vérifient sur GitHub **qui a fait quoi** (onglet *Insights > Contributors* et l’historique des commits). Chaque membre doit donc **commiter lui-même, depuis son propre compte GitHub**, la partie dont il est responsable. Si une seule personne pousse tout, les autres n’apparaissent pas.

## 0. Une seule fois, sur chaque PC

```bash
git config --global user.name "Prénom Nom"
git config --global user.email "adresse-du-compte-github@exemple.com"
git clone https://github.com/RayenPoletti/Esprit-PW-2A12-2026-Sanad.git
cd Esprit-PW-2A12-2026-Sanad
```

L’adresse e-mail doit être celle du compte GitHub, sinon les commits ne sont pas comptés à votre nom.
Le propriétaire du dépôt doit avoir invité chaque membre (*Settings > Collaborators > Add people*) et chacun doit avoir accepté l’invitation.

## 1. Qui fait quoi (module commun)

Le projet a **une seule structure MVC**, comme le workshop : un seul `Controllers/`, un seul `Models/`, un seul `Views/` (avec `assets/` et `includes/`), un seul `index.php`. Dans `Views/`, les pages d’administration commencent par `admin_` et celles de l’espace professionnel par `pro_`.

| Partie | Fichiers | Branche | Responsable |
|---|---|---|---|
| Socle sécurité et sessions | `config.php`, `config.local.exemple.php`, `uploads/.htaccess` | `commun-securite` | Rayen Poletti |
| Authentification | `Controllers/AuthController.php`, `Controllers/CompteController.php`, `Views/connexion.php`, `Views/inscription.php`, `Views/assets/js/inscription.js` | `commun-auth` | Aziz Kouki |
| Rôles et accès | `index.php`, `Views/403.php`, `Views/404.php`, `Views/admin_403.php`, `Views/includes/navbar.php` | `commun-roles` | Rayen Marzougi |
| CRUD utilisateurs (administration) | `Controllers/UtilisateurController.php`, `Controllers/DashboardController.php`, `Views/admin_utilisateurs.php`, `admin_utilisateur_form.php`, `admin_passeports.php`, `Views/assets/js/admin-recherche.js` | `commun-crud-admin` | Houssem Hafsi |
| Mon compte, passeport, Face ID, Google | `Controllers/PasseportController.php`, `SecuriteController.php`, `PasskeyController.php`, `WebAuthn.php`, `GoogleController.php`, `Models/Passkey.php`, vues `compte.php`, `passeport.php`, `securite.php`, `google_config.php`, `assets/js/passkey.js` | `commun-compte` | Karim Bousetta |
| Contrôle de saisie | `Controllers/Validator.php`, `Views/assets/js/validation.js` | `commun-validation` | à se répartir |
| Design du site | `Views/assets/css/main.css`, `Views/assets/js/main.js`, `theme.js`, `Views/includes/*` (sans admin_), `Views/index.php`, maquettes `*.html` | `commun-design` | à se répartir |

Ce découpage est une proposition : changez-le si vous voulez, mais gardez **une partie par personne**.

### Fichiers de chaque module (à commiter par son responsable)

| Module | Branche | Fichiers |
|---|---|---|
| 1 · Rayen Poletti | `module-1-audits` | `Controllers/LieuController.php`, `AuditController.php`, `InterventionController.php` · `Models/Lieu.php`, `Audit.php`, `Intervention.php`, `Badge.php` · `Views/admin_lieux.php`, `admin_lieu_form.php`, `admin_audits.php`, `admin_audit_form.php`, `admin_interventions.php`, `admin_intervention_form.php`, `admin_audits_stats.php`, `admin_audits_stats_scripts.php` · `Views/audits.php`, `lieux.php`, `lieu.php`, `lieu_rapport.php` · `Views/assets/js/audit.js`, `lieux.js`, `rapport.js` |
| 2 · Aziz Kouki | `module-2-rdv` | `Controllers/ProfessionnelController.php`, `RendezVousController.php`, `EspaceProController.php`, `VerificationController.php`, `FicheMedicaleController.php` · `Models/Professionnel.php`, `RendezVous.php`, `Tache.php`, `FicheMedicale.php`, `Consultation.php` · `Views/admin_professionnels.php`, `admin_professionnel_form.php`, `admin_rendezvous.php`, `admin_rendezvous_form.php`, `admin_verifications.php` · `Views/professionnels.php`, `rendezvous.php`, `fiche.php`, `patients.php`, `dossier.php`, `consultation_form.php`, `Views/pro_*.php`, `Views/includes/pro_*.php` · `Views/assets/js/carte.js`, `recherche-pros.js`, `espace-pro.js` |
| 3 · Rayen Marzougi | `module-3-programmes` | `Controllers/ProgrammeController.php`, `SeanceController.php` · `Models/Programme.php`, `Seance.php` · `Views/admin_programmes.php`, `admin_programme_form.php`, `admin_seances.php`, `admin_seance_form.php` · `Views/programmes.php`, `programme.php` |
| 4 · Houssem Hafsi | `module-4-communaute` | `Controllers/PublicationController.php`, `CommentaireController.php`, `CommunauteController.php` · `Models/Publication.php`, `Commentaire.php`, `MediaPublication.php` · `Views/admin_publications.php`, `admin_publication_form.php`, `admin_commentaires.php`, `admin_commentaire_form.php` · `Views/communaute.php`, `communaute_modifier.php`, `includes/publication-*.php`, `includes/commentaire-*.php` · `Views/assets/js/communaute.js` |
| 5 · Karim Bousetta | `module-5-boutique` | `Controllers/ProduitController.php`, `CommandeController.php`, `BoutiqueController.php` · `Models/Produit.php`, `Commande.php` · `Views/admin_produits.php`, `admin_produit_form.php`, `admin_commandes.php` · `Views/boutique.php`, `panier.php` · `Views/assets/js/boutique.js` |
| Commun | voir le tableau ci-dessus | `index.php` (routes), `Views/*/includes/*`, `config.php`, `database/sanad.sql`, `README.md` : **un seul membre à la fois**, en prévenant le groupe |

## 2. Le cycle de travail (à répéter)

```bash
# a) Partir de la dernière version de main
git checkout main
git pull origin main

# b) Créer sa branche (une fois par tâche)
git checkout -b commun-auth

# c) Travailler, puis enregistrer par petites étapes
git status                       # voir les fichiers modifiés
git add Controllers/AuthController.php
git commit -m "Auth : connexion avec password_verify et session_regenerate_id"

# d) Envoyer la branche sur GitHub
git push -u origin commun-auth
```

Puis sur GitHub : bouton **Compare & pull request** → base `main` ← `commun-auth` → *Create pull request*. Un autre membre relit et clique **Merge pull request**.
Dans le tableau **Projects**, déplacez la carte de la tâche : *Todo → In Progress → Done*. Écrivez `Closes #12` (numéro de l’issue) dans la description de la pull request pour fermer l’issue automatiquement.

### Bons messages de commit

- ✅ `CRUD utilisateurs : recherche, filtres rôle/statut et pagination`
- ✅ `Validation : message sous chaque champ du formulaire d’inscription`
- ❌ `update`, `modif`, `final2`

## 3. Récupérer le travail des autres

```bash
git checkout main
git pull origin main          # récupère les branches fusionnées
git checkout ma-branche
git merge main                # met ma branche à jour
```

## 4. Résoudre un conflit

Si deux personnes ont modifié les mêmes lignes, Git affiche `CONFLICT`. Ouvrez le fichier (VS Code propose *Accept Current / Accept Incoming / Accept Both*) :

```
<<<<<<< HEAD
ma version
=======
la version de main
>>>>>>> main
```

Gardez le bon code, supprimez les marques `<<<<<<<`, `=======`, `>>>>>>>`, puis :

```bash
git add le-fichier.php
git commit -m "Fusion de main dans commun-auth"
git push
```

Conseil : pour éviter les conflits, ne modifiez pas le même fichier en même temps. Les fichiers partagés (`index.php`, `Views/includes/admin_sidebar.php`, `sanad.sql`) : prévenez le groupe avant de les toucher.

## 5. Validation sur une seule machine

Le jour de la validation, tout doit tourner sur **un seul PC** :

1. Toutes les pull requests sont fusionnées dans `main` (aucune branche en attente).
2. Sur le PC de démonstration :
   ```bash
   cd C:/xampp/htdocs/Esprit-PW-2A12-2026-Sanad
   git checkout main
   git pull origin main
   ```
3. Dans phpMyAdmin, importez `database/sanad.sql` (la base est recréée avec les comptes de démonstration).
4. Testez dans cet ordre :
   - inscription d’un nouveau membre → connexion → mon compte → mon passeport ;
   - un membre qui ouvre `?page=audits`, `?page=pro/tableau` ou `?page=admin/dashboard` reçoit **403** ;
   - inscription d’un **professionnel** avec la photo de sa carte → connexion admin → Vérifications → valider ; il apparaît sur la carte ;
   - connexion `leila@exemple.tn` → espace pro → accepter / refuser une demande, ajouter une tâche ;
   - page Sécurité → activer Face ID / empreinte → se déconnecter → se reconnecter avec Face ID (adresse `localhost`) ;
   - 5 mauvais mots de passe → blocage de 15 minutes ;
   - connexion `admin@sanad.tn` / `Admin@1234` → administration → ajouter, modifier, bloquer, supprimer un utilisateur ;
   - le membre bloqué est déconnecté tout de suite ;
   - envoyer un formulaire vide : messages d’erreur JavaScript, puis (JavaScript désactivé) messages PHP.
5. Sur GitHub, ouvrez *Insights > Contributors* : chaque membre doit apparaître avec ses commits.
