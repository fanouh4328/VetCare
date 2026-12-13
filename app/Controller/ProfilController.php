<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\PhotoStorage;
use App\Utils\VerificationEmail;
use flight\Engine;
use flight\database\SimplePdo;
use flight\net\Request;
use flight\net\UploadedFile;
use flight\Session;

class ProfilController
{
    private Engine $app;
    private SimplePdo $db;
    private Session $session;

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
        $utilisateurSession = $this->session->get('utilisateur');

        if (!is_array($utilisateurSession) || !isset($utilisateurSession['id'])) {
            $this->app->redirect('/login');
            return;
        }

        $utilisateur = $this->db->fetchRow(
            'SELECT id, nom, prenom, email, role, photo, email_verifie_at, email_en_attente, date_creation
             FROM utilisateurs WHERE id = ?',
            [$utilisateurSession['id']]
        );

        if (!$utilisateur) {
            $this->app->halt(404, 'Utilisateur introuvable.');
            return;
        }

        $csrfToken = bin2hex(random_bytes(32));
        $this->session->set('csrf_token', $csrfToken);

        $this->app->render('profil/index', [
            'utilisateur' => $utilisateur->getData(),
            'csrfToken' => $csrfToken,
        ]);
    }

    /**
     * Enregistre uniquement les informations personnelles et la photo.
     * Le mot de passe n'est pas touché par ce formulaire.
     */
    public function updateInfos(): void
    {
        $this->verifierToken();

        $id = $this->utilisateurConnecte();

        if ($id === null) {
            return;
        }

        $request = $this->app->request();
        $data = $request->data;

        $utilisateur = $this->db->fetchRow(
            'SELECT * FROM utilisateurs WHERE id = ?',
            [$id]
        );

        if (!$utilisateur) {
            $this->app->halt(404, 'Utilisateur introuvable.');
            return;
        }

        $ancienUtilisateur = $utilisateur->getData();

        $nom = trim((string) ($data->nom ?? ''));
        $prenom = trim((string) ($data->prenom ?? ''));
        $email = trim((string) ($data->email ?? ''));

        if ($nom === '' || $prenom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->app->halt(400, 'Veuillez vérifier les champs obligatoires.');
            return;
        }

        $emailExistant = $this->db->fetchRow(
            'SELECT id FROM utilisateurs WHERE (email = ? OR email_en_attente = ?) AND id != ?',
            [$email, $email, $id]
        );

        if ($emailExistant) {
            $this->app->halt(400, 'Cette adresse email est déjà utilisée.');
            return;
        }

        $emailActuel = (string) ($ancienUtilisateur['email'] ?? '');
        $emailEnAttente = $ancienUtilisateur['email_en_attente'] ?? null;
        $emailChange = $email !== $emailActuel;

        $donnees = [
            'nom' => $nom,
            'prenom' => $prenom,
        ];

        if ($emailChange) {
            // La nouvelle adresse reste en attente jusqu'au clic sur le lien reçu.
            $donnees['email_en_attente'] = $email;
        } elseif (is_string($emailEnAttente) && $emailEnAttente !== '') {
            $donnees['email_en_attente'] = null;
        }

        // Photo de profil : nouvelle image ou conservation de l'ancienne
        [$cheminPhoto, $erreurPhoto] = PhotoStorage::enregistrer(
            $this->photoEnvoyee($request),
            'utilisateurs'
        );

        if ($erreurPhoto !== null) {
            $this->app->halt(400, $erreurPhoto);
            return;
        }

        if ($cheminPhoto !== null) {
            $anciennePhoto = $ancienUtilisateur['photo'] ?? null;

            if (is_string($anciennePhoto)) {
                PhotoStorage::supprimer($anciennePhoto);
            }

            $donnees['photo'] = $cheminPhoto;
        }

        $this->db->update('utilisateurs', $donnees, 'id = ?', [$id]);

        if ($emailChange) {
            VerificationEmail::demander(
                $this->db,
                $this->app->request()->getBaseUrl(),
                $id,
                $email,
                $id
            );
        }

        // Mise à jour de la session sans modifier le rôle
        $this->session->set('utilisateur', [
            'id' => $id,
            'nom' => $nom,
            'prenom' => $prenom,
            'role' => $ancienUtilisateur['role'],
            'photo' => $donnees['photo'] ?? ($ancienUtilisateur['photo'] ?? null),
        ]);

        $this->app->redirect('/profil');
    }

    /**
     * Enregistre uniquement le nouveau mot de passe.
     * Les informations personnelles ne sont pas touchées par ce formulaire.
     */
    public function updateMotDePasse(): void
    {
        $this->verifierToken();

        $id = $this->utilisateurConnecte();

        if ($id === null) {
            return;
        }

        $data = $this->app->request()->data;

        $utilisateur = $this->db->fetchRow(
            'SELECT * FROM utilisateurs WHERE id = ?',
            [$id]
        );

        if (!$utilisateur) {
            $this->app->halt(404, 'Utilisateur introuvable.');
            return;
        }

        $ancienUtilisateur = $utilisateur->getData();

        $ancienMotDePasse = (string) ($data->ancien_mot_de_passe ?? '');
        $nouveauMotDePasse = (string) ($data->nouveau_mot_de_passe ?? '');
        $confirmationMotDePasse = (string) ($data->confirmation_mot_de_passe ?? '');

        if (
            $ancienMotDePasse === ''
            || $nouveauMotDePasse === ''
            || $confirmationMotDePasse === ''
        ) {
            $this->app->halt(400, 'Veuillez remplir les trois champs du mot de passe.');
            return;
        }

        if (!password_verify($ancienMotDePasse, (string) $ancienUtilisateur['mot_de_passe'])) {
            $this->app->halt(400, 'Ancien mot de passe incorrect.');
            return;
        }

        if (strlen($nouveauMotDePasse) < 8) {
            $this->app->halt(400, 'Le nouveau mot de passe doit contenir au moins 8 caractères.');
            return;
        }

        if ($nouveauMotDePasse !== $confirmationMotDePasse) {
            $this->app->halt(400, 'Les mots de passe ne correspondent pas.');
            return;
        }

        $this->db->update(
            'utilisateurs',
            ['mot_de_passe' => password_hash($nouveauMotDePasse, PASSWORD_DEFAULT)],
            'id = ?',
            [$id]
        );

        $this->session->regenerate();

        $this->app->redirect('/profil');
    }

    /**
     * Renvoie le lien de vérification vers l'adresse en attente ou actuelle.
     */
    public function renvoyerVerification(): void
    {
        $this->verifierToken();

        $id = $this->utilisateurConnecte();

        if ($id === null) {
            return;
        }

        $utilisateur = $this->db->fetchRow(
            'SELECT email, email_en_attente FROM utilisateurs WHERE id = ?',
            [$id]
        );

        if (!$utilisateur) {
            $this->app->halt(404, 'Utilisateur introuvable.');
            return;
        }

        $donnees = $utilisateur->getData();
        $email = (string) ($donnees['email_en_attente'] ?? $donnees['email'] ?? '');

        VerificationEmail::demander(
            $this->db,
            $this->app->request()->getBaseUrl(),
            $id,
            $email,
            $id
        );

        $this->app->redirect('/profil');
    }

    /**
     * Vérifie le jeton CSRF du formulaire envoyé.
     */
    private function verifierToken(): void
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

    /**
     * Retourne l'identifiant de l'utilisateur connecté, ou redirige vers le login.
     */
    private function utilisateurConnecte(): ?int
    {
        $utilisateurSession = $this->session->get('utilisateur');

        if (!is_array($utilisateurSession) || !isset($utilisateurSession['id'])) {
            $this->app->redirect('/login');

            return null;
        }

        return (int) $utilisateurSession['id'];
    }

    private function photoEnvoyee(Request $request): ?UploadedFile
    {
        $fichiers = $request->getUploadedFiles();
        $fichier = $fichiers['photo'] ?? null;

        return $fichier instanceof UploadedFile ? $fichier : null;
    }
}
