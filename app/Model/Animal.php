<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * Animal de la clinique (table `animaux`).
 *
 * @property int         $id
 * @property int         $proprietaire_id
 * @property string      $nom
 * @property string      $espece
 * @property string|null $race
 * @property string|null $sexe
 * @property string|null $date_naissance
 * @property string|null $photo
 * @property string|null $deleted_at
 * @property string      $date_creation
 *
 * @link https://docs.flightphp.com/awesome-plugins/active-record
 */
class Animal extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection PDO / SimplePdo / mysqli connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'animaux');
    }
}
