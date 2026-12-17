# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | FANEVA Jedidia |
| ETU 1 (numéro étudiant du membre 1) | 4042 |
| Membre 2 (nom, prénom) | FENOHERILIANTSOA Ny Aina Andréane |
| ETU 2 (numéro étudiant du membre 2) | 4199 |
| Contexte choisi (gargote, papeterie, autre) | Clinique vétérinaire |
| Nom du projet | Veterinaire |
| Adresse du dépôt Git | https://github.com/Raizen2k/Veterinaire |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [x] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :**  il y avait des mise au point à faire sur le mot de passe oublié et la vérification de l'adresse e-mail, mais ils sont maintenant fonctionnels.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | Terminé | 17-12-2026 |
| 2 | Alertes du tableau de bord | À faire | … |
| 3 | Préférences de l'utilisateur | À faire | … |
| 4 | Gestion de la perte de connexion | À faire | … |
| 5 | Contrôle qualité final | À faire | … |
| 6 | Jalon final du niveau 3 et démonstration | À faire | … |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] | 17-12-2026 | ETU 2 |
| Restauration d'un élément | [x] | 17-12-2026 | ETU 2 |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 17-12-2026 | ETU 2 |
| Restauration et suppression définitive écrites dans le journal | [x] | 17-12-2026 | ETU 2 |
| Règle appliquée aux données liées lors d'une restauration | [x] | 17-12-2026 | ETU 2 |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**
Restauration indépendante : restaurer un client ne restaure pas automatiquement ses animaux ni ses factures. Chaque élément conserve son propre état (deleted_at). Justification : cela évite de réafficher des données supprimées séparément ou anciennes par erreur, et limite les effets de bord. La suppression définitive d’un client/produit reste bloquée s’il possède des données liées.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**
Non, pas dans cette version. Les données vétérinaires sont sensibles et une suppression définitive doit rester un choix explicite de l’administrateur, après vérification. Une purge automatique (ex. 30 ou 90 jours) ne sera envisagée que plus tard, après validation du responsable.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 18-12-2026 | ETU 2 |
| Alerte de commandes en retard | [x] | 18-12-2026 | ETU 2 |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 18-12-2026 | ETU 2 |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] | 18-12-2026 | ETU 2 |
| Calcul des alertes réalisé côté base de données | [x] | 18-12-2026 | ETU 2 |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre � chaque produit) : seuil fixe de 5 unit�s (quantite_stock <= 5) pour les produits physiques actifs non supprim�s (type = 'produit', actif = 1, deleted_at IS NULL) ; les prestations sont exclues.
- Crit�re d'une commande en retard : facture non finalis�e (statut brouillon ou confirmee) dont la date de cr�ation d�passe 7 jours (date(date_creation) <= date('now', 'localtime', '-7 days')).

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
SELECT COUNT(*) AS nb
FROM produit
WHERE deleted_at IS NULL
  AND actif = 1
  AND type = 'produit'
  AND quantite_stock <= 5;
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [x] | 17/12/2026 | ETU 1 |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [x] | 17/12/2026 | ETU 1 |
| Activation et désactivation des notifications | [x] | 17/12/2026 | ETU 1 |
| Préférences enregistrées côté serveur | [x] | 17/12/2026 | ETU 1 |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [x] | 17/12/2026 | ETU 1 |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

Les préférences sont stockées côté serveur dans la table user_preferences, avec la langue (fr ou en) et l'état des notifications (0 ou 1). Un modèle UserPreference assure la récupération, la création des valeurs par défaut et la mise à jour des préférences. Le formulaire est intégré à la page Profil.

Les libellés de l'application ne sont pas encore traduits dynamiquement : le choix de la langue est enregistré, mais l'internationalisation des textes principaux reste à implémenter.

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [x] | 17/12/2026 | ETU 1 |
| Saisie du formulaire conservée après l'échec | [x] | 17/12/2026 | ETU1 |
| Bouton pour réessayer | [x] | 17/12/2026 | ETU 1 |
| Détection de l'état en ligne ou hors ligne | [x] | 17/12/2026 | ETU 1 |
| Aucun doublon créé lorsque l'utilisateur réessaie | [x] | 17/12/2026 | ETU 1 |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

La vérification a été réalisée à l'aide des outils de développement du navigateur (DevTools), en simulant une coupure de connexion Internet avec l'option « Hors connexion ».

Le formulaire de création d'un client a été rempli puis soumis hors connexion.

Un message d'erreur indiquant l'indisponibilité du réseau s'est affiché.

Les données saisies dans le formulaire ont été conservées.

Après le rétablissement de la connexion, le bouton « Réessayer » a permis de soumettre à nouveau le formulaire.

La création du client a été effectuée une seule fois, sans doublon.

Résultat : Tous les tests ont été concluants. La gestion de la perte de connexion fonctionne correctement.
…

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Un nouvel essai peut créer un doublon si le serveur a déjà traité la première requête, mais que le navigateur n'a pas reçu sa réponse à cause d'une coupure réseau.
Pour éviter cela, il faut empêcher les soumissions multiples et vérifier si l'opération a déjà été effectuée.
Dans notre application, le bouton « Réessayer » n'est activé qu'après le rétablissement de la connexion et la soumission est protégée contre les doubles clics.
…

---

## Étape 5 : Contrôle qualité final

- [x] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [x] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [x] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [x] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [x] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [ ] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :** L'envoi d'e-mails (réinitialisation de mot de passe, vérification d'adresse) est simulé dans un fichier de log (`app/log/liens-simules.log`) plutôt qu'envoyé via un serveur SMTP réel ; les droits fins sur les clients et factures reposent en partie sur des contrôles dans les contrôleurs en plus du routeur ; enfin, la vérification repose sur PHPStan niveau 8 et des tests manuels/`curl` sans suite PHPUnit automatisée.

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [x] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [x] Vérifier une adresse e-mail à l'inscription
- [x] Changer le statut d'une commande et consulter son historique
- [x] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [x] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [x] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [x] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [x] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit : `6e9d186e1d6a176a5c076de6a6d47c57023b8550`**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Routes | ChatGPT (Codex) | Repérer et réduire les contrôles d’accès répétés | Relecture de `routes.php`, PHPStan | Middleware administrateur réutilisé dans les groupes concernés |
| Fiches client | ChatGPT (Codex) | Ajouter les animaux et factures d’un client | PHPStan ; contrôle des droits sur les factures | Listes ajoutées à la fiche, avec factures limitées selon le rôle |
| Journal d’audit | ChatGPT (Codex) | Corriger l’erreur Twig sur le nom utilisateur | Relecture du modèle et PHPStan | Getter explicite ajouté au modèle `AuditLog` |
| Stock bas | ChatGPT (Codex) | Vérifier l’exclusion des prestations, inactifs et archives | Requête sur la base configurée ; vérification du produit 115 | État vide corrigé dans la liste des produits |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Une première version des routes utilisait `$adminOnly` dans une closure sans le capturer. L’avertissement PHP1412 de l’IDE l’a révélé ; la closure a ensuite été corrigée avec `use ($adminOnly)`.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

Les contrôles d’accès s’exécutent dans l’ordre : on vérifie d’abord la session, puis le rôle. La validation de l’adresse e-mail est une règle distincte, qu’on peut appliquer seulement aux pages qui en ont besoin.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 17-12-2026 | 1h15 | Corbeille et restauration (ETU 2), préférences utilisateur et gestion hors ligne (ETU 1) | Terminer les alertes et le contrôle qualité | Aucun blocage majeur ; e-mails toujours simulés |
| 18-12-2026 | 0h45 | Alertes stock/retard (ETU 2), corrections d’accès, vues client, journal et vérification T4 | Démonstration complète des scénarios encore cochés | Pas de suite PHPUnit automatisée ; traduction dynamique à poursuivre |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 — FANEVA Jedidia (ETU 1) | Préférences utilisateur (langue et notifications), profil et gestion des soumissions hors ligne avec réessai. |
| Membre 2 — FENOHERILIANTSOA Ny Aina Andréane (ETU 2) | Corbeille et restauration, journalisation associée, alertes de stock bas et de factures en retard. |

---

## Bilan final du projet

**Points réussis :** Les fonctions principales sont réunies : authentification et rôles, clients et animaux, produits, factures, tableau de bord, corbeille, journal d’audit et préférences. Les parcours comprennent validation serveur, protections d’accès et retours d’erreur utiles.

**Difficultés principales du projet :** Intégrer les fonctionnalités sans casser les droits ni les données liées, gérer les erreurs réseau et vérifier les filtres métier. L’envoi d’e-mails reste simulé et le choix de langue n’internationalise pas encore tous les libellés.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Les routes associent une URL et une méthode HTTP à un contrôleur. Les formulaires transmettent des données que le serveur doit valider ; les requêtes SQL préparées lisent ou modifient la base, tandis que sessions et middlewares contrôlent l’accès.

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** Nous l’avons utilisée comme aide pour comprendre, corriger et proposer du code. Nous avons appris à confronter ses réponses au code du projet, à l’IDE, à PHPStan et aux vérifications manuelles avant de les retenir.

**Points à reprendre avec l'enseignant :** Comment rendre les préférences de langue réellement visibles dans l’interface, quelles garanties ajouter contre les doubles soumissions hors ligne, et quels parcours critiques automatiser en priorité.
