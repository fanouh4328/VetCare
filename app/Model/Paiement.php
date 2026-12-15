<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * Paiement d'une facture (table `paiements`), partiel ou complet.
 *
 * @property int      $id
 * @property int      $facture_id
 * @property float    $montant
 * @property string   $date_paiement
 * @property string   $mode_paiement 'especes', 'mobile_money' ou 'carte'
 * @property int|null $utilisateur_id
 * @property string   $date_creation
 */
class Paiement extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection PDO / SimplePdo / mysqli connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'paiements');
    }
}
