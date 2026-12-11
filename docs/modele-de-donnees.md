# Documentation du modèle de données

## 1. Objet du document

Ce document décrit les données enregistrées par l’application de la clinique vétérinaire, leurs liens et les règles à respecter lors des opérations. Il sert de référence pour développer les écrans, les contrôleurs et les requêtes SQL.

Le modèle est implémenté avec SQLite. Le schéma SQL manuel se trouve dans [`database/migrations/schema.sql`](../database/migrations/schema.sql), et les données d’exemple dans [`database/seeds/seed.sql`](../database/seeds/seed.sql). La migration Runway reste dans [`migrations/`](../migrations/).

## 2. Périmètre fonctionnel

Le modèle actuel couvre :

- les comptes utilisateurs et leurs rôles ;
- les clients et les animaux dont ils sont responsables ;
- les catégories, produits et prestations proposés par la clinique ;
- les factures et leurs lignes.

Les rendez-vous, consultations, actes vétérinaires, traitements et dossiers médicaux ne sont pas encore représentés. Ils devront être ajoutés au modèle lorsqu’ils entreront dans le périmètre de l’application.

## 3. Vue d’ensemble

```mermaid
erDiagram
    ROLE o|--o{ UTILISATEUR : attribue
    CLIENT ||--o{ ANIMAL : possede
    CATEGORIE o|--o{ PRODUIT : classe
    CLIENT ||--o{ FACTURE : recoit
    UTILISATEUR ||--o{ FACTURE : cree
    FACTURE ||--|{ LIGNE_FACTURE : contient
    PRODUIT ||--o{ LIGNE_FACTURE : concerne
    ANIMAL o|--o{ LIGNE_FACTURE : concerne
```

`||` signifie « exactement un », `o|` « zéro ou un », `o{` « zéro ou plusieurs » et `|{` « un ou plusieurs ».

## 4. Dictionnaire des données

Les identifiants (`id`) sont des entiers générés par SQLite. `NULL` signifie qu’une valeur est facultative. Les clés étrangères sont indiquées par **FK**.

### 4.1 Rôle (`role`)

Définit un profil d’accès attribuable à un compte.

| Champ | Obligatoire | Description |
|---|---:|---|
| `id` | Oui | Identifiant du rôle. |
| `nom` | Oui | Nom unique du rôle, par exemple `administrateur`, `veterinaire` ou `accueil`. |

Un rôle peut être attribué à plusieurs utilisateurs. Un utilisateur peut ne pas avoir de rôle. Si un rôle est supprimé, le lien de l’utilisateur est mis à `NULL`.

### 4.2 Utilisateur (`utilisateur`)

Représente une personne autorisée à utiliser l’application.

| Champ | Obligatoire | Description |
|---|---:|---|
| `id` | Oui | Identifiant du compte. |
| `nom_utilisateur` | Oui | Nom de connexion unique, sans distinction de majuscules/minuscules. |
| `courriel` | Oui | Adresse électronique unique, sans distinction de majuscules/minuscules. |
| `mot_de_passe` | Oui | Empreinte sécurisée du mot de passe ; ne jamais enregistrer le mot de passe en clair. |
| `role_id` | Non | **FK** vers `role.id`. |

Un utilisateur peut créer plusieurs factures. La suppression d’un utilisateur référencé par une facture est refusée.

### 4.3 Client (`client`)

Représente le propriétaire ou responsable d’un ou plusieurs animaux.

| Champ | Obligatoire | Description |
|---|---:|---|
| `id` | Oui | Identifiant du client. |
| `nom` | Oui | Nom de famille. |
| `prenom` | Oui | Prénom. |
| `telephone` | Non | Numéro de téléphone. |
| `courriel` | Non | Adresse électronique. |
| `adresse` | Non | Adresse postale. |

Un client peut avoir plusieurs animaux et plusieurs factures. La suppression d’un client lié à un animal ou à une facture est refusée.

### 4.4 Animal (`animal`)

Représente un animal suivi par la clinique.

| Champ | Obligatoire | Description |
|---|---:|---|
| `id` | Oui | Identifiant de l’animal. |
| `client_id` | Oui | **FK** vers `client.id`, propriétaire ou responsable. |
| `nom` | Oui | Nom de l’animal. |
| `espece` | Oui | Espèce de l’animal, par exemple chien ou chat. |
| `race` | Non | Race ou type connu. |
| `sexe` | Non | Valeur autorisée : `male`, `femelle` ou `inconnu`. |

Un animal appartient à un seul client. Il peut être associé aux lignes de facture qui le concernent. Si l’animal est supprimé, ces lignes restent et leur `animal_id` devient `NULL`.

### 4.5 Catégorie (`categorie`)

Regroupe les produits et prestations. Le nom est unique sans distinction de majuscules/minuscules.

| Champ | Obligatoire | Description |
|---|---:|---|
| `id` | Oui | Identifiant de la catégorie. |
| `nom` | Oui | Nom unique de la catégorie. |
| `description` | Non | Description de la catégorie. |

Une catégorie peut regrouper plusieurs produits. Sa suppression conserve les produits et met leur `categorie_id` à `NULL`.

### 4.6 Produit (`produit`)

Représente un article vendu ou une prestation facturable.

| Champ | Obligatoire | Description |
|---|---:|---|
| `id` | Oui | Identifiant du produit ou de la prestation. |
| `categorie_id` | Non | **FK** vers `categorie.id`. |
| `nom` | Oui | Nom affiché dans le catalogue. |
| `type` | Oui | `produit` ou `prestation`. |
| `description` | Non | Détails complémentaires. |
| `prix_unitaire` | Oui | Prix supérieur ou égal à zéro. |
| `quantite_stock` | Oui | Stock entier supérieur ou égal à zéro ; vaut zéro par défaut. |
| `actif` | Oui | Indique si l’élément est disponible (`1`) ou désactivé (`0`). Vaut `1` par défaut. |

Un produit peut apparaître dans plusieurs lignes de facture. Un produit déjà facturé ne peut pas être supprimé.

### 4.7 Facture (`facture`)

Représente une facture associée à un client et créée par un utilisateur.

| Champ | Obligatoire | Description |
|---|---:|---|
| `id` | Oui | Identifiant de la facture. |
| `client_id` | Oui | **FK** vers `client.id`. |
| `cree_par` | Oui | **FK** vers `utilisateur.id`, compte ayant créé la facture. |
| `date_creation` | Oui | Date et heure de création ; valeur par défaut fournie par SQLite. |
| `statut` | Oui | `brouillon`, `confirmee`, `payee` ou `annulee` ; valeur initiale `brouillon`. |
| `notes` | Non | Commentaire libre. |

Une facture contient une ou plusieurs lignes. La suppression d’une facture supprime ses lignes. Le total n’est pas stocké : il se calcule en additionnant `quantite × prix_unitaire` pour chaque ligne.

### 4.8 Ligne de facture (`ligne_facture`)

Détaille un produit ou une prestation facturé, éventuellement pour un animal précis.

| Champ | Obligatoire | Description |
|---|---:|---|
| `id` | Oui | Identifiant de la ligne. |
| `facture_id` | Oui | **FK** vers `facture.id`. |
| `produit_id` | Oui | **FK** vers `produit.id`. |
| `animal_id` | Non | **FK** vers `animal.id`, si la ligne concerne un animal particulier. |
| `quantite` | Oui | Quantité strictement supérieure à zéro ; vaut `1` par défaut. |
| `prix_unitaire` | Oui | Prix appliqué, supérieur ou égal à zéro. |

Le prix est recopié sur la ligne afin de conserver le tarif appliqué au moment de la facturation, même si le prix du catalogue change ensuite.

## 5. Règles de cohérence et de suppression

- Les clés étrangères SQLite doivent être activées sur chaque connexion (`PRAGMA foreign_keys = ON`).
- Les noms de connexion et courriels des utilisateurs sont uniques sans distinction de casse.
- Les quantités et prix ne peuvent pas être négatifs ; une ligne doit avoir une quantité positive.
- Les valeurs de `sexe`, `type` et `statut` sont limitées aux listes définies dans le schéma.
- Un client, un utilisateur ou un produit utilisé dans des données de facturation ne peut pas être supprimé.
- La suppression d’une facture entraîne celle de ses lignes ; la suppression d’une catégorie ou d’un animal conserve les éléments liés en retirant leur référence facultative.
- Les contrôles SQL complètent la validation de l’application ; les formulaires doivent également valider les données et fournir des messages compréhensibles.

## 6. Index

Des index accélèrent les recherches par propriétaire d’animal, catégorie de produit, client et date de facture, utilisateur créateur, facture, produit et animal des lignes de facture. Ils sont déclarés à la fin du schéma SQL.

## 7. Initialisation des données

Pour initialiser une base de démonstration manuellement, exécuter les deux scripts
sur une nouvelle base :

```bash
sqlite3 database/clinique.sqlite < database/migrations/schema.sql
sqlite3 database/clinique.sqlite < database/seeds/seed.sql
```

Le jeu de données est destiné au développement et à la démonstration. Il ne doit pas être utilisé comme compte réel en production.

## 8. Évolution du modèle

Toute évolution doit mettre à jour le schéma SQL et cette documentation ensemble. Les changements apportés à une base déjà utilisée doivent être livrés comme une nouvelle migration, plutôt que de modifier une migration déjà appliquée. Avant d’ajouter une relation, préciser sa cardinalité, les champs obligatoires et le comportement attendu lors d’une suppression.

## 9. Règles métier des factures

Dans le cahier des charges, la « commande » (`Order`) et la « ligne de commande » (`OrderLine`) correspondent aux tables `facture` et `ligne_facture`.

| Cahier des charges | Ce projet |
|---|---|
| `draft` | `brouillon` |
| `validated` | `confirmee` |
| `delivered` | `payee` (la facture est réglée, dernier état normal) |
| `cancelled` | `annulee` |

- **Changements de statut autorisés :** `brouillon` → `confirmee` → `payee`, et `annulee` depuis `brouillon` ou `confirmee`. `payee` et `annulee` sont définitifs.
- **Lignes :** ajout, changement de quantité et suppression uniquement tant que la facture est en `brouillon`. Une facture garde au moins une ligne.
- **Total :** jamais stocké, recalculé en SQL (`SUM(quantite * prix_unitaire)`) à chaque affichage de la liste ou du détail.
- **Prix :** `ligne_facture.prix_unitaire` est copié depuis `produit.prix_unitaire` côté serveur au moment de l'ajout de la ligne. Seuls les produits `actif = 1` peuvent être ajoutés, et un animal choisi doit appartenir au client de la facture.
- **Droits :** un employé (`veterinaire`, `accueil`) ne voit et ne modifie que les factures dont il est `cree_par`. L'administrateur (gestionnaire) voit toutes les factures et est le seul à pouvoir les annuler. Ces contrôles sont faits dans `FactureController`, côté serveur.
- **Stock :** non géré à ce stade (confirmer ou payer une facture ne modifie pas `produit.quantite_stock`).
