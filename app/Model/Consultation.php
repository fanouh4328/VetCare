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
 * @property string|null $diagnostic
 * @property string|null $traitement
 * @property string|null $notes
 * @property float       $prix
 * @property string      $date_creation
 *
 * @link https://docs.flightphp.com/awesome-plugins/active-record
 */
class Consultation extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection PDO / SimplePdo / mysqli connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'consultations');
    }
}
