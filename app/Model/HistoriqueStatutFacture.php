<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * Historique des changements de statut des factures.
 *
 * @property int         $id
 * @property int         $facture_id
 * @property string      $ancien_statut
 * @property string      $nouveau_statut
 * @property int|null    $utilisateur_id
 * @property string      $cree_le
 * @property string|null $nom_utilisateur
 */
class HistoriqueStatutFacture extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection PDO or SimplePdo-compatible connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'historique_statut_facture');
    }

    public function enregistrer(
        int $factureId,
        string $ancien,
        string $nouveau,
        ?int $utilisateurId
    ): void {
        $historique = new self($this->getDatabaseConnection());
        $historique->facture_id = $factureId;
        $historique->ancien_statut = $ancien;
        $historique->nouveau_statut = $nouveau;
        $historique->utilisateur_id = $utilisateurId;
        $historique->insert();
    }

    /**
     * @return array<int, HistoriqueStatutFacture>
     */
    public function getParFacture(int $factureId): array
    {
        $rows = $this->query(
            'SELECT h.*, u.nom_utilisateur
             FROM historique_statut_facture h
             LEFT JOIN utilisateur u ON u.id = h.utilisateur_id
             WHERE h.facture_id = :id
             ORDER BY h.cree_le ASC, h.id ASC',
            ['id' => $factureId]
        );

        if (!is_array($rows)) {
            return [];
        }

        $historiques = [];
        foreach ($rows as $row) {
            if ($row instanceof self) {
                $historiques[] = $row;
            }
        }

        return $historiques;
    }
}
