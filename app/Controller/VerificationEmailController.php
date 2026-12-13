<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Journal;
use flight\database\SimplePdo;
use flight\Engine;

/**
 * Confirmation d'une adresse e-mail à partir du lien reçu.
 *
 * Le lien fonctionne sans connexion : c'est la preuve que la personne a
 * accès à la boîte aux lettres. Quand une nouvelle adresse est confirmée,
 * elle remplace l'ancienne ; sinon le compte est simplement marqué vérifié.
 */
class VerificationEmailController
{
    private Engine $app;
    private SimplePdo $db;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function confirmer(string $jeton): void
    {
        $ligne = $this->trouverJetonValide($jeton);

        if ($ligne === null) {
            $this->afficher(
                false,
                'Ce lien est invalide, déjà utilisé ou expiré. Demandez un nouveau lien depuis votre profil.'
            );

            return;
        }

        $utilisateurId = (int) $ligne['utilisateur_id'];
        $email = (string) $ligne['email'];
        $maintenant = date('Y-m-d H:i:s');

        $autreCompte = $this->db->fetchRow(
            'SELECT id FROM utilisateurs WHERE email = ? AND id != ?',
            [$email, $utilisateurId]
        );

        if ($autreCompte !== null) {
            $this->fermerJetons($utilisateurId, $maintenant);
            $this->afficher(
                false,
                'Cette adresse est déjà utilisée par un autre compte. Choisissez une autre adresse dans votre profil.'
            );

            return;
        }

        $this->db->runQuery(
            'UPDATE utilisateurs SET email = ?, email_en_attente = NULL, email_verifie_at = ? WHERE id = ?',
            [$email, $maintenant, $utilisateurId]
        );

        $this->fermerJetons($utilisateurId, $maintenant);

        Journal::noter(
            $this->db,
            $utilisateurId,
            Journal::ACTION_EMAIL_VERIFIE,
            'utilisateur',
            $utilisateurId,
            'Adresse vérifiée : ' . $email
        );

        $this->afficher(true, 'Votre adresse e-mail est confirmée : ' . $email . '.');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function trouverJetonValide(string $jeton): ?array
    {
        if (preg_match('/^[a-f0-9]{64}$/', $jeton) !== 1) {
            return null;
        }

        $ligne = $this->db->fetchRow(
            'SELECT * FROM jetons_verification_email
             WHERE jeton_hash = ? AND utilise_at IS NULL AND expire_at > ?',
            [hash('sha256', $jeton), date('Y-m-d H:i:s')]
        );

        return $ligne?->getData();
    }

    private function fermerJetons(int $utilisateurId, string $maintenant): void
    {
        $this->db->runQuery(
            'UPDATE jetons_verification_email SET utilise_at = ? WHERE utilisateur_id = ? AND utilise_at IS NULL',
            [$maintenant, $utilisateurId]
        );
    }

    private function afficher(bool $succes, string $message): void
    {
        $this->app->render('auth/email_verification', [
            'succes' => $succes,
            'message' => $message,
        ]);
    }
}
