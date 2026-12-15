<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * Consultation vétérinaire (table `consultations`).
 *
 * @property int         $id
 * @property int         $animal_id
 * @property int         $utilisateur_id
 * @property string      $date_consultation
 * @property string      $motif
 * @property string|null $symptomes
 * @property string|null $diagnostic
 * @property string|null $traitement
 * @property string|null $notes
 * @property string|null $remarque
 * @property string|null $rappel_date
 * @property float       $prix
 * @property string      $statut
 * @property string      $date_creation
 *
 * @link https://docs.flightphp.com/awesome-plugins/active-record
 */
class Consultation extends ActiveRecord
{
    public const STATUT_EN_ATTENTE = 'en_attente';
    public const STATUT_CONFIRME = 'confirme';
    public const STATUT_EN_COURS = 'en_cours';
    public const STATUT_TERMINE = 'termine';
    public const STATUT_ANNULE = 'annule';
    public const STATUT_ABSENT = 'absent';

    /** Libellés des statuts d'un rendez-vous / d'une consultation, par code. */
    /** @var array<string, string> */
    public const STATUTS = [
        self::STATUT_EN_ATTENTE => 'En attente',
        self::STATUT_CONFIRME => 'Confirmé',
        self::STATUT_EN_COURS => 'En cours',
        self::STATUT_TERMINE => 'Terminé',
        self::STATUT_ANNULE => 'Annulé',
        self::STATUT_ABSENT => 'Absent',
    ];

    /** Statuts qui relèvent du médical : réservés au vétérinaire (et à l'admin). */
    /** @var list<string> */
    public const STATUTS_MEDICAUX = [
        self::STATUT_EN_COURS,
        self::STATUT_TERMINE,
    ];

    /** Statuts administratifs : le secrétaire peut aussi les changer. */
    /** @var list<string> */
    public const STATUTS_ADMINISTRATIFS = [
        self::STATUT_EN_ATTENTE,
        self::STATUT_CONFIRME,
        self::STATUT_ANNULE,
        self::STATUT_ABSENT,
    ];

    /**
     * @param mixed $databaseConnection PDO / SimplePdo / mysqli connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'consultations');
    }
}
