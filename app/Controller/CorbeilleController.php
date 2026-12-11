<?php

declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

/**
 * Corbeille commune : animaux, propriétaires et médicaments supprimés.
 */
class CorbeilleController
{
    private Engine $app;
    private SimplePdo $db;
    private Session $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }

    /**
     * Affiche la corbeille du type demandé (animaux par défaut).
     */
    public function index(): void
    {
        $query = $this->app->request()->query;
        $type = (string) ($query->type ?? 'animaux');

        if (!in_array($type, ['animaux', 'proprietaires', 'medicaments'], true)) {
            $type = 'animaux';
        }

        $lignes = [];

        if ($type === 'animaux') {
            $lignes = $this->db->fetchAll(
                'SELECT a.*, p.nom AS proprietaire_nom, p.prenom AS proprietaire_prenom'
                . ' FROM animaux a'
                . ' INNER JOIN proprietaires p ON p.id = a.proprietaire_id'
                . ' WHERE a.deleted_at IS NOT NULL'
                . ' ORDER BY a.deleted_at DESC, a.id DESC'
            );
        } elseif ($type === 'proprietaires') {
            $lignes = $this->db->fetchAll(
                'SELECT * FROM proprietaires'
                . ' WHERE deleted_at IS NOT NULL'
                . ' ORDER BY deleted_at DESC, id DESC'
            );
        } else {
            $lignes = $this->db->fetchAll(
                'SELECT * FROM medicaments'
                . ' WHERE deleted_at IS NOT NULL'
                . ' ORDER BY deleted_at DESC, id DESC'
            );
        }

        $csrfToken = bin2hex(random_bytes(32));
        $this->session->set('csrf_token', $csrfToken);

        $this->app->render('corbeille/index', [
            'type' => $type,
            'lignes' => $lignes,
            'csrfToken' => $csrfToken,
            'estAdmin' => $this->estAdministrateur(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * @return array{type: string, message: string}|null
     */
    private function consumeFlash(): ?array
    {
        $message = $this->session->get('flash_message');

        if (!is_string($message) || $message === '') {
            return null;
        }

        $type = $this->session->get('flash_type');

        $this->session->delete('flash_message');
        $this->session->delete('flash_type');

        return [
            'type' => is_string($type) && $type !== '' ? $type : 'success',
            'message' => $message,
        ];
    }

    private function estAdministrateur(): bool
    {
        $utilisateur = $this->session->get('utilisateur');

        if (!is_array($utilisateur) || !isset($utilisateur['role'])) {
            return false;
        }

        return in_array($utilisateur['role'], ['admin', 'administrateur'], true);
    }
}
