<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Proprietaire;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;


class ProprietaireController
{
    private $app;
    private $db;
    private $session;

    public function __construct(
        Engine $app,
        SimplePdo $db,
        Session $session
    ) {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }


    public function index(): void
    {
        $request = $this->app->request();

        $parPage = 5;
        $page = max(1, (int) ($request->query->page ?? 1));
        $recherche = trim((string) ($request->query->recherche ?? ''));

        $where = '';
        $parametres = [];

        if ($recherche !== '') {
            $where = ' WHERE nom LIKE ? OR prenom LIKE ? OR telephone LIKE ? OR email LIKE ?';
            $motCle = '%' . $recherche . '%';
            $parametres = [$motCle, $motCle, $motCle, $motCle];
        }

        $resultat = $this->db->fetchRow(
            'SELECT COUNT(*) AS total FROM proprietaires' . $where,
            $parametres
        );

        $total = (int) ($resultat['total'] ?? 0);
        $totalPages = (int) ceil($total / $parPage);

        if ($totalPages > 0 && $page > $totalPages) {
            $page = $totalPages;
        }

        $debut = ($page - 1) * $parPage;

        $proprietaires = $this->db->fetchAll(
            'SELECT * FROM proprietaires' . $where . '
            ORDER BY id DESC
            LIMIT ? OFFSET ?',
            array_merge($parametres, [$parPage, $debut])
        );

        $csrfToken = bin2hex(random_bytes(32));
        $this->session->set('csrf_token', $csrfToken);

        $this->app->render('proprietaires/index', [
            'proprietaires' => $proprietaires,
            'csrfToken' => $csrfToken,
            'page' => $page,
            'totalPages' => $totalPages,
            'recherche' => $recherche,
        ]);
    }



    public function show(string $id): void
{
    $proprietaire = (new Proprietaire($this->db))->find($id);

    if (!$proprietaire->isHydrated()) {
        $this->app->halt(404, 'Propriétaire introuvable.');
        return;
    }

    $this->app->render('proprietaires/show', [
        'proprietaire' => $proprietaire,
    ]);
}

    public function edit(string $id): void
{
    $proprietaire = (new Proprietaire($this->db))->find($id);

    if (!$proprietaire->isHydrated()) {
        $this->app->halt(404, 'Propriétaire introuvable.');
        return;
    }

    $csrfToken = bin2hex(random_bytes(32));
    $this->session->set('csrf_token', $csrfToken);

    $this->app->render('proprietaires/edit', [
        'proprietaire' => $proprietaire,
        'csrfToken' => $csrfToken,
    ]);
}
    public function create(): void
    {
        $csrfToken = bin2hex(random_bytes(32));

        $this->session->set('csrf_token', $csrfToken);

        $this->app->render('proprietaires/create', [
            'csrfToken' => $csrfToken,
        ]);
    }

    public function store(): void
    {
        $request = $this->app->request();
        $data = $request->data;

        // Vérification CSRF
        $csrfToken = $data->csrf_token ?? null;
        $sessionToken = $this->session->get('csrf_token');

        if (
            !$csrfToken ||
            !$sessionToken ||
            !hash_equals($sessionToken, $csrfToken)
        ) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        // Création du propriétaire
        $proprietaire = new Proprietaire($this->db);

        $proprietaire->nom = trim($data->nom ?? '');
        $proprietaire->prenom = trim($data->prenom ?? '');
        $proprietaire->telephone = trim($data->telephone ?? '') ?: null;
        $proprietaire->email = trim($data->email ?? '') ?: null;
        $proprietaire->adresse = trim($data->adresse ?? '') ?: null;

        // Vérification des champs obligatoires
        if ($proprietaire->nom === '' || $proprietaire->prenom === '') {
            $this->app->halt(400, 'Nom et prénom obligatoires.');
            return;
        }

        // Enregistrement
        $proprietaire->save();

        $this->app->redirect('/proprietaires');
    }

    public function update(string $id): void
{
    $request = $this->app->request();
    $data = $request->data;

    // Vérification CSRF
    $csrfToken = $data->csrf_token ?? null;
    $sessionToken = $this->session->get('csrf_token');

    if (
        !$csrfToken ||
        !$sessionToken ||
        !hash_equals($sessionToken, $csrfToken)
    ) {
        $this->app->halt(403, 'Requête invalide.');
        return;
    }

    // Recherche du propriétaire
    $proprietaire = (new Proprietaire($this->db))->find($id);

    if (!$proprietaire || !$proprietaire->isHydrated()) {
        $this->app->halt(404, 'Propriétaire introuvable.');
        return;
    }

    // Modification des informations
    $proprietaire->nom = trim($data->nom ?? '');
    $proprietaire->prenom = trim($data->prenom ?? '');
    $proprietaire->telephone = trim($data->telephone ?? '') ?: null;
    $proprietaire->email = trim($data->email ?? '') ?: null;
    $proprietaire->adresse = trim($data->adresse ?? '') ?: null;

    // Vérification des champs obligatoires
    if ($proprietaire->nom === '' || $proprietaire->prenom === '') {
        $this->app->halt(400, 'Nom et prénom obligatoires.');
        return;
    }

    // Enregistrement
    $proprietaire->save();

    $this->app->redirect('/proprietaires');
}

public function delete(string $id): void
{
    $request = $this->app->request();
    $data = $request->data;

    // Vérification CSRF
    $csrfToken = $data->csrf_token ?? null;
    $sessionToken = $this->session->get('csrf_token');

    if (
        !$csrfToken ||
        !$sessionToken ||
        !hash_equals($sessionToken, $csrfToken)
    ) {
        $this->app->halt(403, 'Requête invalide.');
        return;
    }

    // Recherche du propriétaire
    $proprietaire = (new Proprietaire($this->db))->find($id);

    if (!$proprietaire->isHydrated()) {
        $this->app->halt(404, 'Propriétaire introuvable.');
        return;
    }

    // Vérification des animaux associés
    $animaux = $this->db->fetchAll(
        'SELECT id FROM animaux WHERE proprietaire_id = ?',
        [$id]
    );

    if (count($animaux) > 0) {
        $this->app->halt(
            409,
            'Impossible de supprimer ce propriétaire : des animaux lui sont associés.'
        );
        return;
    }

    // Suppression
    if (!$proprietaire->delete()) {
        $this->app->halt(500, 'Erreur lors de la suppression.');
        return;
    }

    $this->app->redirect('/proprietaires');
}
}
