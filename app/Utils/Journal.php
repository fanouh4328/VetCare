<?php

declare(strict_types=1);

namespace App\Utils;

use flight\database\SimplePdo;

/**
 * Journal des actions sensibles : mise à la corbeille, restauration et
 * suppression définitive.
 */
final class Journal
{
    public const ACTION_CORBEILLE = 'corbeille';
    public const ACTION_RESTAURATION = 'restauration';
    public const ACTION_SUPPRESSION_DEFINITIVE = 'suppression_definitive';
    public const ACTION_COMPTE_CREATION = 'compte_creation';
    public const ACTION_COMPTE_MODIFICATION = 'compte_modification';
    public const ACTION_COMPTE_SUPPRESSION = 'compte_suppression';
    public const ACTION_CONNEXION = 'connexion';
    public const ACTION_CONNEXION_ECHEC = 'connexion_echec';
    public const ACTION_DECONNEXION = 'deconnexion';
    public const ACTION_CREATION = 'creation';
    public const ACTION_MODIFICATION = 'modification';
    public const ACTION_MOT_DE_PASSE_DEMANDE = 'mot_de_passe_demande';
    public const ACTION_MOT_DE_PASSE_REINITIALISE = 'mot_de_passe_reinitialise';
    public const ACTION_EMAIL_VERIFICATION_DEMANDE = 'email_verification_demande';
    public const ACTION_EMAIL_VERIFIE = 'email_verifie';

    /**
     * Écrit une ligne dans `journal_actions`.
     */
    public static function noter(
        SimplePdo $db,
        ?int $utilisateurId,
        string $action,
        string $entite,
        int $entiteId,
        ?string $details = null
    ): void {
        $db->runQuery(
            'INSERT INTO journal_actions (utilisateur_id, action, entite, entite_id, details, date_action)
             VALUES (?, ?, ?, ?, ?, ?)',
            [
                $utilisateurId !== null && $utilisateurId > 0 ? $utilisateurId : null,
                $action,
                $entite,
                $entiteId,
                $details,
                date('Y-m-d H:i:s'),
            ]
        );
    }
}
