<?php

declare(strict_types=1);

namespace App\Api\V1;

use App\Model\Facture;
use flight\database\SimplePdo;
use flight\Engine;

class FactureControllerV1
{
    private Engine $app;
    private SimplePdo $db;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function lister(): void
    {
        $modele = new Facture($this->db);
        $total = $modele->countFactures(null);
        $factures = $total > 0 ? $modele->getFacturesAvecTotal($total, 0, null) : [];

        $liste = array_map([$this, 'toArray'], $factures);
        $this->app->json($liste);
    }

    public function lire(string $id): void
    {
        $factureId = (int) $id;
        $modele = new Facture($this->db);
        $facture = $modele->getFactureAvecTotalById($factureId);

        if ($facture === null) {
            $this->app->json(['erreur' => 'Facture introuvable'], 404);
            return;
        }

        $this->app->json($this->toArray($facture));
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(Facture $facture): array
    {
        return [
            'id' => (int) $facture->id,
            'client_id' => (int) $facture->client_id,
            'cree_par' => (int) $facture->cree_par,
            'date_creation' => (string) $facture->date_creation,
            'statut' => (string) $facture->statut,
            'notes' => (string) ($facture->notes ?? ''),
            'client_nom' => (string) ($facture->client_nom ?? ''),
            'client_prenom' => (string) ($facture->client_prenom ?? ''),
            'createur_nom' => (string) ($facture->createur_nom ?? ''),
            'total' => (float) ($facture->total ?? 0),
            'nb_lignes' => (int) ($facture->nb_lignes ?? 0),
        ];
    }
}
