<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * Facture de la clinique (table `factures`).
 *
 * @property int         $id
 * @property string      $numero
 * @property int|null    $consultation_id
 * @property int|null    $proprietaire_id
 * @property string      $date_facture
 * @property float       $total
 * @property string      $statut
 * @property string      $date_creation
 */
class Facture extends ActiveRecord
{
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'factures');
    }
}
