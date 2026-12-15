<?php

declare(strict_types=1);

namespace App\Controller;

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
    /** @var Engine */
    private $app;

    /** @var Config */
    private $config;

    /** @var SimplePdo|null */
    private $db;

    /** @var Session|null */
    private $session;

    /**
     * @param Engine $app
     */
    public function __construct(Engine $app, Config $config, ?SimplePdo $db = null, ?Session $session = null)
    {
        $this->app = $app;
        $this->config = $config;
        $this->db = $db;
        $this->session = $session;
    }

    public function index(): void
    {
        // Un compte client arrive directement dans son espace.
        if ($this->estClient()) {
            $this->app->redirect('/client/accueil');
            return;
        }

        $this->app->render('welcome', [
            'message' => 'You are gonna do great things!',
            'env' => $this->config->env(),
            'debug' => $this->config->isDebug(),
            'stats' => $this->stats(),
            'dernieresConsultations' => $this->dernieresConsultations(),
        ]);
    }

    private function estClient(): bool
    {
        if ($this->session === null) {
            return false;
        }

        $utilisateur = $this->session->get('utilisateur');

        if (!is_array($utilisateur)) {
            return false;
        }

        return strtolower(trim((string) ($utilisateur['role'] ?? ''))) === 'client';
    }

    /**
     * Compteurs du tableau de bord.
     *
     * @return array{proprietaires: int, animaux: int, consultations: int}
     */
    private function stats(): array
    {
        if ($this->db === null) {
            return ['proprietaires' => 0, 'animaux' => 0, 'consultations' => 0];
        }

        return [
            'proprietaires' => (int) $this->db->fetchField('SELECT COUNT(*) FROM proprietaires', []),
            'animaux' => (int) $this->db->fetchField('SELECT COUNT(*) FROM animaux', []),
            'consultations' => (int) $this->db->fetchField('SELECT COUNT(*) FROM consultations', []),
        ];
    }

    /**
     * Les 5 dernières consultations.
     *
     * @return array<int, mixed>
     */
    private function dernieresConsultations(): array
    {
        if ($this->db === null) {
            return [];
        }

        return $this->db->fetchAll(
            'SELECT c.id, c.date_consultation, c.motif,'
            . ' a.nom AS animal_nom, a.id AS animal_id,'
            . ' p.nom AS proprietaire_nom, p.prenom AS proprietaire_prenom'
            . ' FROM consultations c'
            . ' INNER JOIN animaux a ON a.id = c.animal_id'
            . ' INNER JOIN proprietaires p ON p.id = a.proprietaire_id'
            . ' ORDER BY c.date_consultation DESC, c.id DESC'
            . ' LIMIT 5'
        );
    }
}
