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
| Inscription, connexion, déconnexion et mots de passe hachés | Partiel | La connexion vérifie le hachage, l’inscription le crée et la déconnexion vide la session. Mais l’inscription est réservée aux administrateurs, et aucun formulaire ne permet de se connecter avec un compte créé depuis `/utilisateurs/nouveau`. |
| Rôles et protection des routes | À corriger | Les routes clients et utilisateurs exigent le rôle `administrateur`, malgré le commentaire indiquant que tous les utilisateurs connectés peuvent accéder aux clients. De plus, `RoleMiddleware` affiche une page 403 sans arrêter explicitement la chaîne de middleware. |
| Clients : liste, détail, création, modification, suppression avec confirmation | Présent dans le code | Les routes, actions et vues existent; la suppression utilise POST et demande une confirmation côté navigateur. Les contrôles serveur semblent présents pour les champs obligatoires et le courriel. À confirmer par exécution. |
| Recréation SQLite depuis `schema.sql` et `seed.sql` | Non conforme aux noms demandés | Ces fichiers n’existent pas. Le schéma est une migration Runway dans `migrations/…sql`; les exemples sont dans `database/seeds/donnees_exemple.sql`. Le README décrit la migration, mais pas une recréation depuis les fichiers demandés. |
| README pour lancer le projet | Partiel | Il indique `composer install`, la configuration, les migrations et `composer start`. En revanche, il ne précise pas que `/clients` est protégé et exige une connexion; le guide détaillé indique aussi d’importer séparément les données de démonstration. |

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | 10-12-2026 |
| 2 | Commandes et lignes de commande | Terminé | 11-12-2026 |
| 3 | Tri, recherche et filtres | À faire | … |
| 4 | Formulaires complets | À faire | … |
| 5 | Suppression logique et suppression définitive | À faire | … |
| 6 | Tableau de bord | À faire | … |
| 7 | Profil et paramètres | À faire | … |
| 8 | Navigation et retours à l'utilisateur | À faire | … |
| 9 | Design finalisé | À faire | … |
| 10 | Jalon final et démonstration | À faire | … |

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
Les contrôles PHP passent. Le profil n’accepte que le nom d’utilisateur et l’adresse e-mail ; les champs role et role_id sont ignorés. Le changement de mot de passe exige la vérification de l’ancien mot de passe. PHPStan n’a pas pu terminer car il a échoué à ouvrir son serveur local.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [ ] Fil d'Ariane sur les écrans de détail et de formulaire
- [ ] Retour arrière et rafraîchissement sans perte de contexte
- [ ] Message de succès et d'erreur après chaque action
- [ ] Indicateur de chargement ou retour visuel après une action
- [ ] État « liste vide » avec consigne
- [ ] Aucune trace technique affichée à l'utilisateur
- [ ] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** …

---

## Étape 9 : Design finalisé

- [ ] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [ ] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [ ] Contraste du texte vérifié avec un outil (valeur mesurée : …)
- [ ] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

…

---

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Maquettes et charte ajoutées au dépôt
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [ ] S'inscrire, puis se connecter
- [ ] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [ ] Créer une commande de deux lignes pour ce client
- [ ] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [ ] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [ ] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [ ] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [ ] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| … | … | … | … | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 10-12-2026 | 2h | Implémentation pour les produits | Etape 2 a 10 | aucune |
| 10-12-2026 | 2h | ... | ... | ... |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | … |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
