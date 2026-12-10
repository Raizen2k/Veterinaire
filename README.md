# Veterinaire

Clinique vétérinaire

## Installation et démarrage

Le projet utilise maintenant la structure FlightPHP du squelette fourni. Les étapes
d'installation et les éléments qui restent à configurer sont décrits dans
[docs/migration-flightphp.md](docs/migration-flightphp.md).

```bash
composer install
cp app/config/config_sample.php app/config/config.php
php runway migrate
composer start
```

Ouvrir ensuite `http://localhost:8000`. La route `/clients` affiche les clients;
les données de démonstration peuvent être importées séparément.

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
