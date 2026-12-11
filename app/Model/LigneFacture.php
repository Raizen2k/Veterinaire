<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * Ligne d'une facture. Le prix_unitaire est une COPIE du prix du produit au moment
 * de l'ajout : il ne change plus si le catalogue change ensuite.
 *
 * @property int         $id
 * @property int         $facture_id
 * @property int         $produit_id
 * @property int|null    $animal_id
 * @property int         $quantite
 * @property float|int|string $prix_unitaire
 * @property string|null $produit_nom
 * @property string|null $produit_type
 * @property string|null $animal_nom
 * @property float|int|string|null $sous_total
 */
class LigneFacture extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection PDO or SimplePdo-compatible connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'ligne_facture');
    }

    /**
     * Lignes d'une facture avec produit et animal, en une seule requête (pas de N+1).
     *
     * @return array<int, self>
     */
    public function getLignesDeFacture(int $factureId): array
    {
        $rows = $this->query(
            'SELECT l.*,
                    p.nom AS produit_nom,
                    p.type AS produit_type,
                    COALESCE(a.nom, \'\') AS animal_nom,
                    l.quantite * l.prix_unitaire AS sous_total
             FROM ligne_facture l
             JOIN produit p ON p.id = l.produit_id
             LEFT JOIN animal a ON a.id = l.animal_id
             WHERE l.facture_id = :facture_id
             ORDER BY l.id ASC',
            ['facture_id' => $factureId]
        );

        $lignes = [];
        if (is_array($rows)) {
            foreach ($rows as $row) {
                if ($row instanceof self) {
                    $lignes[] = $row;
                }
            }
        }

        return $lignes;
    }

    /**
     * Ligne appartenant à CETTE facture (une ligne d'une autre facture est ignorée).
     */
    public function getLigneDeFacture(int $factureId, int $ligneId): ?self
    {
        $ligne = new self($this->getDatabaseConnection());
        $ligne->eq('id', $ligneId)->eq('facture_id', $factureId)->find();

        return $ligne->isHydrated() ? $ligne : null;
    }

    public function countLignes(int $factureId): int
    {
        $ligne = new self($this->getDatabaseConnection());

        return $ligne->eq('facture_id', $factureId)->count();
    }

    public function addLigne(int $factureId, int $produitId, ?int $animalId, int $quantite, float $prixUnitaire): int
    {
        $ligne = new self($this->getDatabaseConnection());
        $ligne->facture_id = $factureId;
        $ligne->produit_id = $produitId;
        $ligne->animal_id = $animalId;
        $ligne->quantite = $quantite;
        $ligne->prix_unitaire = $prixUnitaire;
        $ligne->insert();

        return (int) $ligne->id;
    }

    public function updateQuantite(int $factureId, int $ligneId, int $quantite): bool
    {
        $ligne = $this->getLigneDeFacture($factureId, $ligneId);
        if ($ligne === null) {
            return false;
        }

        $ligne->quantite = $quantite;
        $ligne->save();

        return true;
    }

    public function deleteLigne(int $factureId, int $ligneId): bool
    {
        $ligne = $this->getLigneDeFacture($factureId, $ligneId);

        return $ligne !== null && (bool) $ligne->delete();
    }
}
