<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Facture;
use App\Model\Produit;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

/**
 * Welcome page controller — canonical controller example for the skeleton.
 *
 * No Flight:: facade. No $_ENV. Inject what you need.
 */
class HomeController
{
    private Engine $app;
    private Config $config;
    private SimplePdo $db;
    private Session $session;

    public function __construct(Engine $app, Config $config, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->config = $config;
        $this->db = $db;
        $this->session = $session;
    }

    public function index(): void
    {
        $userId = $this->session->get('user_id');
        $stats = null;
        $periode = '30j';
        $dateFin = date('Y-m-d');
        $dateDebut = date('Y-m-d', strtotime('-29 days'));
        $maxEvolution = 0.0;
        $stockBas = 0;
        $facturesEnRetard = 0;

        if ($userId !== null) {
            $query = $this->app->request()->query;
            $periodeParam = (string) ($query->periode ?? '30j');
            $periode = in_array($periodeParam, ['7j', '30j', 'mois', 'personnalise'], true) ? $periodeParam : '30j';

            if ($periode === '7j') {
                $dateDebut = date('Y-m-d', strtotime('-6 days'));
            } elseif ($periode === 'mois') {
                $dateDebut = date('Y-m-01');
            } elseif ($periode === 'personnalise') {
                $debutInput = trim((string) ($query->date_debut ?? ''));
                $finInput = trim((string) ($query->date_fin ?? ''));
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $debutInput) === 1) {
                    $dateDebut = $debutInput;
                }
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $finInput) === 1) {
                    $dateFin = $finInput;
                }
                if ($dateDebut > $dateFin) {
                    [$dateDebut, $dateFin] = [$dateFin, $dateDebut];
                }
            }

            $role = (string) ($this->session->get('user_role') ?? '');
            $creePar = $role === 'administrateur' ? null : (int) $userId;
            $stats = (new Facture($this->db))->getDashboardStats($dateDebut, $dateFin, $creePar);
            $stockBas = (new Produit($this->db))->countProduitsStockBas();
            $facturesEnRetard = (new Facture($this->db))->countFacturesEnRetard($creePar);

            foreach ($stats['evolution'] as $point) {
                if ($point['total'] > $maxEvolution) {
                    $maxEvolution = $point['total'];
                }
            }
        }

        $this->app->render('welcome', [
            'message' => 'Bienvenue dans la gestion de votre clinique vétérinaire.',
            'env' => $this->config->env(),
            'debug' => $this->config->isDebug(),
            'stats' => $stats,
            'periode' => $periode,
            'dateDebut' => $dateDebut,
            'dateFin' => $dateFin,
            'maxEvolution' => $maxEvolution,
            'stockBas' => $stockBas,
            'facturesEnRetard' => $facturesEnRetard,
            'seuilStockBas' => Produit::SEUIL_STOCK_BAS,
        ]);
    }
}
