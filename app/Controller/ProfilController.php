<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\PhotoStorage;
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
            'SELECT id, nom, prenom, email, role, photo, date_creation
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

    public function update(): void
    {
        $request = $this->app->request();
        $data = $request->data;

        // Vérification du token CSRF
        $sessionToken = $this->session->get('csrf_token');
        $csrfToken = $data->csrf_token ?? null;

        if (
            !is_string($csrfToken) ||
            !is_string($sessionToken) ||
            $csrfToken === '' ||
            $sessionToken === '' ||
            !hash_equals($sessionToken, $csrfToken)
        ) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        // Vérification de la connexion
        $utilisateurSession = $this->session->get('utilisateur');

        if (!is_array($utilisateurSession) || !isset($utilisateurSession['id'])) {
            $this->app->redirect('/login');
            return;
        }

        $id = (int) $utilisateurSession['id'];

        // Récupération de l'utilisateur
        $utilisateur = $this->db->fetchRow(
            'SELECT * FROM utilisateurs WHERE id = ?',
            [$id]
        );

        if (!$utilisateur) {
            $this->app->halt(404, 'Utilisateur introuvable.');
            return;
        }

        $ancienUtilisateur = $utilisateur->getData();

        // Validation des informations personnelles
        $nom = trim((string) ($data->nom ?? ''));
        $prenom = trim((string) ($data->prenom ?? ''));
        $email = trim((string) ($data->email ?? ''));

        if ($nom === '' || $prenom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->app->halt(400, 'Veuillez vérifier les champs obligatoires.');
            return;
        }

        // Vérification de l'unicité de l'email
        $emailExistant = $this->db->fetchRow(
            'SELECT id FROM utilisateurs WHERE email = ? AND id != ?',
            [$email, $id]
        );

        if ($emailExistant) {
            $this->app->halt(400, 'Cette adresse email est déjà utilisée.');
            return;
        }

        $donnees = [
            'nom' => $nom,
            'prenom' => $prenom,
            'email' => $email,
        ];

        // Récupération des champs du mot de passe
        $ancienMotDePasse = (string) ($data->ancien_mot_de_passe ?? '');
        $nouveauMotDePasse = (string) ($data->nouveau_mot_de_passe ?? '');
        $confirmationMotDePasse = (string) ($data->confirmation_mot_de_passe ?? '');

        // Vérification des trois champs du mot de passe
        $champsMotDePasseRemplis = (
            $ancienMotDePasse !== ''
            || $nouveauMotDePasse !== ''
            || $confirmationMotDePasse !== ''
        );

        $changementMotDePasse = $champsMotDePasseRemplis;

        if ($changementMotDePasse) {
            if (
                $ancienMotDePasse === ''
                || $nouveauMotDePasse === ''
                || $confirmationMotDePasse === ''
            ) {
                $this->app->halt(400, 'Veuillez remplir les trois champs du mot de passe.');
                return;
            }

            // Vérification de l'ancien mot de passe
            if (!password_verify($ancienMotDePasse, (string) $ancienUtilisateur['mot_de_passe'])) {
                $this->app->halt(400, 'Ancien mot de passe incorrect.');
                return;
            }

            // Vérification de la longueur du nouveau mot de passe
            if (strlen($nouveauMotDePasse) < 8) {
                $this->app->halt(400, 'Le nouveau mot de passe doit contenir au moins 8 caractères.');
                return;
            }

            // Vérification de la confirmation
            if ($nouveauMotDePasse !== $confirmationMotDePasse) {
                $this->app->halt(400, 'Les mots de passe ne correspondent pas.');
                return;
            }

            // Hachage du nouveau mot de passe
            $donnees['mot_de_passe'] = password_hash($nouveauMotDePasse, PASSWORD_DEFAULT);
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

        // Mise à jour de la base de données
        $this->db->update('utilisateurs', $donnees, 'id = ?', [$id]);

        // Mise à jour de la session sans modifier le rôle
        $this->session->set('utilisateur', [
            'id' => $id,
            'nom' => $nom,
            'prenom' => $prenom,
            'role' => $ancienUtilisateur['role'],
            'photo' => $donnees['photo'] ?? ($ancienUtilisateur['photo'] ?? null),
        ]);

        // Régénération de la session si le mot de passe a changé
        if ($changementMotDePasse) {
            $this->session->regenerate();
        }

        $this->app->redirect('/profil');
    }

    private function photoEnvoyee(Request $request): ?UploadedFile
    {
        $fichiers = $request->getUploadedFiles();
        $fichier = $fichiers['photo'] ?? null;

        return $fichier instanceof UploadedFile ? $fichier : null;
    }
}
