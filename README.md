# ITCare Assistant

ITCare Assistant est une application web de gestion du parc informatique et des demandes d’assistance. Un utilisateur déclare un incident, l’administrateur l’attribue à un technicien, puis le technicien suit le ticket et consigne ses interventions.

**Technologies :** PHP procédural, MySQLi, MySQL/MariaDB, HTML, CSS et JavaScript natif. Cette version ne contient pas de fonctionnalité d’intelligence artificielle.

## Fonctionnement de l’application

### Cycle de traitement d’un ticket

1. L’utilisateur consulte les équipements qui lui sont attribués et crée un ticket en décrivant le problème. Il peut associer le ticket à un équipement et à une ou plusieurs catégories.
2. L’administrateur consulte les tickets, puis peut les modifier et les affecter à un technicien.
3. Le technicien consulte les tickets qui lui sont affectés, met à jour leur état et ajoute un compte rendu dans l’historique des interventions.
4. L’utilisateur retrouve ses demandes et suit leur état depuis son espace.

### Accès selon le rôle

| Rôle | Utilisation principale |
|---|---|
| **Administrateur** | Gérer les comptes, les équipements, les catégories et les tickets ; affecter les tickets aux techniciens. |
| **Technicien** | Consulter les tickets qui lui sont affectés, modifier leur état et enregistrer ses interventions. |
| **Utilisateur** | Consulter ses équipements, déclarer des incidents et suivre ses tickets. |

Les droits sont contrôlés côté serveur. Masquer un lien dans l’interface ne suffit pas à autoriser une action : chaque page protégée vérifie également la connexion et le rôle de la personne.

## Comment le code est organisé

Lorsqu’une page métier est ouverte, elle s’appuie sur les composants communs du projet :

- `includes/bootstrap.php` charge la configuration générale, les fonctions communes, démarre la session et ouvre la connexion MySQLi. Il charge également le module de messagerie.
- `includes/auth.php` vérifie le compte associé à la session. Les pages protégées utilisent ensuite les contrôles de connexion et de rôle.
- `includes/functions.php` regroupe les fonctions réutilisées : redirections, vérification CSRF, échappement HTML, préférences et rendu commun des pages.
- `config/database.php` lit la configuration locale et crée la connexion MySQLi, stockée dans `$conn`.
- `database/schema.sql` définit les tables, les clés et les relations utilisées par l’application.

Le fonctionnement habituel d’un formulaire est le suivant : PHP reçoit les données envoyées, vérifie les champs et le jeton CSRF, exécute une requête SQL (préparée lorsque des valeurs sont fournies), puis affiche un message ou redirige l’utilisateur.

## Organisation des principaux dossiers

| Chemin | Contenu |
|---|---|
| `config/` | Configuration générale, connexion à la base et exemples de configuration locale. |
| `database/` | Schéma SQL de la base de données. |
| `includes/` | Authentification, fonctions communes, initialisation et e-mails. |
| `dashboards/` | Tableau de bord de chaque rôle. |
| `users/` | Gestion des comptes par l’administrateur. |
| `equipment/` | Gestion du parc et consultation des équipements attribués. |
| `categories/` | Gestion des catégories de tickets. |
| `tickets/` | Création, consultation, modification, affectation et suivi des tickets. |
| `interventions/` | Ajout des comptes rendus techniques. |
| `assets/` | Feuille de style et images de l’application. |

Les fichiers `index.php`, `login.php`, `register.php`, `logout.php`, `preferences.php` et `install.php` gèrent respectivement l’accueil, l’authentification, les préférences et l’installation initiale.

## Organisation de la base de données

La base utilisée par défaut s’appelle `itcare_db`. Elle contient six tables :

| Table | Données enregistrées |
|---|---|
| `users` | Comptes, mots de passe hachés et rôles. |
| `assets` | Équipements informatiques et utilisateur auquel ils sont attribués. |
| `tickets` | Demandes, demandeur, équipement éventuel, priorité, état et technicien affecté. |
| `categories` | Catégories de problèmes informatiques. |
| `ticket_categories` | Associations entre tickets et catégories. |
| `interventions` | Comptes rendus rattachés aux tickets. |

La relation entre `tickets` et `categories` est plusieurs-à-plusieurs : un ticket peut avoir plusieurs catégories et une catégorie peut concerner plusieurs tickets. La table `ticket_categories` enregistre ces associations. Les autres liens sont définis par les clés étrangères dans `database/schema.sql`.

## Installation locale (WAMP ou XAMPP)

### Prérequis

- Apache et MySQL ou MariaDB ;
- PHP 8.0 ou version ultérieure ;
- extensions PHP `mysqli` et pilote `mysqlnd` ;
- OpenSSL uniquement si les notifications SMTP sécurisées sont activées.

### Étapes

1. Placer le dossier `ITCare-Assistant` dans le répertoire web de WAMP (`C:\\wamp64\\www\\`) ou de XAMPP (`htdocs`).
2. Copier `config/database.example.php` et nommer la copie `config/database.local.php`.
3. Ouvrir `config/database.local.php` et renseigner l’hôte, l’utilisateur, le mot de passe MySQL et le nom de la base (`itcare_db` par défaut).
4. Démarrer Apache et MySQL, puis ouvrir `http://localhost/ITCare-Assistant/install.php`.
5. Créer le premier compte administrateur avec le formulaire d’installation.
6. Ouvrir `http://localhost/ITCare-Assistant/` et se connecter avec ce compte.

L’installateur crée la base de données si nécessaire, exécute `database/schema.sql`, insère les catégories initiales et crée le premier compte administrateur. Le compte MySQL utilisé doit donc avoir le droit de créer une base de données. L’installation ne supprime pas les tables déjà présentes.

**Important :** `config/database.local.php` n’est pas fourni dans le dépôt. Il faut le créer à partir du fichier exemple avant de lancer l’installation. Ne publiez jamais de mot de passe personnel dans GitHub.

## Notifications par e-mail (facultatif)

Les notifications sont désactivées tant qu’aucune configuration locale SMTP active n’est présente. Pour les utiliser :

1. Copier `config/mail.example.php` sous le nom `config/mail.local.php`.
2. Renseigner les paramètres SMTP fournis par le service de messagerie.
3. Passer `enabled` à `true`.

Sans cette configuration, l’application reste utilisable ; les notifications par e-mail ne sont simplement pas envoyées.

## Sécurité et choix techniques

- Les mots de passe sont enregistrés avec `password_hash()` et vérifiés avec `password_verify()`.
- Les requêtes qui utilisent des données saisies passent par des requêtes préparées MySQLi.
- Les formulaires qui modifient des données utilisent un jeton CSRF.
- Les valeurs affichées dans le HTML sont échappées avec `htmlspecialchars()` via la fonction commune `e()`.
- Les sessions et les autorisations sont vérifiées côté serveur.
- Les suppressions et autres modifications sensibles sont traitées par des requêtes POST.
- Le projet utilise PHP procédural et ne nécessite ni Composer, ni npm, ni framework JavaScript.

## Publier le projet sur GitHub

Avant le premier `git add`, vérifier que les fichiers locaux `config/database.local.php` et `config/mail.local.php` ne sont pas présents dans le dépôt. Ils sont exclus par `.gitignore`. Publier les fichiers `*.example.php` à la place : ils donnent le modèle de configuration sans contenir les identifiants personnels.

Exemple de commandes pour un dépôt GitHub déjà créé :

```bash
git init
git add .
git commit -m "Initial commit - ITCare Assistant"
git branch -M main
git remote add origin https://github.com/VOTRE-COMPTE/ITCare-Assistant.git
git push -u origin main
```
