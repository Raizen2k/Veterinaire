<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * @property int         $id
 * @property int         $client_id
 * @property string      $nom
 * @property string      $espece
 * @property string|null $race
 * @property string|null $sexe
 * @property string|null $proprietaire_nom
 * @property string|null $proprietaire_prenom
 */
class Animal extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection PDO or SimplePdo-compatible connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'animal');
    }

    /**
     * Tous les animaux avec leur propriétaire (pour les listes déroulantes des factures).
     *
     * @return array<int, self>
     */
    public function getAnimauxAvecProprietaire(): array
    {
        $rows = $this->query(
            'SELECT a.*, c.nom AS proprietaire_nom, c.prenom AS proprietaire_prenom
             FROM animal a
             JOIN client c ON c.id = a.client_id
             ORDER BY a.nom ASC, a.id ASC'
        );

        $animaux = [];
        if (is_array($rows)) {
            foreach ($rows as $row) {
                if ($row instanceof self) {
                    $animaux[] = $row;
                }
            }
        }

        return $animaux;
    }

    /**
     * @return array<int, self>
     */
    public function getAnimauxDuClient(int $clientId): array
    {
        $rows = $this->query(
            'SELECT a.*, c.nom AS proprietaire_nom, c.prenom AS proprietaire_prenom
             FROM animal a
             JOIN client c ON c.id = a.client_id
             WHERE a.client_id = :client_id
             ORDER BY a.nom ASC, a.id ASC',
            ['client_id' => $clientId]
        );

        $animaux = [];
        if (is_array($rows)) {
            foreach ($rows as $row) {
                if ($row instanceof self) {
                    $animaux[] = $row;
                }
            }
        }

        return $animaux;
    }

    /**
     * Vrai si l'animal existe ET appartient à ce client.
     */
    public function appartientAuClient(int $animalId, int $clientId): bool
    {
        $animal = new self($this->getDatabaseConnection());
        $animal->eq('id', $animalId)->eq('client_id', $clientId)->find();

        return $animal->isHydrated();
    }
}
