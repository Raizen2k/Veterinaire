<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AuditLog;
use App\Model\Utilisateur;
use flight\database\SimplePdo;
use flight\Engine;

class AuditLogController
{
    private const LOGS_PAR_PAGE = 20;

    private const ACTIONS_AUTORISEES = [
        'connexion_echouee' => 'Connexion échouée',
        'suppression_logique' => 'Suppression logique',
        'suppression_definitive' => 'Suppression définitive',
        'changement_role' => 'Changement de rôle',
    ];

    private Engine $app;
    private SimplePdo $db;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function index(): void
    {
        $query = $this->app->request()->query->getData();

        $actionParam = trim((string) ($query['action'] ?? ''));
        $action = array_key_exists($actionParam, self::ACTIONS_AUTORISEES) ? $actionParam : '';

        $userIdRaw = filter_var(
            $query['user_id'] ?? '',
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $userId = is_int($userIdRaw) ? $userIdRaw : null;

        $dateDebut = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($query['date_debut'] ?? '')) === 1
            ? (string) $query['date_debut']
            : '';
        $dateFin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($query['date_fin'] ?? '')) === 1
            ? (string) $query['date_fin']
            : '';

        $filters = [
            'action' => $action,
            'user_id' => $userId,
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin,
        ];

        $auditModel = new AuditLog($this->db);
        $totalLogs = $auditModel->countLogs($filters);
        $totalPages = max(1, (int) ceil($totalLogs / self::LOGS_PAR_PAGE));

        $requestedPage = filter_var(
            $query['page'] ?? 1,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $currentPage = max(1, min(is_int($requestedPage) ? $requestedPage : 1, $totalPages));
        $offset = ($currentPage - 1) * self::LOGS_PAR_PAGE;

        $logs = $auditModel->searchLogs($filters, self::LOGS_PAR_PAGE, $offset);
        $utilisateurs = (new Utilisateur($this->db))->findAll();

        $queryString = http_build_query(array_filter([
            'action' => $action,
            'user_id' => $userId,
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin,
        ], static fn ($value) => $value !== null && $value !== ''));

        $this->app->render('admin/journal', [
            'logs' => $logs,
            'totalLogs' => $totalLogs,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'previousPage' => $currentPage - 1,
            'nextPage' => $currentPage + 1,
            'actions' => self::ACTIONS_AUTORISEES,
            'utilisateurs' => $utilisateurs,
            'selectedAction' => $action,
            'selectedUserId' => $userId,
            'dateDebut' => $dateDebut,
            'dateFin' => $dateFin,
            'queryString' => $queryString,
        ]);
    }
}
