# Fusion avec le squelette FlightPHP

## Changements intégrés

- Adoption du bootstrap FlightPHP avec configuration `.env`, services injectés par Dice,
  Twig, middleware de sécurité et commandes Runway.
- Conservation des exemples `posts` du squelette, en plus de l'application vétérinaire.
- Migration des routes `/hello` et `/clients`; la liste des clients utilise maintenant
  un contrôleur injecté, ActiveRecord et un template Twig échappé automatiquement.
- Migration du modèle `Client` : lecture, recherche, pagination, création, modification
  et suppression restent disponibles dans le modèle.
- Migration des huit tables vétérinaires vers une migration SQLite Runway idempotente.
  Les données de démonstration et la documentation du modèle sont conservées.
- Activation des clés étrangères SQLite à chaque connexion.

## Première installation locale

À exécuter depuis la racine du dépôt :

```bash
composer install
cp app/config/config_sample.php app/config/config.php
php runway migrate
composer test
composer analyse
composer start
```

`app/config/config.php` est local et ignoré par Git. La configuration par défaut crée
la base dans `database/clinique.sqlite`. Le serveur de développement répond à
`http://localhost:8000`; `/clients` affiche la liste et `/hello` vérifie la route
FlightPHP historique.

Pour remplir la base avec les exemples d'origine, installer la commande `sqlite3` puis
exécuter **une seule fois sur une base vide** :

```bash
sqlite3 database/clinique.sqlite < database/seeds/donnees_exemple.sql
```

Les migrations créent le schéma, mais n'importent pas ce jeu de démonstration.
L'import peut échouer si les mêmes identifiants sont déjà présents.

## À faire selon l'environnement et le périmètre

1. Chaque développeur doit installer les dépendances, créer sa configuration locale
   depuis `config_sample.php`, appliquer les migrations et éventuellement importer
   les données de démonstration.
2. Si une ancienne base SQLite contient déjà des données, en faire une copie de
   sauvegarde avant migration. La migration crée les tables manquantes sans effacer
   les enregistrements existants; elle ne copie pas une base placée ailleurs.
3. La liste est migrée, mais aucun formulaire ni route HTTP d'écriture n'existait
   dans l'application d'origine. Ajouter les écrans et routes de création,
   modification et suppression, avec validation serveur et protection CSRF, avant
   d'exposer ces opérations aux utilisateurs.
4. Ajouter une migration `*.mysql.sql` correspondante si l'application doit utiliser
   MySQL; le schéma métier migré ici cible SQLite.
5. Avant tout déploiement, désactiver le mode debug, renseigner des paramètres de
   base propres à l'environnement et vérifier/remplacer les identifiants de
   démonstration du fichier de seed.
