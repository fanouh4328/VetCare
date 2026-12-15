<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * Ligne de prescription liée à une consultation (table `prescriptions`).
 *
 * @property int         $id
 * @property int         $consultation_id
 * @property int|null    $medicament_id
 * @property string      $medicament_nom
 * @property string      $dosage
 * @property string      $frequence
 * @property string      $duree
 * @property int         $quantite
 * @property int         $valide
 * @property int|null    $utilisateur_id
 * @property string      $date_creation
 */
class Prescription extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection PDO / SimplePdo / mysqli connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'prescriptions');
    }
}
