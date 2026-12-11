# Charte graphique — Serein

## Concept

**Serein** est l'identité visuelle de l'espace de gestion de la clinique : un environnement calme et humain, avec une base végétale et des accents chauds. Les illustrations restent discrètes afin que les dossiers et les formulaires demeurent prioritaires. La typographie et les composants utilisent le système de polices et les styles partagés de `public/css/app.css`.

Le logo est une empreinte de patte stylisée, dessinée en SVG dans l'en-tête (`app/views/layout.twig`). Elle est accompagnée du nom « Clinique vétérinaire » et du sous-titre « Soins & gestion ». Le symbole reste monochrome (couleur du texte de marque) et ne dépend d'aucune image distante.

## Couleurs

| Rôle | Variable CSS | HEX | Utilisation |
|---|---|---:|---|
| Fond général | `--color-canvas` | `#F5F8F5` | Arrière-plan de l'application |
| Surface | `--color-surface` | `#FFFFFF` | Cartes, champs et zones de contenu |
| Surface douce | `--color-surface-soft` | `#EDF4F0` | En-têtes de tableaux, surfaces secondaires |
| Menthe claire | `--color-surface-mint` | `#E2F1EB` | Panneaux et illustrations |
| Texte principal | `--color-text` | `#183330` | Titres et contenu |
| Texte secondaire | `--color-text-muted` | `#5D736E` | Aides, dates et métadonnées |
| Pétrole principal | `--color-primary` | `#21786D` | Actions principales et liens |
| Pétrole profond | `--color-primary-strong` | `#175C54` | Survol et emphase |
| Pétrole clair | `--color-primary-soft` | `#DCEFE9` | Icônes, repères et surfaces d'accent |
| Corail | `--color-accent` | `#D27B59` | Détail décoratif et repères |
| Corail doux | `--color-accent-soft` | `#F9EBE4` | Surface d'accent secondaire |
| Bordure | `--color-border` | `#DCE7E1` | Séparation des composants |

### États

| État | Texte | Surface |
|---|---:|---:|
| Succès | `--color-success: #24744D` | `--color-success-soft: #E6F4EB` |
| Erreur | `--color-danger: #AD4147` | `--color-danger-soft: #FBEEEC` |
| Avertissement | `--color-warning: #946114` | `--color-warning-soft: #FBF2DF` |
| Information | `--color-info: #326D88` | `--color-info-soft: #E8F2F7` |

Les couleurs d'état sont appliquées aux composants `.alert--success`, `.alert--error`, `.alert--warning`, `.alert--info` et aux variantes de `.badge`. Elles ne signifient pas qu'un résultat métier a eu lieu : le template ne les affiche que lorsqu'une donnée réelle lui est fournie.

### Contraste vérifié

Les rapports sont calculés avec la formule de luminance relative des WCAG 2.1
(critère 1.4.3, niveau AA : **4,5:1** pour le texte normal) et vérifiés le
11-12-2026 sur les couleurs finales du fichier `public/css/app.css`.

| Combinaison | Rapport mesuré | Conclusion |
|---|---:|---|
| Texte principal `#183330` sur surface `#FFFFFF` | **13,50:1** | Conforme AA |
| Texte principal `#183330` sur fond `#F5F8F5` | **12,62:1** | Conforme AA |
| Texte secondaire `#5D736E` sur surface `#FFFFFF` | **5,07:1** | Conforme AA |
| Texte secondaire `#5D736E` sur fond `#F5F8F5` | **4,74:1** | Conforme AA |
| Texte secondaire `#5D736E` sur surface douce `#EDF4F0` | **4,54:1** | Conforme AA |
| Action `#21786D` sur surface `#FFFFFF` | **5,29:1** | Conforme AA |
| Texte blanc sur action `#21786D` | **5,29:1** | Conforme AA |
| Succès `#24744D` sur `#E6F4EB` | **5,03:1** | Conforme AA |
| Erreur `#AD4147` sur `#FBEEEC` | **5,12:1** | Conforme AA |
| Avertissement `#946114` sur `#FBF2DF` | **4,74:1** | Conforme AA |
| Information `#326D88` sur `#E8F2F7` | **5,02:1** | Conforme AA |

## Typographie

- Famille : `Inter`, puis `ui-sans-serif`, `system-ui`, `-apple-system`, `BlinkMacSystemFont`, `Segoe UI`, sans-serif. Aucune police distante n'est chargée.
- Graisses : 400 pour le texte courant, 600–650 pour labels et actions, 700–750 pour titres et repères.
- Interlignage courant : `1.55`; titres : `1.2`.
- Titres : `h1` 28 px (`1.75rem`), `h2` 22 px (`1.375rem`), `h3` 18 px (`1.125rem`). Le titre d'accueil utilise une taille fluide de 32 à 48 px.
- Texte courant : 16 px (`1rem`); secondaire : 14 px (`0.875rem`); repère : 12 px (`0.75rem`).

## Espacements et dimensions

Échelle partagée : `--space-1` 4 px, `--space-2` 8 px, `--space-3` 12 px, `--space-4` 16 px, `--space-5` 20 px, `--space-6` 24 px, `--space-8` 32 px, `--space-10` 40 px, `--space-12` 48 px et `--space-16` 64 px.

- Contenu centré : largeur maximale `--content-width: 76rem` (1216 px).
- En-tête : hauteur minimale `--header-height: 4.75rem` (76 px).
- Champs et boutons : hauteur minimale de 46 à 48 px.
- Formulaires : deux colonnes lorsque la largeur le permet, une colonne sur téléphone.

## Bordures et ombres

- Rayons : `--radius-sm: 8px`, `--radius-md: 14px`, `--radius-lg: 20px`, `--radius-xl: 28px`, pilule `--radius-pill: 999px`.
- Bordures fines de 1 px, ton `#DCE7E1`; les états de focus ajoutent une bordure pétrole et un halo de 3 px.
- Cartes : `0 8px 24px rgb(24 67 57 / 6%)`.
- Surfaces élevées : `0 16px 40px rgb(24 67 57 / 12%)`.

## Composants

- **Navigation** : bandeau blanc, logo-patte, liens en pastilles, retour à la ligne sur petits écrans.
- **Boutons** : `.btn` avec variantes `--primary`, `--secondary`, `--danger`, `--ghost` et `--sm`; états hover, focus visible et disabled.
- **Formulaires** : `.form-group`, `.form-field`, `.auth-field`, `.form-grid`, `.form-stack` et `.form-actions`; labels visibles, champs blancs et focus pétrole.
- **Alertes** : `.alert` avec variantes de statut; les anciens `.error-messages[role="alert"]` conservent leur contenu et prennent le style d'erreur.
- **Badges** : `.badge` avec variantes `--success`, `--warning`, `--danger` et `--info`; compteur `.count-badge`.
- **Cartes** : `.card`, `.card--soft` et en-tête `.card__header`.
- **Tableaux** : `.table-scroll` rend les tableaux défilables horizontalement; `.data-table` différencie l'en-tête, les lignes et le survol.
- **États vides** : `.empty-state` avec icône, explication et action uniquement si l'action existe dans l'application.
- **Détails** : `.data-list` pour les couples libellé/valeur.
- **Modales** : `.modal-backdrop` et `.modal` fournissent les styles partagés; aucun flux modal métier n'est ajouté par cette refonte.
- **Chargement** : `.spinner` et `.submit-status` sont utilisés par `public/js/app.js` sur les formulaires explicitement marqués `data-submit-feedback`.

## Responsive et accessibilité

- Au-dessus de 900 px : contenu large et formulaires/grilles en colonnes.
- Jusqu'à 900 px : navigation et en-tête peuvent s'enrouler; le contenu garde des marges réduites.
- Jusqu'à 680 px : navigation verticale, formulaires et fiches en une colonne, cartes et espacements resserrés.
- Les tableaux restent lisibles par défilement horizontal plutôt que de supprimer des colonnes.
- Les liens, champs et boutons disposent d'un focus visible; les icônes décoratives sont masquées aux lecteurs d'écran.
- `prefers-reduced-motion: reduce` désactive les mouvements non essentiels.

## Périmètre des retours métier

Les vues existantes reçoivent des erreurs de validation (`errors`), une erreur de suppression (`error`) et un message 404 (`message`); ces contenus sont affichés dans les composants d'alerte. Les contrôleurs actuels redirigent après les créations/modifications/suppressions sans transmettre de message de succès. Les erreurs de connexion et d'accès refusé sont renvoyées directement par `halt()` et ne sont pas rendues par Twig. La refonte n'invente donc pas de notifications de succès, d'échec de connexion ou de rôle.

Les écrans animaux et consultations sont représentés dans la planche de référence comme propositions visuelles uniquement : aucune route, vue ou fonctionnalité de ces modules n'existe dans le code actuel.
