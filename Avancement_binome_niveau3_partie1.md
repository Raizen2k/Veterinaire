# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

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
| Contexte choisi (gargote, papeterie, autre) | Clinique Vétérinaire |
| Nom du projet | Veterinaire |
| Adresse du dépôt Git | https://github.com/Raizen2k/Veterinaire |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** 
La suppression
---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Termine | 14/12/2026 |
| 2 | Vérification de l'adresse e-mail | Terminé | 15-12-2026 |
| 3 | Journal des actions sensibles | Terminé | 15-12-2026 |
| 4 | Historique des changements de statut des commandes | Terminé | 15-12-2026 |
| 5 | Tests de sécurité de la partie 1 | Terminé | 15-12-2026 |
| 6 | Jalon de la partie 1 | Terminé | 15-12-2026 |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 14/12/2026 | ETU 1 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 14/12/2026 | ETU 1 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 14/12/2026 | ETU 1 |
| Page de saisie du nouveau mot de passe | [x] | 14/12/2026 | ETU 1 |
| Jeton à usage unique, invalidé après emploi | [x] | 14/12/2026 | ETU 1 |
| Message identique que le compte existe ou non | [x] | 14/12/2026 | ETU 1 |
| Limite du nombre de demandes par adresse ou par période | [x] | 14/12/2026 | ETU 1 |

**Choix à justifier :**

- Durée : 30 minutes, pour limiter le temps d’utilisation d’un lien compromis.
- Stockage : hash SHA-256 uniquement ; le jeton brut n’est pas conservé en base.
- Envoi : simulé avec `error_log` ; aucun serveur d’e-mail n’est configuré.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

…
Le jeton doit expirer afin d'empêcher son utilisation après une durée déterminée et de réduire les risques liés à un lien compromis.
Il doit être à usage unique pour éviter qu'une personne puisse réutiliser le même lien après avoir changé le mot de passe.
Ces deux mécanismes renforcent la sécurité de la procédure de récupération du compte.
---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 14/12/2026 | ETU 1 |
| Lien de vérification envoyé à l'inscription | [x] | 15/12/2026 | ETU 1 |
| Renvoi possible du lien | [x] | 15/12/2026 | ETU 1 |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 15/12/2026 | ETU 1 |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 15/12/2026 | ETU 1 |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 15/12/2026 | ETU 1 |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

L'accès aux fonctionnalités principales de la clinique est bloqué tant que l'adresse e-mail de l'utilisateur n'est pas vérifiée, quel que soit son rôle (administrateur, vétérinaire ou accueil). L'utilisateur peut toutefois se connecter, consulter la page de vérification, demander le renvoi du lien de confirmation et se déconnecter.

Cette règle permet de s'assurer que chaque utilisateur possède une adresse e-mail valide et qu'il y a effectivement accès, afin de renforcer la sécurité du système et de limiter les comptes non vérifiés.
---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 15-12-2026 | ETU 2 |
| Connexions échouées enregistrées | [X] | 15-12-2026 | ETU 2 |
| Suppressions (logiques et définitives) enregistrées | [x] | 15-12-2026 | ETU 2 |
| Changements de rôle enregistrés | [x] | 15-12-2026 | ETU 2 |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 15-12-2026 | ETU 2 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 15-12-2026 | ETU 2 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 15-12-2026 | ETU 2 |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| Connexion échouée | Détecter les tentatives d’accès suspectes. |
| Suppression logique (client/produit) | Tracer l’archivage d’une donnée métier. |
| Suppression définitive (client/produit) | Tracer une suppression irréversible. |
| Changement de rôle utilisateur | Tracer une modification sensible des droits. |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 15-12-2026 | ETU 2 |
| Enregistrement automatique à chaque changement de statut | [x] | 15-12-2026 | ETU 2 |
| Affichage chronologique dans le détail d'une commande | [x] | 15-12-2026 | ETU 2 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 15-12-2026 | ETU 2 |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| `brouillon` | `confirmee` (si ≥1 ligne), `annulee` | Confirmer : propriétaire/admin ; Annuler : admin |
| `confirmee` | `payee`, `annulee` | Payer : propriétaire/admin ; Annuler : admin |
| `payee` | Aucun (final) | — |
| `annulee` | Aucun (final) | — |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Réussi : le lien expiré est refusé |
| Jeton de réinitialisation déjà utilisé | Refusé | Refuse |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Même message que pour une adresse connue |
| Plusieurs demandes rapprochées | Limite appliquée | Limite applique |
| Accès au journal avec un compte non administrateur | Refus (403) | Refus(403) avec page |
| Changement de statut non autorisé par un utilisateur | Refus | Refus |

**Autres tests réalisés :** …

---

## Étape 6 : Jalon de la partie 1

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : …**
a81b0388f78953c511a8eeace945a8b768dfc598
---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Sécurité | ChatGPT | Compléter les justifications et corriger les incohérences | Comparaison du code et des migrations | Schéma, injection DB, routes et migration audit |
| Factures | ChatGPT | Historique des statuts | Code et PHPStan | Transaction, modèle, affichage |
| Factures | ChatGPT | Corriger les lignes facultatives | Formulaire vérifié | Retrait de `required` |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Le diagnostic initial du bouton produit était incomplet ; vérification des vues et routes nécessaire.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 15-12-2026 | 1h15 | Etape 3 et 4  | attente de binome 1 | sur la facture (remplca commande dans le projet) |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Etape 1,2,5 |
| Membre 2 (ETU 2) | Etape 3,4 |

---

## Bilan de la partie 1

**Points réussis :** 4
**Difficultés principales :** gestion  des token 

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** AuthMiddleWare qui verifie chaque paage de routes

**Points à reprendre avec l'enseignant :** les fichier.twig
