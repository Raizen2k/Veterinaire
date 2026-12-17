# Veterinaire

Application de gestion d'une clinique vétérinaire : dossiers clients, catalogue de
produits et prestations, factures (commandes) avec lignes, recherche/tri/filtres,
tableau de bord et profil utilisateur.

Le projet utilise **FlightPHP 3**, **Twig**, **SQLite**, **ActiveRecord** et
**SimplePdo**. L'architecture et les conventions de code sont décrites dans
[AGENTS.md](AGENTS.md) ; les règles de sécurité dans [SECURITY.md](SECURITY.md).

## Prérequis

- PHP **8.0 ou plus** avec `pdo_sqlite` et `mbstring` (testé avec PHP 8.5)
- [Composer](https://getcomposer.org/) 2
- `sqlite3` en ligne de commande pour importer les scripts SQL manuels
- Un navigateur récent

## Installation et lancement

Depuis la racine du dépôt :

```bash
composer install
cp app/config/config_sample.php app/config/config.php
cp .env.example .env        # facultatif : surcharge locale
```

Créer une base SQLite de démonstration :

```bash
sqlite3 database/clinique.sqlite < database/migrations/schema.sql
sqlite3 database/clinique.sqlite < database/seeds/seed.sql
```

Puis démarrer le serveur :

```bash
composer start
```

Ouvrir `http://localhost:8000`. Les pages internes (`/clients`, `/produits`,
`/factures`, `/profil`, `/utilisateurs`) exigent une connexion : un visiteur non
connecté est redirigé vers `/login`.

### Comptes de démonstration

Les comptes suivants sont créés par `database/seeds/seed.sql`. Ils partagent le mot
de passe **`ChangeMoi123!`** :

| Identifiant | Rôle | Droits principaux |
|---|---|---|
| `admin` | Administrateur (gestionnaire) | Voit toutes les factures, gère les comptes, les produits et les suppressions définitives |
| `paul` | Vétérinaire | Voit et modifie uniquement ses propres factures |
| `marie` | Accueil | Voit et modifie uniquement ses propres factures |

> Les mots de passe sont stockés hachés (bcrypt) dans le seed, jamais en clair.
> Remplacer ces comptes avant tout déploiement réel.

### Mettre à jour une base existante

Les migrations horodatées de [`database/migrations/`](database/migrations/) restent
le chemin recommandé pour faire évoluer une installation existante :

```bash
php runway migrate
```

Ne pas appliquer les scripts SQL manuels (`schema.sql` + `seed.sql`) et les migrations
Runway à la même base. `seed.sql` s'importe une seule fois sur une base vide ; pour
repartir de zéro, sauvegarder puis supprimer explicitement le fichier SQLite local.

Pour tester la pagination et les filtres avec plus de données, importer ensuite
[`database/seeds/seed_volume.sql`](database/seeds/seed_volume.sql) :

```bash
sqlite3 database/clinique.sqlite < database/seeds/seed_volume.sql
```

## Fonctionnalités

- **Authentification et rôles** : connexion, déconnexion, session régénérée, CSRF,
  protection des routes par `AuthMiddleware` et `RoleMiddleware`.
- **Clients** : liste paginée, recherche, tri, détail, création, modification,
  archivage logique et suppression définitive protégée (administrateur).
- **Produits et prestations** : catalogue avec catégorie, prix, stock et état ;
  lecture pour tous, écriture pour l'administrateur.
- **Factures (commandes)** : création avec plusieurs lignes, prix unitaire copié
  depuis le catalogue, total recalculé en SQL, statuts `brouillon`, `confirmee`,
  `payee`, `annulee`, filtres et tri.
- **Droits sur les factures** : un employé ne voit que ses factures ; l'administrateur
  voit tout et est seul à pouvoir annuler.
- **Tableau de bord** : commandes du jour, chiffre d'affaires, commandes en attente,
  période au choix et histogramme journalier.
- **Profil** : modification du nom et de l'e-mail, changement de mot de passe avec
  vérification de l'ancien ; le rôle n'est pas modifiable depuis le profil.

## Scénario de démonstration (jalon final)

1. Se connecter avec `admin`, créer un compte depuis `/utilisateurs/nouveau`,
   confirmer la création, se déconnecter puis se connecter avec ce nouveau compte.
2. Ouvrir `/clients/nouveau`, saisir volontairement un courriel invalide : le
   formulaire revient en `422` avec le message près du champ et la saisie conservée.
   Corriger le courriel, valider : le client est créé et apparaît dans la liste.
3. Ouvrir `/factures/nouveau`, choisir ce client et ajouter **deux lignes**
   (par exemple « Consultation générale » × 1 et « Croquettes pour chien » × 2).
   La facture est créée en brouillon, son total est calculé à partir du catalogue.
4. Ouvrir `/factures?statut=brouillon&sort=total&dir=desc` : le filtre et le tri
   restent dans l'adresse, puis ouvrir le détail de la facture.
5. Se connecter avec `marie` (accueil) ou `paul` (vétérinaire) et tenter d'ouvrir la
   facture d'un autre utilisateur ou `/utilisateurs` : la réponse est une page
   **403 « Accès refusé »** explicite, et aucune modification n'est enregistrée.
6. Archiver le client créé à l'étape 2 : une confirmation est demandée, le client
   disparaît des listes actives. En administrateur, la suppression définitive est
   refusée si le client possède des animaux ou des factures.
7. Ouvrir le tableau de bord avec la période personnalisée
   `2026-07-01` → `2026-07-31` : le chiffre d'affaires correspond aux factures
   confirmées/payées de la liste (48 000 avec le seed de base).
8. Depuis `/profil`, changer le mot de passe en saisissant l'ancien, se déconnecter,
   puis se reconnecter avec le nouveau mot de passe.

## Qualité et analyse statique

```bash
composer analyse
```

PHPStan analyse `app/` et `public/` au niveau **8**. Les changements de code
applicatif doivent conserver une analyse sans erreur.

## Documentation du projet

- [Note de recherche et sources](docs/note-de-recherche.md)
- [Modèle de données](docs/modele-de-donnees.md)
- [Charte graphique](docs/design/CHARTE_GRAPHIQUE.md)
- [Maquettes de référence](docs/design/maquettes/index.html)
- [Fusion avec le squelette FlightPHP](docs/migration-flightphp.md)
- [Sécurité](SECURITY.md)

La maquette Figma est conservée dans
[`design/Clinique Vétérinaire - Maquette.fig`](<design/Clinique Vétérinaire - Maquette.fig>).

## Limites connues

- L'inscription publique n'est pas ouverte : un administrateur crée les comptes
  depuis `/utilisateurs/nouveau`. Le scénario de démonstration utilise ce flux.
- La gestion des animaux (création/modification) n'a pas d'écran dédié ; ils sont
  utilisés pour rattacher une ligne de facture au bon animal.
- Confirmer ou payer une facture ne modifie pas le stock des produits.
- Il n'y a pas encore de tests automatisés ; la validation repose sur PHPStan et sur
  le scénario de démonstration ci-dessus.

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

---

## État des fonctionnalités

- **Terminées :** authentification et rôles, gestion des clients et animaux, catalogue produits/prestations, facturation et lignes, tableau de bord (KPIs, graphique et alertes stock bas / factures en retard), corbeille et restauration, journal d'audit, profil et préférences utilisateur.
- **Non terminées / limites connues :** envoi réel d'e-mails (simulé dans `app/log/liens-simules.log`), pas de suite de tests PHPUnit automatisés (validation via PHPStan niveau 8 et tests manuels/`curl`).
