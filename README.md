# Veterinaire

Clinique vétérinaire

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
