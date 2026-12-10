# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | Raizen2k |
| ETU 1 (numéro étudiant du membre 1) | 4042 |
| Membre 2 (nom, prénom) | Liantsoa-and |
| ETU 2 (numéro étudiant du membre 2) | 4199 |
| Contexte choisi (gargote, papeterie, autre) | Clinique Vétérinaire |
| Nom du projet | Veterinaire |
| Adresse du dépôt Git | https://github.com/Raizen2k/Veterinaire |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 07-12-2026 |
| 2 | Environnement installé | Terminé | 07-12-2026 |
| 3 | Premier « Hello » avec Flight | Terminé | 07-12-2026 |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 07-12-2026 |
| 5 | Modèle de données et base SQLite | Terminé | 07-12-2026 |
| 6 | Première entité de bout en bout (clients) | Terminé | 08-12-2026 |
| 7 | Authentification et rôles | Terminé | 08-12-2026 |
| 8 | Maquettes et retours visuels | Terminé | 10-12-2026 |
| 9 | Jalon de fin de séance | À faire | … |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** …

**Difficultés rencontrées :** …

---

## Étape 2 : Environnement

- [x] PHP installé (version : 8.5.x)
- [x] Composer installé (version : 2.9.x ou supérieure)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** aucune

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : squelette
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**
- Le navigateur envoie une requête HTTP à l'adresse du site, par exemple /clients.
- FlightPHP compare l'adresse aux routes définies dans public/index.php et appelle le controleur correspondant.
- Le controleur prépare le contenu, puis FlightPHP renvoie la réponse au navigateur.
---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [ ] Réponses aux pistes de recherche commencées

**Droits par rôle :**

Le cahier des charges décrit le rôle général de chaque profil, mais laisse les droits précis à définir. Voici une proposition à valider en binôme :

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| S'inscrire | Oui | Non | Non | Non |
| Se connecter / se déconnecter | Oui (connexion) | Oui | Oui | Oui |
| Accéder aux pages internes | Non | Oui | Oui | Oui |
| Consulter les clients | Non | Oui | Oui | Oui |
| Créer ou modifier un client | Non | Non | Oui | Oui |
| Supprimer un client | Non | Non | Oui | Oui |
| Consulter les produits | Non | Oui | Oui | Oui |
| Créer, modifier ou supprimer un produit | Non | Non | Oui | Oui |
| Créer une commande | Non | Oui | Oui | Oui |
| Consulter les commandes | Non | Ses commandes | Toutes | Toutes |
| Modifier ou annuler une commande | Non | Non | Oui | Oui |
| Consulter le tableau de bord | Non | Non | Oui | Oui |
| Modifier son profil et son mot de passe | Non | Oui | Oui | Oui |
| Gérer les comptes et les rôles | Non | Non | Non | Oui |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| … | … | … |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (image ou fichier ajouté au dépôt) @docs/modele-de-donnees.md
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
```bash
    sqlite3 database/clinique.sqlite < database/migrations/schema.sql
    sqlite3 database/clinique.sqlite < database/seeds/donnees_exemple.sql
```
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :** 
- entités retenues : role, utilisateur, client, animal, categorie, produit, facture, facture_ligne
- clés et contraintes : id numérique auto-incrémenté, clé étrangère pour les relations, contraintes de non-nullité sur les champs obligatoires, email et nom d'utilisateur uniques, prix et stocks positifs ou nuls, quantité facture toujours positive
- suppression : pas de suppression logique pour le moment, les utilisateurs , les clients et les produits liés à une facture ne peuvent pas être supprimés; supprimer une facture supprime ses lignes de facture associées

**Difficultés rencontrées :** aucune

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | 07-12-2026 | les deux |
| Pagination | [x] | 08-12-2026 | ETU 2 |
| Détail | [x] | 08-12-2026 | ETU 2 |
| Page 404 pour un identifiant inexistant | [x] | 08-12-2026 | ETU 2 |
| Formulaire de création avec validation côté serveur | [x] | 08-12-2026 | ETU 2 |
| Modification | [x] | 08-12-2026 | ETU 2 |
| Suppression avec confirmation | [x] | 08-12-2026 | ETU 2 |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**
- Organisation du code : séparation claire en MVC : ClientController (avec injection de Engine et SimplePdo via le conteneur Dice), modèle Client basé sur flight\ActiveRecord pour l'accès SQLite, routes RESTful dans app/config/routes.php et templates Twig dédiés sous app/views/clients/ (liste, detail, nouveau, modifier).
- Gestion des erreurs : renvoi d'une page errors/404.twig avec statut HTTP 404 lorsqu'un identifiant client est inexistant ; statut 422 lors d'une soumission invalide avec réaffichage des données saisies (old) ; interception de \PDOException (statut 409) à la suppression si le client est lié à d'autres enregistrements.
- Validation : validation côté serveur centralisée dans ClientController::validateClientData() (nettoyage avec trim, vérification des champs obligatoires nom et prenom, contrôle du format du courriel avec FILTER_VALIDATE_EMAIL), et suppression sécurisée en POST avec confirmation utilisateur.

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [x] | 08/12/2026 | ETU 1 |
| Connexion avec mot de passe haché | [x] | 08/12/2026 | ETU 1 |
| Déconnexion | [x] | 08/12/2026 | ETU 1 |
| Protection des pages selon le rôle | [x] | 10/12/2026 | ETU 01  |
| Contrôle des droits sur chaque route | [x] | 09/12/2026 | ETU 1 |

**Vérifications de sécurité réalisées (exemple : changer l'identifiant dans l'adresse) et résultats :**

Vérification 1 : Accès direct à une page sans authentification
- Action : accéder directement à http://localhost:8000/clients sans être connecté.
- Résultat : redirection automatique vers la page de connexion.
- Statut : réussi.
Vérification 2 : Accès à une page réservée à l'administrateur
- Action : se connecter avec un compte vétérinaire, puis accéder à /utilisateurs/nouveau.
- Résultat : accès refusé avec une erreur HTTP 403.
- Statut : réussi.
Vérification 3 : Création de compte
- Action : créer un compte utilisateur avec le rôle Accueil, puis confirmer sa création.
- Résultat : compte enregistré dans SQLite et connexion possible avec les nouveaux identifiants.
- Statut : réussi.
Vérification 4 : Modification directe de l'URL
- Action : tenter d'accéder directement à une route protégée sans disposer des autorisations nécessaires.
- Résultat : les middlewares empêchent l'accès non autorisé.
- Statut : réussi.
---

## Étape 8 : Maquettes et retours visuels

- [x] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [x] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [x] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :**

Identité **Serein** : une interface douce et professionnelle, inspirée des tons végétaux. Le fond ivoire-sauge est `#F5F8F5`, les surfaces sont blanches (`#FFFFFF`), le texte principal est vert profond (`#183330`) et la couleur d’action est pétrole (`#21786D`, survol `#175C54`), avec un accent corail (`#D27B59`). Les états utilisent des variantes dédiées de succès, erreur, avertissement et information.

La typographie privilégie **Inter** lorsqu’elle est disponible, avec une pile système (`ui-sans-serif`, `system-ui`, `Segoe UI`) en repli; les tailles vont de 12 px pour les repères à 28 px pour les titres de page, avec une échelle fluide pour le titre d’accueil. Les composants partagés comprennent navigation, cartes arrondies, boutons (principal, secondaire, danger), champs et formulaires, alertes, badges, tableaux défilables, pagination, fiches de détail, états vides, styles de modale et indicateur de traitement. Les espacements suivent une échelle de 4 à 64 px; les rayons vont de 8 à 28 px et les ombres restent discrètes.

Le contenu s’adapte à trois paliers (900 px et 680 px) : grilles et formulaires passent en une colonne sur téléphone, la navigation s’enroule et les tableaux restent accessibles par défilement horizontal. Les écrans animaux et consultations de la planche sont des concepts visuels uniquement, ces fonctionnalités n’existant pas encore dans l’application.

---

## Étape 9 : Jalon de fin de séance

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` expliquant comment installer et lancer le projet
- [x] Base SQLite créée par script
- [x] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 07-12-2026 | 1h | Etape 1 à 5 | Etape 6 et plus | aucune |
| 08-12-2026 | ... | … | … | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | … |
| Membre 2 | … |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
