# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | Raizen2k |
| ETU 1 (numéro étudiant du membre 1) | 4042 |
| Membre 2 (user git) | Liantsoa-and |
| ETU 2 (numéro étudiant du membre 2) | 4199 |
| Contexte choisi (gargote, papeterie, autre) | Clinique vétérinaire |
| Nom du projet | Veterinaire |
| Adresse du dépôt Git | https://github.com/Raizen2k/Veterinaire |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** 

| Module | État | Constat |
|---|---|---|
| Inscription, connexion, déconnexion et mots de passe hachés | Corrigé | Un administrateur crée le compte depuis `/utilisateurs/nouveau`, confirme la création, puis le nouvel utilisateur se connecte avec son mot de passe. Vérifié dans le scénario de démonstration (compte `demo`, rôle accueil). |
| Rôles et protection des routes | Corrigé | Les clients sont accessibles à tout utilisateur connecté ; la gestion des utilisateurs et les suppressions définitives restent réservées à l’administrateur. `RoleMiddleware` renvoie désormais une page 403 complète et arrête la chaîne. Vérifié avec `marie` et `demo` : 403 sur `/utilisateurs` et sur une facture d’autrui. |
| Clients : liste, détail, création, modification, suppression avec confirmation | Corrigé et vérifié | Création avec courriel invalide : 422, message près du champ et saisie conservée ; correction puis création réussie. Archivage avec confirmation et refus clair de la suppression définitive d’un client lié. |
| Recréation SQLite depuis `schema.sql` et `seed.sql` | Corrigé | `database/migrations/schema.sql` et `database/seeds/seed.sql` recréent une base complète : tables, clés étrangères, comptes `admin`, `paul`, `marie` et données d’exemple. Vérifié sur une base SQLite neuve. |
| README pour lancer le projet | Corrigé | Le README décrit les prérequis, l’installation, la création de la base, le lancement, les comptes de démonstration et le scénario de démonstration. |

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | 10-12-2026 |
| 2 | Commandes et lignes de commande | Terminé | 11-12-2026 |
| 3 | Tri, recherche et filtres | Terminé | 11-12-2026 |
| 4 | Formulaires complets | Terminé | 11-12-2026 |
| 5 | Suppression logique et suppression définitive | Terminé | 11-12-2026 |
| 6 | Tableau de bord | Terminé | 11-12-2026 |
| 7 | Profil et paramètres | Terminé | 11-12-2026 |
| 8 | Navigation et retours à l'utilisateur | Terminé | 11-12-2026 |
| 9 | Design finalisé | Terminé | 11-12-2026 |
| 10 | Jalon final et démonstration | Terminé | 11-12-2026 |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 07-12-2026 | ETU 2 |
| Liste des produits avec leur catégorie | [x] | 10-12-2026 | ETU 2 |
| Détail d'un produit | [x] | 10-12-2026 | ETU 2 |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 10-12-2026 | ETU 2 |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 10-12-2026 | ETU 2 |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**
La table produit garantit l'intégrité des données dès la base avec une clé étrangère categorie_id vers categorie(id) en ON DELETE SET NULL (pour conserver l'historique des produits si une catégorie est supprimée), des contraintes CHECK (prix_unitaire >= 0, quantite_stock >= 0, type et actif bornés) et une validation serveur miroir dans ProduitController.

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 07-12-2026 | ETU 2 |
| Création d'une commande avec plusieurs lignes | [x] | 07-12-2026 | ETU 2 |
| Prix unitaire copié dans la ligne (`unit_price`) | [x] | 07-12-2026 | ETU 2 |
| Total de la commande recalculé à chaque modification des lignes | [x] | 10-12-2026 | ETU 2 |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x] | 10-12-2026 | ETU 2 |
| Liste et détail d'une commande avec le client et les lignes | [x] | 10-12-2026 | ETU 2 |
| Un utilisateur ne modifie que ses propres commandes | [x] | 10-12-2026 | ETU 2 |
| Annulation d'une commande par le gestionnaire | [x] | 10-12-2026 | 2026 |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

Le total n'est pas stocké : à chaque affichage, une requête SQL calcule SUM(quantite × prix_unitaire) sur les lignes de la facture, donc un ajout, un changement de quantité ou une suppression de ligne est pris en compte tout de suite, et la liste et le détail montrent toujours le même chiffre. Le prix_unitaire est copié du catalogue dans la ligne au moment de l'ajout, lu en base côté serveur et jamais envoyé par le formulaire, pour que la facture garde le tarif appliqué ce jour-là même si le prix du produit change ensuite. Vérifié : un produit passé de 30 000 à 99 999 ne change pas le total d'une facture déjà créée (174 000 avant et après).

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Base de test avec deux employés (marie, accueil, et paul, vétérinaire) et l'administrateur. Marie crée la facture n° 2. Paul ouvre /factures/2 : page « Accès refusé » (403), et la facture n'apparaît pas dans sa liste (0 facture). Paul envoie en POST une modification de quantité, un ajout de ligne, une suppression de ligne, une confirmation et une annulation sur cette facture : 403 à chaque fois, et la base reste inchangée (quantité, nombre de lignes et statut brouillon). Marie, propriétaire, ne peut pas annuler sa propre facture (403) ; l'administrateur peut l'annuler (statut annulee) et voit toutes les factures. Un visiteur non connecté est redirigé vers /login. Résultat : conforme à la règle.

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] | 11-12-2026 | ETU 2 |
| Recherche textuelle avec délai de déclenchement | [x] | 11-12-2026 | ETU 2 |
| Filtres (statut, date, catégorie) | [x] | 11-12-2026 | ETU 2 |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 11-12-2026 | ETU 2 |
| Message clair quand aucun résultat ne correspond | [x] | 11-12-2026 | ETU 2 |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**
Le formulaire envoie le filtre en GET dans l'URL (ex. ?statut=brouillon ou ?q=...). Le contrôleur récupère et valide ce paramètre via $this->app->request()->query, puis le transmet au modèle. Le modèle l'intègre dans une requête SQL préparée (WHERE ... avec paramètres liés :param) pour ne renvoyer que les lignes correspondantes à la vue Twig.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :**
Test effectué sur database/clinique.sqlite avec 42 factures et 54 lignes de facture (23 clients, 18 produits). Une requête filtrée par statut (statut = 'payee') avec jointure, calcul du total (SUM) et pagination (LIMIT 10 OFFSET 0) s'exécute en 0,94 ms côté PDO/SQLite, sans ralentissement perceptible à l'affichage.

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur
- [x] Protection contre le double envoi (bouton désactivé ou jeton)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Connexion | Identifiant requis (180 car. max) ; mot de passe requis (8–128 car.). | Erreur près du mot de passe ; identifiant conservé. |
| Client (création/modif.) | Nom, prénom (100 car.), téléphone (30 car.), courriel valide (180 car.) et adresse (255 car.) requis. | Message par champ ; saisie conservée. |
| Produit (création/modif.) | Nom requis (150 car.) ; catégorie optionnelle ; type (produit/prestation) ; prix ≥ 0 ; stock entier ≥ 0 ; description ≤ 2 000 car. | Message sous chaque champ ; saisie conservée. |
| Compte utilisateur | Nom ([a-zA-Z0-9._-], ≤ 100 car.), courriel valide (≤ 180 car.), mot de passe (8–128 car.), rôle (1–3) requis. | Message par champ ; nom, courriel et rôle conservés. |
| Confirmation compte | CSRF valide ; données en session ; unicité nom/courriel en base. | Erreur de doublon près du nom d'utilisateur. |
| Facture (création/modif.) | CSRF valide ; client existant ; notes ≤ 500 car. ; 1–50 lignes (produit existant, animal du client, quantité 1–9 999). | Alerte globale ou par champ ; saisie conservée. |
| Lignes de facture | CSRF valide ; facture en brouillon et autorisée ; ligne existante ; quantité 1–9 999. | Message flash ou erreur sur le détail. |

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes et les recherches ignorent les lignes supprimées
- [x] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :** les suppressions normales archivent les clients et les produits sans toucher à leurs animaux, factures ou lignes de facture. La suppression définitive est proposée uniquement à l'administrateur et est bloquée si un client possède des animaux/des factures ou si un produit est référencé par une ligne de facture ; cela préserve les relations et l'historique financier.
Le champ `deleted_at` est ajouté à `client` et `produit`. Les listes, recherches, sélecteurs de facture et consultations par identifiant ne renvoient que les éléments actifs ; les factures historiques continuent de référencer les données archivées.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 11-12-2026 | ETU 2 |
| Chiffre d'affaires | [x] | 11-12-2026 | ETU 2 |
| Commandes en attente | [x] | 11-12-2026 | ETU 2 |
| Choix de la période | [x] | 11-12-2026 | ETU 2 |
| Graphique d'évolution adapté à la donnée | [x] | 11-12-2026 | ETU 2 |
| Totaux identiques à ceux des listes | [x] | 11-12-2026 | ETU 2 |

**Type de graphique choisi et justification :** histogramme vertical du chiffre d'affaires journalier. Les jours sont des catégories distinctes et la hauteur des barres permet de comparer rapidement les montants et de repérer les pics d'activité. Les montants utilisent le prix enregistré sur chaque ligne de facture afin de conserver le tarif historique.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT COALESCE(SUM(l.quantite * l.prix_unitaire), 0) AS total
FROM facture f
LEFT JOIN ligne_facture l ON l.facture_id = f.id
WHERE f.statut IN ('confirmee', 'payee')
  AND date(f.date_creation) BETWEEN :date_debut AND :date_fin
-- Cette condition est ajoutée pour les utilisateurs non administrateurs :
-- AND f.cree_par = :cree_par
```
Les paramètres :date_debut et :date_fin sont liés à la période sélectionnée. L'administrateur voit toutes les factures; les autres utilisateurs ne voient que celles qu'ils ont créées.

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [x] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** 
Les contrôles PHP passent. Le profil n’accepte que le nom d’utilisateur et l’adresse e-mail ; les champs role et role_id sont ignorés. Le changement de mot de passe exige la vérification de l’ancien mot de passe. Vérifié dans le scénario de démonstration : changement effectué avec l’ancien mot de passe, puis reconnexion réussie avec le nouveau. `composer analyse` (PHPStan niveau 8) passe sans erreur.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [x] Fil d'Ariane sur les écrans de détail et de formulaire
- [x] Retour arrière et rafraîchissement sans perte de contexte
- [x] Message de succès et d'erreur après chaque action
- [x] Indicateur de chargement ou retour visuel après une action
- [x] État « liste vide » avec consigne
- [x] Aucune trace technique affichée à l'utilisateur
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur


**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** sur une base SQLite isolée, liste filtrée des clients (/clients?search=Test&sort=nom&dir=asc&page=1) → détail → formulaire de modification : les fils d’Ariane, liens de retour, retour navigateur et rafraîchissement conservent les paramètres de recherche/tri. Les formulaires produit et facture, le détail utilisateur, le profil et l'authentification affichent aussi leur fil d’Ariane. La création d'un client redirige vers la liste filtrée avec un message de succès; une connexion invalide affiche une erreur près du champ et conserve l'identifiant. Le gestionnaire de soumission a été vérifié : bouton désactivé, indicateur animé, texte « Traitement en cours… » et rejet d'un second envoi. En mode APP_ENV=production avec APP_DEBUG=true, la barre Tracy est absente; les réponses 404/500 testées sont génériques et sans trace technique. Le 500 constaté sur `/produits/1` a été reproduit : une clé `sort` absente provoquait un `Undefined array key` dans `ProduitController` (et le même défaut existait dans `ClientController`). Les deux contrôleurs ont été corrigés et les pages détail produit/client sont désormais vérifiées en 200.

---

## Étape 9 : Design finalisé

- [x] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [x] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [x] Contraste du texte vérifié avec un outil (valeur mesurée : 13,50:1 pour le texte principal ; 5,07:1 sur blanc et 4,74:1 sur le fond pour le texte secondaire)
- [x] Affichage correct sur téléphone
- [x] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**
Test utilisateur externe non réalisé. Parcours « prendre une commande » à faire tester ; aucune remarque ni correction issue de ce test pour le moment.

Aucune autre remarque sur le design.

---

## Étape 10 : Jalon final et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Maquettes et charte ajoutées au dépôt
- [x] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [x] S'inscrire, puis se connecter
- [x] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [x] Créer une commande de deux lignes pour ce client
- [x] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [x] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [x] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [x] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [x] Changer son mot de passe en saisissant l'ancien

**Résultat de l'exécution (11-12-2026) :** scénario joué de bout en bout sur une base SQLite neuve recréée depuis `schema.sql` et `seed.sql`, avec le serveur PHP local. Les 29 vérifications HTTP et SQL ont réussi : création du compte `demo` puis connexion ; courriel invalide refusé en 422 avec saisie conservée, puis client créé après correction ; facture de deux lignes (30 000 + 2 × 45 000) enregistrée en brouillon avec un total de **120 000** ; filtre `statut=brouillon` et tri par total conservés dans l'adresse, détail ouvert ; page **403** sur `/utilisateurs` et sur la facture d'un autre utilisateur avec le compte accueil ; suppression définitive d'un client lié refusée avec un message explicite, archivage confirmé et facture conservée ; tableau de bord du 01/07/2026 au 31/07/2026 affichant **48 000**, identique au total de la facture payée du seed ; changement de mot de passe avec l'ancien, puis reconnexion réussie avec le nouveau. Le détail produit `/produits/1` répond désormais en 200 après correction du bug de tri.

**Adresse du dernier commit : `ce26ee3461ab4414c056d589e5bd5381b59d7d43`**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Étape 3 | GitHub Copilot dans VS Code | Diagnostiquer l'avertissement `Undefined array key "sort"` et sécuriser les filtres de liste. | Vérification des valeurs permises et du comportement quand `sort` est absent ou invalide. | Le paramètre de tri est borné à une liste autorisée et revient à `nom` si nécessaire. |
| Étapes 4–5 | GitHub Copilot dans VS Code | Compléter la validation des formulaires et la suppression logique des clients et produits. | Vérification des validations serveur, des migrations et de l'exclusion des éléments archivés des listes. | Messages par champ et conservation de la saisie; ajout/usage de `deleted_at`, avec suppression définitive protégée et contraintes sur les relations. |
| Étape 6 | GitHub Copilot dans VS Code | Vérifier les indicateurs du tableau de bord, le graphique et la requête SQL. | Comparaison des totaux avec les listes et test sur les données de démonstration. | Requête de total fondée sur les lignes de facture et graphique journalier du chiffre d'affaires. |
| Étape 7 | GitHub Copilot dans VS Code | Ajouter et vérifier le profil, le changement de mot de passe et la protection du rôle. | Contrôle des champs acceptés, vérification de l'ancien mot de passe et essai d'envoi de `role`/`role_id`. | Le profil accepte le nom et l'e-mail; le changement de mot de passe exige l'ancien; le rôle reste géré par l'administration. |
| Étape 8 | GitHub Copilot dans VS Code | Améliorer les fils d’Ariane, le contexte de navigation, les retours d’action et les indicateurs de chargement. | Parcours navigateur sur une base SQLite isolée; tests de retour/rafraîchissement, succès/erreur, double envoi et affichage en mode production. | Paramètres conservés dans les liens, retours visuels et messages ajoutés; configuration d’environnement et barre Tracy ajustées. Un 500 sur le détail produit a été signalé séparément, sans masquer le problème. |
| Étape 10 | GitHub Copilot dans VS Code (agent IA) | Finaliser le jalon : README, comptes et données de démonstration, note de recherche, charte, corrections et scénario de démonstration. | Base SQLite recréée depuis `schema.sql` + `seed.sql`; scénario HTTP complet (29 vérifications); `composer analyse` sans erreur. | Correction du tri absent dans les contrôleurs Client/Produit, envoi explicite de la réponse 403 dans `RoleMiddleware`, redirection après échec de suppression définitive, README et note de recherche réécrits. |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Lors du contrôle de l'étape 8, une première vérification semblait indiquer que Tracy était désactivé en production, mais le navigateur affichait encore sa barre de débogage. Le test a révélé que les variables d'environnement n'étaient pas fusionnées si `$_ENV` était vide et que l'affichage de la barre devait être désactivé explicitement. Nous avons corrigé ces points puis rechargé la page avec `APP_ENV=production` et confirmé l'absence de la barre et de traces techniques.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

Un message « flash » est gardé temporairement en session après une action, puis affiché une seule fois après la redirection. Cela permet d'informer la personne que l'action a réussi ou d'expliquer l'erreur, sans renvoyer le formulaire si elle rafraîchit la page.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 10-12-2026 | 2h | Implémentation pour les produits | Etape 2 a 10 | aucune |
| 10-12-2026 | 2h | Implémentation pour les factures | Etape 3 a 10 | aucune |
| 11-12-2026 | 3h | Etape 4 a 9 | Etape 10 | aucune |
| 11-12-2026 | 0,5h | Etape 10 | niveau 3 et revue de code niveau 2 | debogage des erreurs mentionnees precedemment |
| 11-12-2026 | 1h | Finalisation de l'etape 10 : README, seed, note de recherche, charte, corrections et scenario de demonstration (29 verifications) | niveau 3 et revue de code niveau 2 | aucune |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (FENOHERILIANTSOA Ny Aina Andreane) | CRUD clients et produits (pagination, suppression logique, droits), gestion complète des factures et lignes, filtres et tris, validation avancée des formulaires, tableau de bord (KPIs et graphique), profil utilisateur, migrations SQL/seeds et documentation. |
| Membre 2 (Raizen2k) | Authentification (connexion, session), middlewares (`AuthMiddleware`, `RoleMiddleware`), CRUD utilisateurs et confirmation de création de compte, maquette et navigation (sidebar, avatar, pages protégées), redirections internes. |

---

## Bilan du binôme

**Points réussis :** Répartition claire des modules (authentification/utilisateurs/maquette d'un côté, métier clients/produits/factures/tableau de bord de l'autre), respect de l'architecture FlightPHP + Twig + ActiveRecord/SimplePdo, sécurité soignée (CSRF, CSP avec nonce, rôles, validation serveur) et couverture complète des étapes fonctionnelles.

**Difficultés principales du projet :** Synchronisation des branches Git et des schémas SQLite entre les deux postes, gestion des contraintes strictes (typage PHPStan niveau 8, CSP bloquant les scripts sans nonce) et articulation des droits fins sur les factures (propriétaire vs administrateur, statut brouillon).

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Routage HTTP (`GET`/`POST`, paramètres typés, middlewares d'authentification et de rôle), validation et assainissement des données envoyées côté serveur (CSRF, conservation de saisie, codes HTTP `403`/`404`/`422`), et accès sécurisé à la base via requêtes préparées PDO/ActiveRecord et transactions.

**Points à reprendre avec l'enseignant :** Validation des choix d'architecture pour la gestion des rôles et des droits sur les factures, ainsi que les bonnes pratiques de déploiement et de migration SQLite en production.
