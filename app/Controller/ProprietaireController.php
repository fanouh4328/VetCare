<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Proprietaire;
use flight\database\SimplePdo;
use flight\Engine;

class ProprietaireController
{
    private $app;
    private $db;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function index(): void
    {
        $proprietaire = new Proprietaire($this->db);
        $proprietaires = $proprietaire->orderByColumn('id', 'DESC')->findAll();

        $this->app->render('proprietaires/index', [
            'proprietaires' => $proprietaires,
        ]);
    }
}

