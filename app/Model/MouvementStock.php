<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * Mouvement de stock : entrée ou sortie d'un médicament (table `mouvements_stock`).
 *
 * @property int    $id
 * @property int    $medicament_id
 * @property string $type 'entree' ou 'sortie'
 * @property int    $quantite
 * @property string $date_mouvement
 * @property int    $utilisateur_id
 *
 * @link https://docs.flightphp.com/awesome-plugins/active-record
 */
class MouvementStock extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection PDO / SimplePdo / mysqli connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'mouvements_stock');
    }
}
