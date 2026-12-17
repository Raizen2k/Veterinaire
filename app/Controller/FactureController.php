<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Animal;
use App\Model\Client;
use App\Model\Facture;
use App\Model\HistoriqueStatutFacture;
use App\Model\LigneFacture;
use App\Model\Produit;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

/**
 * Factures (« commandes ») et leurs lignes.
 *
 * Droits (vérifiés ICI, côté serveur, pas seulement en masquant des boutons) :
 *  - toute personne connectée peut créer une facture ;
 *  - un employé (veterinaire, accueil) ne voit et ne modifie que SES factures ;
 *  - l'administrateur (gestionnaire) voit tout, et seul lui peut annuler.
 */
class FactureController
{
    private const FACTURES_PAR_PAGE = 10;
    private const MAX_LIGNES = 50;
    private const MAX_QUANTITE = 9999;
    private const ROLE_GESTIONNAIRE = 'administrateur';

    private Engine $app;
    private SimplePdo $db;
    private Session $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }

    // ------------------------------------------------------------------
    // Liste et détail
    // ------------------------------------------------------------------

    public function liste(): void
    {
        $modele = new Facture($this->db);
        $filtre = $this->estGestionnaire() ? null : $this->utilisateurId();
        $query = $this->app->request()->query->getData();
        $search = mb_substr(trim((string) ($query['search'] ?? '')), 0, 100);

        $statutParam = (string) ($query['statut'] ?? '');
        $statut = in_array(
            $statutParam,
            [Facture::BROUILLON, Facture::CONFIRMEE, Facture::PAYEE, Facture::ANNULEE],
            true
        ) ? $statutParam : null;

        $dateFrom = (string) ($query['date_from'] ?? '');
        $dateFrom = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) === 1 ? $dateFrom : null;
        $dateTo = (string) ($query['date_to'] ?? '');
        $dateTo = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo) === 1 ? $dateTo : null;
        $retard = (string) ($query['retard'] ?? '') === '1' ? '1' : null;

        $sortAllowed = ['id', 'date_creation', 'client', 'total', 'statut'];
        $sortParam = (string) ($query['sort'] ?? 'date_creation');
        $sort = in_array($sortParam, $sortAllowed, true) ? $sortParam : 'date_creation';
        $dir = strtolower((string) ($query['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';

        $filters = [
            'search' => $search,
            'statut' => $statut,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'retard' => $retard,
            'sort' => $sort,
            'dir' => $dir,
        ];

        $total = $modele->countFacturesFiltres($filters, $filtre);
        $totalPages = max(1, (int) ceil($total / self::FACTURES_PAR_PAGE));

        $page = filter_var(
            $query['page'] ?? 1,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $pageCourante = max(1, min(is_int($page) ? $page : 1, $totalPages));
        $offset = ($pageCourante - 1) * self::FACTURES_PAR_PAGE;
        $factures = $modele->searchFactures($filters, self::FACTURES_PAR_PAGE, $offset, $filtre);

        $queryParams = [
            'search' => $search,
            'statut' => $statut,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'retard' => $retard,
        ];
        $queryString = http_build_query(array_filter(
            $queryParams,
            static fn ($value) => $value !== null && $value !== ''
        ));

        $this->app->render('factures/liste', [
            'factures' => $factures,
            'totalFactures' => $total,
            'currentPage' => $pageCourante,
            'totalPages' => $totalPages,
            'previousPage' => $pageCourante - 1,
            'nextPage' => $pageCourante + 1,
            'voitTout' => $this->estGestionnaire(),
            'flash' => $this->prendreFlash(),
            'returnUrl' => $this->returnUrl(),
            'search' => $search,
            'statut' => $statut,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'retard' => $retard,
            'sort' => $sort,
            'dir' => $dir,
            'queryString' => $queryString,
            'returnQuery' => http_build_query([
                'search' => $search,
                'statut' => $statut,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'retard' => $retard,
                'sort' => $sort,
                'dir' => strtolower($dir),
                'page' => $pageCourante,
            ]),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function detail($id): void
    {
        $facture = $this->chargerFactureAutorisee((int) $id);
        if ($facture === null) {
            return;
        }

        $this->afficherDetail($facture, [], 200);
    }

    // ------------------------------------------------------------------
    // Création (une facture + plusieurs lignes)
    // ------------------------------------------------------------------

    public function nouveauForm(): void
    {
        $returnQuery = $this->validatedReturnQueryString();
        $this->afficherFormulaireCreation(['client_id' => '', 'notes' => '', 'lignes' => []], [], 200, $returnQuery);
    }

    public function creer(): void
    {
        $returnQuery = $this->validatedReturnQueryString();
        if (!$this->csrfValide()) {
            $this->refuserCsrf();
            return;
        }

        $donnees = $this->app->request()->data->getData();
        $clientId = filter_var($donnees['client_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $notes = trim((string) ($donnees['notes'] ?? ''));
        $lignesBrutes = is_array($donnees['lignes'] ?? null) ? array_values($donnees['lignes']) : [];

        $errors = [];
        $client = is_int($clientId) ? (new Client($this->db))->getClientById($clientId) : null;
        if ($client === null) {
            $errors[] = 'Choisissez un client valide.';
        }

        $lignes = [];
        $numero = 0;
        foreach ($lignesBrutes as $brute) {
            if (!is_array($brute)) {
                continue;
            }
            $numero++;
            // Ligne laissée vide : ignorée
            if (trim((string) ($brute['produit_id'] ?? '')) === '') {
                continue;
            }
            $resultat = $this->validerLigne($brute, $client !== null ? (int) $client->id : null, $numero);
            if ($resultat['error'] !== null) {
                $errors[] = $resultat['error'];
            } elseif ($resultat['ligne'] !== null) {
                $lignes[] = $resultat['ligne'];
            }
        }

        if ($lignes === [] && $errors === []) {
            $errors[] = 'Ajoutez au moins une ligne à la facture.';
        }
        if (count($lignes) > self::MAX_LIGNES) {
            $errors[] = 'Une facture ne peut pas dépasser ' . self::MAX_LIGNES . ' lignes.';
        }
        if (mb_strlen($notes) > 500) {
            $errors[] = 'Les notes ne doivent pas dépasser 500 caractères.';
        }

        if ($errors !== [] || $client === null) {
            $this->afficherFormulaireCreation([
                'client_id' => (string) ($donnees['client_id'] ?? ''),
                'notes' => $notes,
                'lignes' => $lignesBrutes,
            ], $errors, 422, $returnQuery);
            return;
        }

        $creePar = $this->utilisateurId();
        $factureId = $this->db->transaction(function () use ($client, $creePar, $notes, $lignes): int {
            $factureModel = new Facture($this->db);
            $id = $factureModel->createFacture((int) $client->id, $creePar, $notes !== '' ? $notes : null);
            $ligneModel = new LigneFacture($this->db);
            foreach ($lignes as $ligne) {
                $ligneModel->addLigne($id, $ligne['produit_id'], $ligne['animal_id'], $ligne['quantite'], $ligne['prix_unitaire']);
            }

            return $id;
        });

        $this->flash('success', 'Facture n° ' . $factureId . ' créée en brouillon.');
        $this->app->redirect('/factures/' . $factureId . ($returnQuery !== '' ? '?' . $returnQuery : ''));
    }

    // ------------------------------------------------------------------
    // Modification des lignes (uniquement tant que la facture est en brouillon)
    // ------------------------------------------------------------------

    /**
     * @param string|int $id
     */
    public function ajouterLigne($id): void
    {
        $facture = $this->factureModifiablePourPost((int) $id);
        if ($facture === null) {
            return;
        }

        $donnees = $this->app->request()->data->getData();
        $resultat = $this->validerLigne($donnees, (int) $facture->client_id, 1, false);

        if ($resultat['error'] !== null || $resultat['ligne'] === null) {
            $this->flash('error', $resultat['error'] ?? 'Ligne invalide.');
        } elseif ((new LigneFacture($this->db))->countLignes((int) $facture->id) >= self::MAX_LIGNES) {
            $this->flash('error', 'Une facture ne peut pas dépasser ' . self::MAX_LIGNES . ' lignes.');
        } else {
            $l = $resultat['ligne'];
            (new LigneFacture($this->db))->addLigne((int) $facture->id, $l['produit_id'], $l['animal_id'], $l['quantite'], $l['prix_unitaire']);
            $this->flash('success', 'Ligne ajoutée. Le total a été recalculé.');
        }

        $this->app->redirect($this->detailUrl((int) $facture->id));
    }

    /**
     * @param string|int $id
     * @param string|int $ligneId
     */
    public function modifierLigne($id, $ligneId): void
    {
        $facture = $this->factureModifiablePourPost((int) $id);
        if ($facture === null) {
            return;
        }

        $quantite = filter_var(
            $this->app->request()->data->quantite ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => self::MAX_QUANTITE]]
        );

        if (!is_int($quantite)) {
            $this->flash('error', 'La quantité doit être un entier entre 1 et ' . self::MAX_QUANTITE . '.');
        } elseif (!(new LigneFacture($this->db))->updateQuantite((int) $facture->id, (int) $ligneId, $quantite)) {
            $this->flash('error', 'Ligne introuvable sur cette facture.');
        } else {
            $this->flash('success', 'Quantité modifiée. Le total a été recalculé.');
        }

        $this->app->redirect($this->detailUrl((int) $facture->id));
    }

    /**
     * @param string|int $id
     * @param string|int $ligneId
     */
    public function supprimerLigne($id, $ligneId): void
    {
        $facture = $this->factureModifiablePourPost((int) $id);
        if ($facture === null) {
            return;
        }

        $ligneModel = new LigneFacture($this->db);
        if ($ligneModel->countLignes((int) $facture->id) <= 1) {
            $this->flash('error', 'Une facture doit garder au moins une ligne. Ajoutez-en une autre avant de supprimer celle-ci, ou faites annuler la facture.');
        } elseif (!$ligneModel->deleteLigne((int) $facture->id, (int) $ligneId)) {
            $this->flash('error', 'Ligne introuvable sur cette facture.');
        } else {
            $this->flash('success', 'Ligne supprimée. Le total a été recalculé.');
        }

        $this->app->redirect($this->detailUrl((int) $facture->id));
    }

    // ------------------------------------------------------------------
    // Changements de statut
    // ------------------------------------------------------------------

    /**
     * @param string|int $id
     */
    public function confirmer($id): void
    {
        $this->changerStatut((int) $id, Facture::CONFIRMEE, false, 'Facture confirmée : ses lignes ne sont plus modifiables.');
    }

    /**
     * @param string|int $id
     */
    public function payer($id): void
    {
        $this->changerStatut((int) $id, Facture::PAYEE, false, 'Facture marquée comme payée.');
    }

    /**
     * @param string|int $id
     */
    public function annuler($id): void
    {
        $this->changerStatut((int) $id, Facture::ANNULEE, true, 'Facture annulée.');
    }

    // ------------------------------------------------------------------
    // Outils privés
    // ------------------------------------------------------------------

    private function changerStatut(int $id, string $cible, bool $reserveAuGestionnaire, string $messageSucces): void
    {
        if (!$this->csrfValide()) {
            $this->refuserCsrf();
            return;
        }

        $facture = $this->chargerFactureAutorisee($id);
        if ($facture === null) {
            return;
        }

        // Défense en profondeur : même si le middleware de rôle était oublié sur la route
        if ($reserveAuGestionnaire && !$this->estGestionnaire()) {
            $this->refuser();
            return;
        }

        if (!Facture::peutChangerVers($facture->statut, $cible)) {
            $this->flash('error', 'Ce changement de statut n\'est pas possible depuis l\'état actuel de la facture.');
        } elseif ($cible === Facture::CONFIRMEE && (int) $facture->nb_lignes < 1) {
            $this->flash('error', 'Impossible de confirmer une facture sans ligne.');
        } else {
            $ancienStatut = (string) $facture->statut;
            try {
                $this->db->transaction(function () use ($id, $cible, $ancienStatut): void {
                    $modifiee = (new Facture($this->db))->changerStatut($id, $cible);
                    if (!$modifiee) {
                        throw new \RuntimeException('La facture à modifier est introuvable.');
                    }

                    (new HistoriqueStatutFacture($this->db))->enregistrer(
                        $id,
                        $ancienStatut,
                        $cible,
                        $this->utilisateurId()
                    );
                });
                $this->flash('success', $messageSucces);
            } catch (\Throwable $exception) {
                $this->flash('error', 'Le changement de statut n’a pas pu être enregistré.');
            }
        }

        $this->app->redirect($this->detailUrl($id));
    }

    /**
     * Charge la facture si elle existe ET si l'utilisateur a le droit d'y toucher.
     * Sinon rend une page 404 ou 403 et retourne null.
     */
    private function chargerFactureAutorisee(int $id): ?Facture
    {
        $facture = (new Facture($this->db))->getFactureAvecTotalById($id);

        if ($facture === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404', ['message' => 'Facture introuvable']);
            return null;
        }

        if (!$this->peutAgirSur($facture)) {
            $this->refuser();
            return null;
        }

        return $facture;
    }

    /**
     * Pour les POST qui modifient les lignes : CSRF + droits + facture encore en brouillon.
     */
    private function factureModifiablePourPost(int $id): ?Facture
    {
        if (!$this->csrfValide()) {
            $this->refuserCsrf();
            return null;
        }

        $facture = $this->chargerFactureAutorisee($id);
        if ($facture === null) {
            return null;
        }

        if ($facture->statut !== Facture::BROUILLON) {
            $this->flash('error', 'Les lignes ne sont modifiables que tant que la facture est en brouillon.');
            $this->app->redirect($this->detailUrl($id));
            return null;
        }

        return $facture;
    }

    /**
     * @param array<string, mixed> $brute champs bruts du formulaire
     * @return array{ligne: array{produit_id: int, animal_id: int|null, quantite: int, prix_unitaire: float}|null, error: string|null}
     */
    private function validerLigne(array $brute, ?int $clientId, int $numero, bool $prefixe = true): array
    {
        $etiquette = $prefixe ? 'Ligne ' . $numero . ' : ' : '';

        $produitId = filter_var($brute['produit_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $produit = is_int($produitId) ? (new Produit($this->db))->getProduitById($produitId) : null;
        if ($produit === null || (int) $produit->actif !== 1) {
            return ['ligne' => null, 'error' => $etiquette . 'choisissez un produit ou une prestation disponible.'];
        }

        $quantite = filter_var(
            $brute['quantite'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => self::MAX_QUANTITE]]
        );
        if (!is_int($quantite)) {
            return ['ligne' => null, 'error' => $etiquette . 'la quantité doit être un entier entre 1 et ' . self::MAX_QUANTITE . '.'];
        }

        $animalId = null;
        $animalBrut = trim((string) ($brute['animal_id'] ?? ''));
        if ($animalBrut !== '') {
            $animalValide = filter_var($animalBrut, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (
                !is_int($animalValide)
                || $clientId === null
                || !(new Animal($this->db))->appartientAuClient($animalValide, $clientId)
            ) {
                return ['ligne' => null, 'error' => $etiquette . 'l\'animal choisi n\'appartient pas à ce client.'];
            }
            $animalId = $animalValide;
        }

        return [
            'ligne' => [
                'produit_id' => (int) $produit->id,
                'animal_id' => $animalId,
                'quantite' => $quantite,
                // Le prix vient TOUJOURS de la base, jamais du formulaire
                'prix_unitaire' => (float) $produit->prix_unitaire,
            ],
            'error' => null,
        ];
    }

    /**
     * @param array<string, mixed> $old
     * @param array<int, string> $errors
     */
    private function afficherFormulaireCreation(array $old, array $errors, int $statut, string $returnQuery = ''): void
    {
        $this->app->response()->status($statut);
        $this->app->render('factures/nouveau', [
            'clients' => (new Client($this->db))->getAllClients(),
            'produits' => (new Produit($this->db))->getProduitsActifs(),
            'animaux' => (new Animal($this->db))->getAnimauxAvecProprietaire(),
            'old' => $old,
            'errors' => $errors,
            'flash' => $this->prendreFlash(),
            'csrf_token' => $this->session->get('csrf_token'),
            'returnQuery' => $returnQuery,
        ]);
    }

    /**
     * @param array<int, string> $errors
     */
    private function afficherDetail(Facture $facture, array $errors, int $statut): void
    {
        $modifiable = $facture->statut === Facture::BROUILLON && $this->peutAgirSur($facture);

        $this->app->response()->status($statut);
        $this->app->render('factures/detail', [
            'facture' => $facture,
            'lignes' => (new LigneFacture($this->db))->getLignesDeFacture((int) $facture->id),
            'historique_statuts' => (new HistoriqueStatutFacture($this->db))->getParFacture((int) $facture->id),
            'peutModifierLignes' => $modifiable,
            'produits' => $modifiable ? (new Produit($this->db))->getProduitsActifs() : [],
            'animauxClient' => $modifiable ? (new Animal($this->db))->getAnimauxDuClient((int) $facture->client_id) : [],
            'peutConfirmer' => $this->peutAgirSur($facture) && Facture::peutChangerVers($facture->statut, Facture::CONFIRMEE),
            'peutPayer' => $this->peutAgirSur($facture) && Facture::peutChangerVers($facture->statut, Facture::PAYEE),
            'peutAnnuler' => $this->estGestionnaire() && Facture::peutChangerVers($facture->statut, Facture::ANNULEE),
            'errors' => $errors,
            'flash' => $this->prendreFlash(),
            'returnUrl' => $this->returnUrl(),
            'returnQuery' => $this->validatedReturnQueryString(),
        ]);
    }

    private function utilisateurId(): int
    {
        return (int) $this->session->get('user_id');
    }

    private function estGestionnaire(): bool
    {
        return $this->session->get('user_role') === self::ROLE_GESTIONNAIRE;
    }

    /**
     * Règle de propriété : gestionnaire = toutes les factures, employé = les siennes.
     */
    private function peutAgirSur(Facture $facture): bool
    {
        return $this->estGestionnaire() || (int) $facture->cree_par === $this->utilisateurId();
    }

    private function refuser(): void
    {
        $this->app->response()->status(403);
        $this->app->render('errors/403', ['return_url' => '/factures']);
    }

    private function refuserCsrf(): void
    {
        $this->app->halt(403, 'Jeton CSRF invalide. Rechargez la page et réessayez.');
    }

    private function csrfValide(): bool
    {
        $soumis = $this->app->request()->data['csrf_token'] ?? null;
        $attendu = $this->session->get('csrf_token');

        return is_string($soumis) && is_string($attendu) && hash_equals($attendu, $soumis);
    }

    private function flash(string $type, string $message): void
    {
        $this->session->set('flash_facture', ['type' => $type, 'message' => $message]);
        $this->session->set('global_flash', ['type' => $type, 'message' => $message]);
    }

    /**
     * @return array{type: string, message: string}|null
     */
    private function prendreFlash(): ?array
    {
        $flash = $this->session->get('flash_facture');
        $this->session->delete('flash_facture');

        if (is_array($flash) && isset($flash['type'], $flash['message'])) {
            return ['type' => (string) $flash['type'], 'message' => (string) $flash['message']];
        }

        return null;
    }

    private function returnUrl(): string
    {
        $query = $this->validatedReturnQuery();
        return '/factures' . ($query !== [] ? '?' . http_build_query($query) : '');
    }

    private function returnQuery(): string
    {
        return $this->validatedReturnQueryString();
    }

    /** @return array<string, int|string> */
    private function validatedReturnQuery(): array
    {
        $query = $this->app->request()->query->getData();
        $search = mb_substr(trim((string) ($query['search'] ?? '')), 0, 100);
        $statut = in_array(($query['statut'] ?? null), [Facture::BROUILLON, Facture::CONFIRMEE, Facture::PAYEE, Facture::ANNULEE], true)
            ? (string) $query['statut']
            : '';
        $dateFrom = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($query['date_from'] ?? '')) === 1 ? (string) $query['date_from'] : '';
        $dateTo = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($query['date_to'] ?? '')) === 1 ? (string) $query['date_to'] : '';
        $sort = in_array((string) ($query['sort'] ?? 'date_creation'), ['id', 'date_creation', 'client', 'total', 'statut'], true)
            ? (string) ($query['sort'] ?? 'date_creation')
            : 'date_creation';
        $dir = strtolower((string) ($query['dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $page = filter_var($query['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return array_filter([
            'search' => $search,
            'statut' => $statut,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'sort' => $sort,
            'dir' => $dir,
            'page' => is_int($page) ? $page : 1,
        ], static fn ($value) => $value !== '');
    }

    private function validatedReturnQueryString(): string
    {
        return http_build_query($this->validatedReturnQuery());
    }

    private function detailUrl(int $id): string
    {
        $query = $this->returnQuery();
        return '/factures/' . $id . ($query !== '' ? '?' . $query : '');
    }
}
