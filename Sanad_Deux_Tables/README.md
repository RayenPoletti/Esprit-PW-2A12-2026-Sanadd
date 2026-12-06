# Sanad · Module Communauté autonome

Module 4 de Houssem Hafsi. Ce dossier contient l’espace d’entraide et le Back Office de modération.

## Lancer sur XAMPP

1. Extraire le dossier `Sanad_Deux_Tables` dans `C:\xampp\htdocs`.
2. Démarrer **Apache** et **MySQL** dans XAMPP. Le module utilise PHP 8.1 ou plus avec `pdo_mysql`, `mbstring` et `fileinfo`.
3. Dans [phpMyAdmin](http://localhost/phpmyadmin), importer une fois `database/communaute.sql`. Le script crée `sanad_module` avec exactement deux tables, et `sanad_comptes` pour la connexion. À la première installation, il copie les données d’une base Sanad précédente si elle existe.
4. Ouvrir le [Front Office](http://localhost/Sanad_Deux_Tables/). Si la configuration MySQL diffère des valeurs XAMPP par défaut, adapter le port, l’utilisateur et le mot de passe dans `config.php`.

## Comptes de démonstration locale

Disponibles lorsque le fichier initialise une base sans utilisateurs.

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Membre | membre@communaute.test | `MembreDemo2026!` |
| Admin | admin@communaute.test | `AdminDemo2026!` |

## Démonstration

1. Se connecter comme membre, cliquer sur **Ajouter une publication**, puis essayer les actions **Modifier** et **Supprimer** sur sa publication.
2. Se déconnecter, se connecter comme admin et ouvrir **Back Office**.
3. Ouvrir **Commentaires**, modifier ou masquer le commentaire puis vérifier le résultat dans le Front Office.
4. Dans **Publications**, tester l’ajout, la modification et la suppression. La suppression d’une publication efface aussi ses commentaires et ses réactions.

Les membres peuvent signaler les messages d’autres utilisateurs et supprimer leurs propres commentaires. Tout membre connecté peut publier, modifier le texte ou la description de ses publications et les supprimer. Les administrateurs modèrent les publications via le Back Office. Une publication ajoutée depuis le Back Office est attribuée à l’admin connecté. Les commentaires sont rattachés aux publications via `commentaire.publicationId`. Les contrôleurs et modèles du module sont repris de Sanad. Le routage, la connexion et la navigation sont adaptés à cette version autonome.

Chaque compte connecté peut enregistrer une réaction par publication. Un clic sur une autre réaction remplace le choix. Un second clic sur la réaction sélectionnée la retire. Les compteurs sont visibles dans le fil, y compris pour les visiteurs.

## Photos, vocaux et réponses

Le bouton **Ajouter une publication** propose les formats **Texte**, **Vocal** et **Photo**. Les médias acceptent une description facultative et un fichier de 2 Mo maximum. La photo peut être en JPEG, PNG ou WebP. Le vocal accepte MP3, M4A, WAV, OGG ou WebM. Sur localhost ou en HTTPS, un navigateur compatible peut enregistrer au micro jusqu’à 60 secondes, puis lire le vocal avant envoi.

Le bouton **Commenter** ouvre et referme les commentaires, les réponses et le champ de saisie de la publication. Le bouton **Répondre** se trouve sous chaque commentaire principal. Si un commentaire est masqué, ses réponses sont également masquées dans le fil. La suppression d’un commentaire efface ses réponses. Les médias des publications masquées restent consultables en modération.

## Questions résolues

Le propriétaire d’une publication peut choisir **Marquer comme résolu** sous un commentaire ou une réponse d’un autre membre. La réponse retenue apparaît au-dessus de la discussion. Les commentaires existants restent consultables. Les nouveaux commentaires et réponses sont bloqués.

Si la réponse est masquée, le fil indique qu’elle est indisponible et reste fermé. La suppression de la réponse rouvre la discussion. 

## Rechercher par auteur

Dans le fil de la communauté, le champ de recherche accepte le nom ou le prénom de n’importe quel auteur, quel que soit son rôle. Le nom affiché sous forme abrégée, comme « Membre D. », fonctionne aussi. Les publications masquées sont exclues.

## Les deux tables du module

- `publication` contient les publications, leurs médias, les réactions et l’identifiant de la solution retenue.
- `commentaire` contient les commentaires et réponses, avec la clé étrangère `publicationId` vers `publication.id`.

Le compte utilisé dans les deux tables provient de la table commune `sanad_comptes.utilisateur`. Le script utilise MariaDB 10.5+ ou MySQL 5.7.22+ pour les fonctions JSON.

## Titres et catégories

Les formulaires de publication demandent un titre de 120 caractères maximum et une catégorie. Le filtre du fil se combine avec la recherche par auteur. Les anciennes publications restent visibles sous « Publication sans titre » dans la catégorie « Autre » et peuvent être mises à jour depuis les formulaires habituels.

Pour activer ces champs sur une installation existante, réimporter `database/communaute.sql` dans phpMyAdmin.

Avant de publier, un média sélectionné s’affiche dans un aperçu avec un bouton **Retirer**. Les autres champs du formulaire sont conservés. Le filtre **Sans réponse** affiche les publications qui n’ont aucun commentaire visible et se combine avec les autres filtres. Un membre peut modifier ses commentaires et ses réponses. Le texte d’une réponse retenue comme solution est protégé côté Front Office.
