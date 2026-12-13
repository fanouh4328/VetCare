<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Journal;
use App\Utils\MailSimule;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

/**
 * Mot de passe oublié : demande de lien, choix d'un nouveau mot de passe.
 *
 * Le jeton en clair n'est envoyé que par courriel. La base ne garde que son
 * empreinte SHA-256, une date d'expiration (1 heure) et une date d'utilisation.
 */
class MotDePasseOublieController
{
    private const DUREE_JETON = 3600;
    private const MAX_DEMANDES = 3;
    private const FENETRE_DEMANDES = 900;
    private const MESSAGE_NEUTRE = 'Si cette adresse existe dans nos dossiers, un lien de réinitialisation vient d\'être envoyé.';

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
     * Formulaire de demande.
     */
    public function index(): void
    {
        $this->app->render('auth/mot_de_passe_oublie', [
            'csrfToken' => $this->nouveauJetonCsrf(),
            'message' => null,
            'error' => null,
        ]);
    }

    /**
     * Traite la demande. Le message affiché est toujours le même.
     */
    public function envoyer(): void
    {
        $this->verifierCsrf();

        $email = strtolower(trim((string) ($this->app->request()->data->email ?? '')));

        $utilisateur = null;

        if (filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
            $utilisateur = $this->db->fetchRow(
                'SELECT * FROM utilisateurs WHERE email = ?',
                [$email]
            );
        }

        if ($utilisateur !== null) {
            $compteur = $this->db->fetchRow(
                'SELECT COUNT(*) AS total FROM jetons_mot_de_passe WHERE email = ? AND date_creation >= ?',
                [$email, date('Y-m-d H:i:s', time() - self::FENETRE_DEMANDES)]
            );

            $demandes = (int) ($compteur?->getData()['total'] ?? 0);

            if ($demandes < self::MAX_DEMANDES) {
                $this->creerJeton($utilisateur->getData(), $email);
            }
        }

        $this->app->render('auth/mot_de_passe_oublie', [
            'csrfToken' => $this->session->get('csrf_token'),
            'message' => self::MESSAGE_NEUTRE,
            'error' => null,
        ]);
    }

    /**
     * Formulaire de choix du nouveau mot de passe.
     */
    public function formulaire(string $jeton): void
    {
        $ligne = $this->trouverJetonValide($jeton);

        if ($ligne === null) {
            $this->afficherLienInvalide();
            return;
        }

        $this->app->render('auth/reinitialiser', [
            'csrfToken' => $this->nouveauJetonCsrf(),
            'jeton' => $jeton,
            'error' => null,
        ]);
    }

    /**
     * Enregistre le nouveau mot de passe et invalide le jeton.
     */
    public function reinitialiser(string $jeton): void
    {
        $this->verifierCsrf();

        $ligne = $this->trouverJetonValide($jeton);

        if ($ligne === null) {
            $this->afficherLienInvalide();
            return;
        }

        $data = $this->app->request()->data;
        $motDePasse = (string) ($data->mot_de_passe ?? '');
        $confirmation = (string) ($data->confirmation_mot_de_passe ?? '');

        if (strlen($motDePasse) < 8) {
            $this->app->render('auth/reinitialiser', [
                'csrfToken' => $this->session->get('csrf_token'),
                'jeton' => $jeton,
                'error' => 'Le nouveau mot de passe doit contenir au moins 8 caractères.',
            ]);
            return;
        }

        if ($motDePasse !== $confirmation) {
            $this->app->render('auth/reinitialiser', [
                'csrfToken' => $this->session->get('csrf_token'),
                'jeton' => $jeton,
                'error' => 'Les deux mots de passe ne correspondent pas.',
            ]);
            return;
        }

        $utilisateurId = (int) $ligne['utilisateur_id'];
        $maintenant = date('Y-m-d H:i:s');

        $this->db->runQuery(
            'UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?',
            [password_hash($motDePasse, PASSWORD_DEFAULT), $utilisateurId]
        );

        // Le jeton ne sert qu'une fois ; les autres liens du compte sont fermés.
        $this->db->runQuery(
            'UPDATE jetons_mot_de_passe SET utilise_at = ? WHERE utilisateur_id = ? AND utilise_at IS NULL',
            [$maintenant, $utilisateurId]
        );

        Journal::noter(
            $this->db,
            $utilisateurId,
            Journal::ACTION_MOT_DE_PASSE_REINITIALISE,
            'utilisateur',
            $utilisateurId,
            'Mot de passe réinitialisé par lien'
        );

        $this->app->render('auth/mot_de_passe_reinitialise', []);
    }

    /**
     * Crée un jeton, l'envoie par courriel simulé et écrit le journal.
     *
     * @param array<string, mixed> $utilisateur
     */
    private function creerJeton(array $utilisateur, string $email): void
    {
        $utilisateurId = (int) ($utilisateur['id'] ?? 0);

        if ($utilisateurId <= 0) {
            return;
        }

        $maintenant = date('Y-m-d H:i:s');

        $this->db->runQuery(
            'UPDATE jetons_mot_de_passe SET utilise_at = ? WHERE utilisateur_id = ? AND utilise_at IS NULL',
            [$maintenant, $utilisateurId]
        );

        $jeton = bin2hex(random_bytes(32));

        $this->db->runQuery(
            'INSERT INTO jetons_mot_de_passe (utilisateur_id, jeton_hash, email, expire_at, date_creation)
             VALUES (?, ?, ?, ?, ?)',
            [
                $utilisateurId,
                hash('sha256', $jeton),
                $email,
                date('Y-m-d H:i:s', time() + self::DUREE_JETON),
                $maintenant,
            ]
        );

        $lien = rtrim($this->app->request()->getBaseUrl(), '/') . '/reinitialiser/' . $jeton;

        MailSimule::envoyer(
            $email,
            'VetCare — Réinitialisation du mot de passe',
            "Bonjour,\n\nPour choisir un nouveau mot de passe, ouvrez ce lien :\n"
            . $lien
            . "\n\nCe lien expire dans 1 heure et ne sert qu'une fois."
        );

        Journal::noter(
            $this->db,
            $utilisateurId,
            Journal::ACTION_MOT_DE_PASSE_DEMANDE,
            'utilisateur',
            $utilisateurId,
            'Demande de réinitialisation du mot de passe'
        );
    }

    /**
     * Retrouve un jeton utilisable : existant, non utilisé, non expiré.
     *
     * @return array<string, mixed>|null
     */
    private function trouverJetonValide(string $jeton): ?array
    {
        if (preg_match('/^[a-f0-9]{64}$/', $jeton) !== 1) {
            return null;
        }

        $ligne = $this->db->fetchRow(
            'SELECT * FROM jetons_mot_de_passe
             WHERE jeton_hash = ? AND utilise_at IS NULL AND expire_at > ?',
            [hash('sha256', $jeton), date('Y-m-d H:i:s')]
        );

        return $ligne?->getData();
    }

    private function afficherLienInvalide(): void
    {
        $this->app->render('auth/mot_de_passe_invalide', [
            'message' => 'Ce lien est invalide, déjà utilisé ou expiré. Demandez un nouveau lien.',
        ]);
    }

    private function nouveauJetonCsrf(): string
    {
        $jeton = bin2hex(random_bytes(32));

        $this->session->set('csrf_token', $jeton);

        return $jeton;
    }

    private function verifierCsrf(): void
    {
        $sessionToken = $this->session->get('csrf_token');
        $csrfToken = $this->app->request()->data->csrf_token ?? null;

        if (
            !is_string($csrfToken)
            || !is_string($sessionToken)
            || $csrfToken === ''
            || $sessionToken === ''
            || !hash_equals($sessionToken, $csrfToken)
        ) {
            $this->app->halt(403, 'Requête invalide.');
        }
    }
}
