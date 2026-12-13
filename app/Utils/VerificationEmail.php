<?php

declare(strict_types=1);

namespace App\Utils;

use flight\database\SimplePdo;

/**
 * Envoi d'un lien de vérification d'adresse e-mail.
 *
 * La base ne garde que l'empreinte SHA-256 du jeton. Le lien en clair part
 * par le courriel simulé (`MailSimule`) et vaut 24 heures, une seule fois.
 */
final class VerificationEmail
{
    public const DUREE_JETON = 86400;

    /**
     * Crée un jeton de vérification, envoie le lien et écrit le journal.
     */
    public static function demander(
        SimplePdo $db,
        string $baseUrl,
        int $utilisateurId,
        string $email,
        ?int $auteurId = null
    ): void {
        if ($utilisateurId <= 0 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return;
        }

        $maintenant = date('Y-m-d H:i:s');

        // Un seul lien actif par compte : les anciens sont fermés.
        $db->runQuery(
            'UPDATE jetons_verification_email SET utilise_at = ? WHERE utilisateur_id = ? AND utilise_at IS NULL',
            [$maintenant, $utilisateurId]
        );

        $jeton = bin2hex(random_bytes(32));

        $db->runQuery(
            'INSERT INTO jetons_verification_email (utilisateur_id, jeton_hash, email, expire_at, date_creation)
             VALUES (?, ?, ?, ?, ?)',
            [
                $utilisateurId,
                hash('sha256', $jeton),
                $email,
                date('Y-m-d H:i:s', time() + self::DUREE_JETON),
                $maintenant,
            ]
        );

        $lien = rtrim($baseUrl, '/') . '/verifier-email/' . $jeton;

        MailSimule::envoyer(
            $email,
            'VetCare — Vérification de votre adresse e-mail',
            "Bonjour,\n\nPour confirmer cette adresse e-mail, ouvrez ce lien :\n"
            . $lien
            . "\n\nCe lien expire dans 24 heures et ne sert qu'une fois."
        );

        Journal::noter(
            $db,
            $auteurId ?? $utilisateurId,
            Journal::ACTION_EMAIL_VERIFICATION_DEMANDE,
            'utilisateur',
            $utilisateurId,
            'Adresse à vérifier : ' . $email
        );
    }
}
