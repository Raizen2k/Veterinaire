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

    /**
     * Factures d'un client, avec total, statut et créateur.
     * Un créateur fourni limite les résultats aux factures de cet utilisateur.
     *
     * @return array<int, self>
     */
    public function getFacturesDuClient(int $clientId, ?int $creePar = null): array
    {
        $sql = self::SELECT_DETAIL . ' WHERE f.client_id = :client_id';
        $params = ['client_id' => $clientId];

        if ($creePar !== null) {
            $sql .= ' AND f.cree_par = :cree_par';
            $params['cree_par'] = $creePar;
        }

        $sql .= ' GROUP BY f.id ORDER BY f.date_creation DESC, f.id DESC';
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

    /**
     * @param array<string, mixed> $filters
     * @return array<int, self>
     */
    public function searchFactures(array $filters, int $limit, int $offset, ?int $creePar = null): array
    {
        $allowedSort = [
            'id' => 'f.id',
            'date_creation' => 'f.date_creation',
            'client' => 'c.nom',
            'total' => 'total',
            'statut' => 'f.statut',
        ];
        $sort = isset($filters['sort']) && is_string($filters['sort']) && isset($allowedSort[$filters['sort']])
            ? $filters['sort']
            : 'date_creation';
        $dir = isset($filters['dir']) && strtoupper((string) $filters['dir']) === 'DESC' ? 'DESC' : 'ASC';

        [$where, $params] = $this->buildFactureFilters($filters, $creePar);
        $sql = self::SELECT_DETAIL;
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' GROUP BY f.id ORDER BY ' . $allowedSort[$sort] . ' ' . $dir
            . ', f.id ' . $dir . ' LIMIT :limit OFFSET :offset';
        $params['limit'] = max(1, $limit);
        $params['offset'] = max(0, $offset);

        $rows = $this->query($sql, $params);

        return is_array($rows) ? self::onlyFactures($rows) : [];
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function countFacturesFiltres(array $filters, ?int $creePar = null): int
    {
        [$where, $params] = $this->buildFactureFilters($filters, $creePar);
        $sql = 'SELECT COUNT(*) AS total
                FROM facture f
                JOIN client c ON c.id = f.client_id
                JOIN utilisateur u ON u.id = f.cree_par';

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $rows = $this->query($sql, $params);
        if (!is_array($rows) || $rows === []) {
            return 0;
        }

        return (int) ($rows[0]->total ?? 0);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{0: array<int, string>, 1: array<string, mixed>}
     */
    private function buildFactureFilters(array $filters, ?int $creePar): array
    {
        $where = [];
        $params = [];

        if ($creePar !== null) {
            $where[] = 'f.cree_par = :cree_par';
            $params['cree_par'] = $creePar;
        }

        if (($filters['retard'] ?? null) === true || ($filters['retard'] ?? null) === '1') {
            $where[] = "f.statut IN ('brouillon', 'confirmee')";
            $where[] = "date(f.date_creation) <= date('now', 'localtime', '-7 days')";
        }

        $search = isset($filters['search']) ? trim((string) $filters['search']) : '';
        if ($search !== '') {
            $where[] = '(CAST(f.id AS TEXT) LIKE :search OR c.nom LIKE :search OR c.prenom LIKE :search OR u.nom_utilisateur LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }

        $statut = $filters['statut'] ?? null;
        if (is_string($statut) && in_array($statut, [self::BROUILLON, self::CONFIRMEE, self::PAYEE, self::ANNULEE], true)) {
            $where[] = 'f.statut = :statut';
            $params['statut'] = $statut;
        }

        $dateFrom = $filters['date_from'] ?? null;
        if (is_string($dateFrom) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) === 1) {
            $where[] = 'date(f.date_creation) >= date(:date_from)';
            $params['date_from'] = $dateFrom;
        }

        $dateTo = $filters['date_to'] ?? null;
        if (is_string($dateTo) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo) === 1) {
            $where[] = 'date(f.date_creation) <= date(:date_to)';
            $params['date_to'] = $dateTo;
        }

        return [$where, $params];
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
     * Statistiques du tableau de bord sur une période donnée.
     *
     * @return array{
     *     commandes_jour: int,
     *     chiffre_affaires: float,
     *     commandes_attente: int,
     *     evolution: array<int, array{jour: string, total: float}>
     * }
     */
    public function getDashboardStats(string $dateDebut, string $dateFin, ?int $creePar = null): array
    {
        $filtreUser = $creePar !== null ? ' AND f.cree_par = :cree_par' : '';
        $baseParams = $creePar !== null ? ['cree_par' => $creePar] : [];

        $jourRows = $this->query(
            "SELECT COUNT(*) AS nb FROM facture f WHERE date(f.date_creation) = date('now', 'localtime')" . $filtreUser,
            $baseParams
        );
        $commandesJour = is_array($jourRows) && isset($jourRows[0]) ? (int) $jourRows[0]->nb : 0;

        $attenteRows = $this->query(
            "SELECT COUNT(*) AS nb FROM facture f WHERE f.statut IN ('brouillon', 'confirmee')" . $filtreUser,
            $baseParams
        );
        $commandesAttente = is_array($attenteRows) && isset($attenteRows[0]) ? (int) $attenteRows[0]->nb : 0;

        $periodeParams = array_merge($baseParams, [
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin,
        ]);

        $caRows = $this->query(
            "SELECT COALESCE(SUM(l.quantite * l.prix_unitaire), 0) AS total
             FROM facture f
             LEFT JOIN ligne_facture l ON l.facture_id = f.id
             WHERE f.statut IN ('confirmee', 'payee')
               AND date(f.date_creation) BETWEEN :date_debut AND :date_fin" . $filtreUser,
            $periodeParams
        );
        $chiffreAffaires = is_array($caRows) && isset($caRows[0]) ? (float) $caRows[0]->total : 0.0;

        $evoRows = $this->query(
            "SELECT date(f.date_creation) AS jour,
                    COALESCE(SUM(l.quantite * l.prix_unitaire), 0) AS total
             FROM facture f
             LEFT JOIN ligne_facture l ON l.facture_id = f.id
             WHERE f.statut IN ('confirmee', 'payee')
               AND date(f.date_creation) BETWEEN :date_debut AND :date_fin" . $filtreUser . "
             GROUP BY date(f.date_creation)
             ORDER BY jour ASC",
            $periodeParams
        );

        $evolution = [];
        if (is_array($evoRows)) {
            foreach ($evoRows as $row) {
                $evolution[] = [
                    'jour' => (string) $row->jour,
                    'total' => (float) $row->total,
                ];
            }
        }

        return [
            'commandes_jour' => $commandesJour,
            'chiffre_affaires' => $chiffreAffaires,
            'commandes_attente' => $commandesAttente,
            'evolution' => $evolution,
        ];
    }

    public function countFacturesEnRetard(?int $creePar = null): int
    {
        $sql = "SELECT COUNT(*) AS nb
                FROM facture f
                WHERE f.statut IN ('brouillon', 'confirmee')
                  AND date(f.date_creation) <= date('now', 'localtime', '-7 days')";
        $params = [];

        if ($creePar !== null) {
            $sql .= ' AND f.cree_par = :cree_par';
            $params['cree_par'] = $creePar;
        }

        $rows = $this->query($sql, $params);

        return is_array($rows) && isset($rows[0]) ? (int) $rows[0]->nb : 0;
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
