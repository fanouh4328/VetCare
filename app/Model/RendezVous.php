<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * Rendez-vous vétérinaire (table `rendez_vous`).
 *
 * @property int         $id
 * @property int         $animal_id
 * @property int         $proprietaire_id
 * @property int|null    $veterinaire_id
 * @property string      $date_rdv
 * @property string      $statut
 * @property string|null $motif
 * @property string|null $notes
 * @property string      $date_creation
 */
class RendezVous extends ActiveRecord
{
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'rendez_vous');
    }
}