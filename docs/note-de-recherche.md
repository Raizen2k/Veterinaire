# Note de recherche — application de gestion de clinique vétérinaire

## 1. Objectif et méthode

Cette note rassemble les réponses aux questions techniques du cahier des charges et
les décisions prises pour le projet **Veterinaire**. Elle a été rédigée à partir de
la documentation officielle de PHP, de FlightPHP, de SQLite, de Twig, des *cheat
sheets* OWASP et des recommandations WCAG 2.1. Les sources sont listées à la fin,
avec leur adresse et la date de consultation.

La méthode suivie est simple : partir d'un besoin du projet (connexion, droits,
liste filtrable, suppression, accessibilité), lire la documentation de référence,
tester le comportement dans l'application, puis garder la solution la plus lisible et
la plus sûre pour ce projet.

## 2. Authentification et sessions

### 2.1 Stockage d'un mot de passe

Un mot de passe ne doit jamais être stocké en clair. PHP fournit
`password_hash()` pour produire une empreinte et `password_verify()` pour la
comparer. Dans ce projet, l'inscription et la création de compte utilisent
`password_hash($motDePasse, PASSWORD_DEFAULT)` ; la connexion retrouve l'empreinte
en base puis appelle `password_verify()`.

Le seed contient des empreintes bcrypt de démonstration, jamais les mots de passe
en clair. Une empreinte ne se « déchiffre » pas : pour vérifier un mot de passe, on
recalcule l'empreinte avec le sel contenu dans la chaîne stockée et on compare le
résultat.

### 2.2 Session ou jeton ?

Une **session** conserve l'état côté serveur : le navigateur ne reçoit qu'un
identifiant de session, et la déconnexion peut invalider cet identifiant. Un
**jeton** autonome (par exemple un JWT) contient les informations côté client et
doit être signé ; il est plus difficile à révoquer avant son expiration.

Pour une application de gestion rendue côté serveur avec Twig, la session est le
choix le plus direct : elle permet de stocker l'utilisateur connecté, son rôle, le
jeton CSRF et les messages flash, puis de tout effacer à la déconnexion. Après une
connexion réussie, l'identifiant de session est régénéré pour limiter la fixation de
session.

### 2.3 Authentification et autorisation

- **Authentification** : vérifier l'identité (« qui es-tu ? »). C'est le rôle de
  `AuthMiddleware`, qui redirige vers `/login` si aucun utilisateur n'est en session.
- **Autorisation** : vérifier les droits (« as-tu le droit ? »). C'est le rôle de
  `RoleMiddleware` et des contrôles de propriété dans `FactureController`.

Les droits sont toujours vérifiés **côté serveur**. Masquer un bouton dans Twig
améliore l'interface, mais ne protège rien : une requête POST peut être fabriquée à
la main. Une action interdite renvoie une page **403** explicite, et aucune donnée
n'est modifiée.

## 3. Routes, erreurs et navigation

Une route associe une méthode HTTP (`GET`, `POST`) et une adresse à une action de
contrôleur. Une adresse inconnue ou un identifiant absent doit renvoyer **404**, pas
une page blanche ni une trace technique. Les formulaires utilisent le motif
**Post/Redirect/Get** : après un POST réussi, le serveur redirige vers une page GET,
ce qui évite de renvoyer le formulaire si l'utilisateur rafraîchit la page.

Les paramètres de recherche, de tri, de filtre et de page restent dans l'adresse
(GET). Cela permet de partager un lien, d'utiliser le bouton « retour » du navigateur
et de rafraîchir sans perdre le contexte.

## 4. Validation, CSRF et injection

### 4.1 Validation

La validation HTML (`required`, `type="email"`, `maxlength`) aide l'utilisateur mais
ne remplace pas la validation serveur. Chaque formulaire est revalidé en PHP :
champs obligatoires, longueurs, formats, valeurs autorisées et cohérence avec la base
(par exemple un animal doit appartenir au client de la facture). En cas d'erreur, le
serveur renvoie un statut **422**, réaffiche le formulaire avec les messages près des
champs et conserve la saisie.

### 4.2 CSRF

Le jeton CSRF est un secret aléatoire stocké en session et inséré dans chaque
formulaire. Le serveur compare le jeton reçu avec celui de la session avant toute
action d'écriture. Sans ce contrôle, un site tiers pourrait faire envoyer une
requête au nom de l'utilisateur connecté.

### 4.3 XSS et injection SQL

Twig échappe automatiquement les variables affichées ; le projet évite `|raw` sur
les données utilisateur. Pour la base, les requêtes utilisent des paramètres liés
(`:id`, `:search`) ou ActiveRecord, jamais une concaténation directe de la saisie
dans le SQL. Les noms de colonnes de tri sont choisis dans une **liste blanche**
(`['nom', 'date_creation', 'total', …]`) avant d'être insérés dans `ORDER BY`.

## 5. Listes, tri, recherche et pagination

### 5.1 Pagination côté serveur

Charger toute une table pour n'afficher que dix lignes gaspille de la mémoire et du
temps. La pagination est faite en SQL avec `LIMIT` et `OFFSET` ; le contrôleur
calcule le nombre total de lignes, le nombre de pages et borne la page demandée.

### 5.2 Tri et filtres

Le tri se fait avec `ORDER BY` sur une colonne autorisée. Les filtres (statut, date,
catégorie) deviennent des conditions `WHERE` avec des paramètres liés. Un filtre
absent ou invalide est ignoré, et le tri revient à une valeur par défaut : c'est ce
qui évite les avertissements `Undefined array key` et les erreurs SQL.

### 5.3 Problème N+1

Le problème N+1 apparaît quand on charge une liste (1 requête) puis qu'on interroge
la base pour chaque élément (N requêtes). Ici, les factures sont lues avec des
`JOIN` sur le client, le créateur et les lignes, et le total est agrégé dans la même
requête. Une page de liste ne déclenche donc pas une requête par ligne.

## 6. Totaux, tableau de bord et intégrité

Le total d'une facture n'est pas stocké : il est recalculé avec
`SUM(l.quantite * l.prix_unitaire)`. Il reste donc juste après un ajout, une
modification de quantité ou une suppression de ligne. Le prix unitaire est copié
depuis le produit au moment de l'ajout, côté serveur : une facture conserve le tarif
appliqué même si le prix du catalogue change ensuite.

Le tableau de bord utilise la même source de vérité (les lignes de facture) et
filtre sur les statuts `confirmee` et `payee`. Les paramètres de période sont liés
en SQL (`:date_debut`, `:date_fin`). L'administrateur voit toutes les factures ; les
autres utilisateurs ne voient que celles qu'ils ont créées.

## 7. Suppression logique et données liées

Deux suppressions sont distinguées :

- **Archivage logique** : la ligne reste en base et reçoit une date dans
  `deleted_at`. Les listes, recherches et sélecteurs ignorent les lignes archivées.
- **Suppression définitive** : réservée à l'administrateur, elle efface réellement la
  ligne.

Les clés étrangères protègent l'historique : un client lié à des animaux ou à des
factures, un produit utilisé dans une ligne de facture ou un utilisateur référencé
par une facture ne peuvent pas être supprimés définitivement. Les factures, elles,
suppriment leurs lignes en cascade. Ce choix évite de casser une facture ancienne et
de perdre des informations financières.

## 8. Accessibilité et affichage

Les WCAG 2.1 demandent un contraste minimal de **4,5:1** pour le texte normal
(niveau AA) et une zone tactile d'environ **44 × 44 px**. Le projet utilise un texte
principal très contrasté, un texte secondaire vérifié à **5,07:1** sur blanc et
**4,74:1** sur le fond général, et des messages qui associent une icône et un texte
à la couleur. Les tableaux sont défilables horizontalement sur téléphone plutôt que
de supprimer des colonnes, et les formulaires passent en une seule colonne sur petit
écran.

## 9. Décisions prises dans le projet

| Sujet | Décision | Fichier principal |
|---|---|---|
| Mots de passe | `password_hash()` / `password_verify()`, bcrypt | `app/Controller/AuthController.php`, `database/seeds/seed.sql` |
| Sessions | Session serveur, régénération après connexion | `app/Controller/AuthController.php` |
| Droits | Middleware + contrôles serveur de propriété et de rôle | `app/Middleware/`, `app/Controller/FactureController.php` |
| CSRF | Jeton en session dans chaque formulaire | contrôleurs et vues |
| Validation | Contrôle serveur, statut 422, saisie conservée | contrôleurs `Client`, `Produit`, `Facture`, `Auth`, `Profil` |
| SQL | Requêtes préparées, listes blanches pour le tri | `app/Model/` |
| Pagination | `LIMIT` / `OFFSET` côté serveur | modèles et contrôleurs de liste |
| Suppression | `deleted_at` + suppression définitive protégée | `Client`, `Produit`, migrations |
| Tableau de bord | Agrégation SQL sur les lignes confirmées/payées | `app/Model/Facture.php`, `app/Controller/HomeController.php` |
| Accessibilité | Contraste AA, responsive, focus visible | `public/css/app.css`, `docs/design/CHARTE_GRAPHIQUE.md` |

## 10. Sources consultées

Consultées le **11-12-2026**.

### PHP, sessions et mots de passe

- PHP — `password_hash` : <https://www.php.net/manual/fr/function.password-hash.php>
- PHP — `password_verify` : <https://www.php.net/manual/fr/function.password-verify.php>
- OWASP — Password Storage Cheat Sheet : <https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html>
- OWASP — Session Management Cheat Sheet : <https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html>

### Autorisation, validation et sécurité web

- OWASP — Authorization Cheat Sheet : <https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html>
- OWASP — Cross-Site Request Forgery Prevention Cheat Sheet : <https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html>
- OWASP — Input Validation Cheat Sheet : <https://cheatsheetseries.owasp.org/cheatsheets/Input_Validation_Cheat_Sheet.html>
- OWASP — SQL Injection Prevention Cheat Sheet : <https://cheatsheetseries.owasp.org/cheatsheets/SQL_Injection_Prevention_Cheat_Sheet.html>
- CNIL — Guide de la sécurité des données personnelles : <https://www.cnil.fr/fr/principes-cles/guide-de-la-securite-des-donnees-personnelles>

### HTTP, routage et framework

- MDN — 404 Not Found : <https://developer.mozilla.org/fr/docs/Web/HTTP/Status/404>
- MDN — Redirections HTTP : <https://developer.mozilla.org/fr/docs/Web/HTTP/Redirections>
- FlightPHP — Routing : <https://docs.flightphp.com/en/v3/learn/routing>
- FlightPHP — Dependency Injection Container : <https://docs.flightphp.com/en/v3/learn/dependency-injection-container>
- Twig — API et échappement automatique : <https://twig.symfony.com/doc/3.x/api.html>

### Base de données

- SQLite — `SELECT` (dont `LIMIT`, `OFFSET`, `ORDER BY`) : <https://www.sqlite.org/lang_select.html>
- SQLite — Foreign Keys : <https://www.sqlite.org/foreignkeys.html>

### Accessibilité

- W3C — WCAG 2.1, contraste minimal (1.4.3) : <https://www.w3.org/WAI/WCAG21/Understanding/contrast-minimum.html>
- W3C — WCAG 2.1, taille des cibles (2.5.5) : <https://www.w3.org/WAI/WCAG21/Understanding/target-size.html>

## 11. Limites et questions ouvertes

- L'inscription publique n'est pas ouverte : les comptes sont créés par un
  administrateur. Une ouverture publique demanderait une vérification d'adresse
  e-mail et une limitation des tentatives.
- Il n'y a pas encore de tests automatisés ; PHPStan et le scénario de démonstration
  servent de contrôle.
- La gestion du stock n'est pas encore reliée aux confirmations de facture.
- Les données de démonstration ne doivent pas être utilisées telles quelles en
  production : les comptes et les mots de passe doivent être remplacés.
