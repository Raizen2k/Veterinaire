# Veterinaire

Clinique vétérinaire

## Installation et démarrage

Le projet utilise maintenant la structure FlightPHP du squelette fourni. Les étapes
d'installation et les éléments qui restent à configurer sont décrits dans
[docs/migration-flightphp.md](docs/migration-flightphp.md).

```bash
composer install
cp app/config/config_sample.php app/config/config.php
composer start
```

Ouvrir ensuite `http://localhost:8000`. Le compte administrateur de démonstration
permet de se connecter avec `admin` et le mot de passe `ChangeMoi123!`.

### Créer une base SQLite de démonstration

Le schéma canonique est [`database/migrations/schema.sql`](database/migrations/schema.sql)
et les migrations horodatées sont dans [`database/migrations/`](database/migrations/).
Le seed canonique est [`database/seeds/seed.sql`](database/seeds/seed.sql). Le schéma
crée les tables, puis le seed insère les données de démonstration. Sur une nouvelle
base, exécuter depuis la racine du dépôt :

```bash
sqlite3 database/clinique.sqlite < database/migrations/schema.sql
sqlite3 database/clinique.sqlite < database/seeds/seed.sql
```

`seed.sql` s’exécute une seule fois sur une base vide. Ces commandes n’effacent pas
une base existante; pour repartir de zéro, sauvegarder d’abord les données puis
supprimer explicitement le fichier SQLite local.

Pour une installation sans données d’exemple, utiliser plutôt les migrations Runway
stockées dans `database/migrations/` :

```bash
php runway migrate
```

Les scripts SQL manuels et les migrations ne doivent pas être appliqués ensemble à
la même base. La migration Runway reste le chemin recommandé pour mettre à jour une
installation existante.

L'analyse statique PHPStan est disponible avec `composer analyse`.

## Règles de travail Git

### Branches

- `main` contient la version stable du projet. Ne pas y travailler directement.
- Créer une branche par tâche, à partir de `main` à jour.
- Nommer la branche avec un type et un sujet court en minuscules, séparés par des tirets :
  - `feat/gestion-rendez-vous` pour une fonctionnalité
  - `fix/validation-client` pour une correction
  - `docs/guide-installation` pour la documentation
  - `chore/configuration-projet` pour la maintenance
- Quand la tâche est terminée, pousser la branche et demander une revue avant de la fusionner dans `main`.

### Messages de commit

Utiliser le format suivant :

```text
<type>: <description courte à l'impératif>
```

Types courants : `feat` (fonctionnalité), `fix` (correction), `docs` (documentation), `refactor` (réorganisation sans changement fonctionnel), `test` (tests) et `chore` (maintenance).

Exemples :

```text
feat: ajouter la gestion des rendez-vous
fix: valider le numéro de téléphone du client
docs: décrire l'installation du projet
```

Un commit doit porter sur un changement cohérent. Éviter les messages vagues comme `update`, `modif` ou `correction`.
