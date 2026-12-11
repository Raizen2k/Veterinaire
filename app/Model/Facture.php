<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * Facture (« commande » dans le cahier des charges) : un client, un créateur, des lignes.
 *
 * Le total n'est jamais stocké : il est recalculé en SQL à chaque lecture
 * (somme de quantite × prix_unitaire des lignes), donc toujours juste.
 *
 * @property int         $id
 * @property int         $client_id
 * @property int         $cree_par
 * @property string      $date_creation
 * @property string      $statut
 * @property string|null $notes
 * @property string|null $client_nom
 * @property string|null $client_prenom
 * @property string|null $createur_nom
 * @property float|int|string|null $total
 * @property int|string|null $nb_lignes
 */
class Facture extends ActiveRecord
{
    public const BROUILLON = 'brouillon';
    public const CONFIRMEE = 'confirmee';
    public const PAYEE = 'payee';
    public const ANNULEE = 'annulee';

    /**
     * Changements de statut autorisés : statut actuel => statuts atteignables.
     * « payee » et « annulee » sont des états finaux.
     *
     * @var array<string, array<int, string>>
     */
    public const TRANSITIONS = [
        self::BROUILLON => [self::CONFIRMEE, self::ANNULEE],
        self::CONFIRMEE => [self::PAYEE, self::ANNULEE],
        self::PAYEE => [],
        self::ANNULEE => [],
    ];

    // notes : jamais NULL ici, car Twig + ActiveRecord ne gèrent pas bien les colonnes NULL
    private const SELECT_DETAIL = 'SELECT f.id, f.client_id, f.cree_par, f.date_creation, f.statut,
            COALESCE(f.notes, \'\') AS notes,
            c.nom AS client_nom,
            c.prenom AS client_prenom,
            u.nom_utilisateur AS createur_nom,
            COALESCE(SUM(l.quantite * l.prix_unitaire), 0) AS total,
            COUNT(l.id) AS nb_lignes
        FROM facture f
        JOIN client c ON c.id = f.client_id
        JOIN utilisateur u ON u.id = f.cree_par
        LEFT JOIN ligne_facture l ON l.facture_id = f.id';

    /**
     * @param mixed $databaseConnection PDO or SimplePdo-compatible connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'facture');
    }

    public static function peutChangerVers(string $statutActuel, string $nouveauStatut): bool
    {
        return in_array($nouveauStatut, self::TRANSITIONS[$statutActuel] ?? [], true);
    }

    /**
     * Factures d'une page, avec client, créateur et total calculé en une seule requête.
     * $creePar = null : toutes les factures (gestionnaire) ; sinon uniquement celles de cet utilisateur.
     *
     * @return array<int, self>
     */
    public function getFacturesAvecTotal(int $limit, int $offset, ?int $creePar = null): array
    {
        $sql = self::SELECT_DETAIL;
        $params = [];

        if ($creePar !== null) {
            $sql .= ' WHERE f.cree_par = :cree_par';
            $params['cree_par'] = $creePar;
        }

        $sql .= ' GROUP BY f.id ORDER BY f.date_creation DESC, f.id DESC LIMIT :limit OFFSET :offset';
        $params['limit'] = max(1, $limit);
        $params['offset'] = max(0, $offset);

        $rows = $this->query($sql, $params);

        return is_array($rows) ? self::onlyFactures($rows) : [];
    }

    public function countFactures(?int $creePar = null): int
    {
        $facture = new self($this->getDatabaseConnection());
        if ($creePar !== null) {
            $facture->eq('cree_par', $creePar);
        }

        return $facture->count();
    }

    public function getFactureAvecTotalById(int $id): ?self
    {
        $rows = $this->query(self::SELECT_DETAIL . ' WHERE f.id = :id GROUP BY f.id', ['id' => $id]);

        if (!is_array($rows) || $rows === [] || !$rows[0] instanceof self) {
            return null;
        }

        return $rows[0];
    }

    /**
     * Crée la facture (sans ligne) et retourne son identifiant.
     */
    public function createFacture(int $clientId, int $creePar, ?string $notes): int
    {
        $facture = new self($this->getDatabaseConnection());
        $facture->client_id = $clientId;
        $facture->cree_par = $creePar;
        $facture->statut = self::BROUILLON;
        $facture->notes = $notes;
        $facture->insert();

        return (int) $facture->id;
    }

    public function changerStatut(int $id, string $nouveauStatut): bool
    {
        $facture = new self($this->getDatabaseConnection());
        $facture->find($id);
        if (!$facture->isHydrated()) {
            return false;
        }

        $facture->statut = $nouveauStatut;
        $facture->save();

        return true;
    }

    /**
     * @param array<int, mixed> $rows
     * @return array<int, self>
     */
    private static function onlyFactures(array $rows): array
    {
        $factures = [];
        foreach ($rows as $row) {
            if ($row instanceof self) {
                $factures[] = $row;
            }
        }

        return $factures;
    }
}
