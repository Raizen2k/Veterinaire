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
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [ ] | … | … |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [ ] | … | … |
| Activation et désactivation des notifications | [ ] | … | … |
| Préférences enregistrées côté serveur | [ ] | … | … |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [ ] | … | … |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

…

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [ ] | … | … |
| Saisie du formulaire conservée après l'échec | [ ] | … | … |
| Bouton pour réessayer | [ ] | … | … |
| Détection de l'état en ligne ou hors ligne | [ ] | … | … |
| Aucun doublon créé lorsque l'utilisateur réessaie | [ ] | … | … |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

…

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

…

---

## Étape 5 : Contrôle qualité final

- [ ] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [ ] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [ ] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [ ] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [ ] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :** …

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [ ] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [ ] Vérifier une adresse e-mail à l'inscription
- [ ] Changer le statut d'une commande et consulter son historique
- [ ] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [ ] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [ ] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [ ] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [ ] Simuler une perte de connexion pendant un envoi de formulaire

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
| … | … | … | … | … |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | … |

---

## Bilan final du projet

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** …

**Points à reprendre avec l'enseignant :** …
