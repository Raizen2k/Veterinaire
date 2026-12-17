<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $action
 * @property string|null $cible_type
 * @property int $cible_id
 * @property string|null $details
 * @property string $cree_le
 * @property string|null $nom_utilisateur
 */
class AuditLog extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection PDO or SimplePdo-compatible connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'audit_log');
    }

    /**
     * Retourne le nom utilisateur joint à la requête du journal.
     */
    public function getNomUtilisateur(): ?string
    {
        $data = $this->getData();
        $nom = $data['nom_utilisateur'] ?? null;

        return is_string($nom) ? $nom : null;
    }

    /**
     * Enregistre une action d'audit via ActiveRecord::insert().
     */
    public function enregistrerAction(
        string $action,
        ?int $userId,
        ?string $cibleType,
        int $cibleId,
        ?string $details = null
    ): int {
        $log = new self($this->getDatabaseConnection());
        $log->user_id = $userId;
        $log->action = $action;
        $log->cible_type = $cibleType;
        $log->cible_id = $cibleId;
        $log->details = $details;
        $log->insert();

        return (int) $log->id;
    }

    /**
     * Lecture paginée des journaux d'audit (les plus récents en premier).
     *
     * @return array<int, AuditLog>
     */
    public function getLogs(int $limit = 20, int $offset = 0): array
    {
        return $this->searchLogs([], $limit, $offset);
    }

    /**
     * Lecture paginée et filtrée pour l'écran d'administration.
     *
     * @param array<string, mixed> $filters
     * @return array<int, AuditLog>
     */
    public function searchLogs(array $filters, int $limit = 20, int $offset = 0): array
    {
        [$where, $params] = $this->buildLogFilters($filters);

        $sql = "SELECT a.*, u.nom_utilisateur
                FROM audit_log a
                LEFT JOIN utilisateur u ON a.user_id = u.id"
            . $where
            . " ORDER BY a.cree_le DESC, a.id DESC LIMIT :limit OFFSET :offset";

        $params['limit'] = max(1, $limit);
        $params['offset'] = max(0, $offset);

        $rows = $this->query($sql, $params);

        return is_array($rows) ? self::onlyLogs($rows) : [];
    }

    /**
     * Compte le nombre total de journaux correspondant aux filtres.
     *
     * @param array<string, mixed> $filters
     */
    public function countLogs(array $filters = []): int
    {
        [$where, $params] = $this->buildLogFilters($filters);

        $sql = "SELECT COUNT(*) AS total FROM audit_log a" . $where;
        $rows = $this->query($sql, $params);

        return is_array($rows) && isset($rows[0]) ? (int) $rows[0]->total : 0;
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildLogFilters(array $filters): array
    {
        $conditions = [];
        $params = [];

        if (!empty($filters['action'])) {
            $conditions[] = 'a.action = :action';
            $params['action'] = (string) $filters['action'];
        }

        if (isset($filters['user_id']) && $filters['user_id'] !== '' && $filters['user_id'] !== null) {
            $conditions[] = 'a.user_id = :user_id';
            $params['user_id'] = (int) $filters['user_id'];
        }

        if (!empty($filters['cible_type'])) {
            $conditions[] = 'a.cible_type = :cible_type';
            $params['cible_type'] = (string) $filters['cible_type'];
        }

        if (!empty($filters['date_debut'])) {
            $conditions[] = 'date(a.cree_le) >= :date_debut';
            $params['date_debut'] = (string) $filters['date_debut'];
        }

        if (!empty($filters['date_fin'])) {
            $conditions[] = 'date(a.cree_le) <= :date_fin';
            $params['date_fin'] = (string) $filters['date_fin'];
        }

        $where = $conditions !== [] ? ' WHERE ' . implode(' AND ', $conditions) : '';

        return [$where, $params];
    }

    /**
     * @param array<int, mixed> $rows
     * @return array<int, AuditLog>
     */
    private static function onlyLogs(array $rows): array
    {
        $logs = [];
        foreach ($rows as $row) {
            if ($row instanceof self) {
                $logs[] = $row;
            }
        }

        return $logs;
    }
}

