<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * Médicament du stock de la clinique (table `medicaments`).
 *
 * @property int         $id
 * @property string      $nom
 * @property string|null $description
 * @property int         $quantite
 * @property int         $seuil_alerte
 * @property float       $prix
 * @property string|null $deleted_at
 * @property string      $date_creation
 *
 * @link https://docs.flightphp.com/awesome-plugins/active-record
 */
class Medicament extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection PDO / SimplePdo / mysqli connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'medicaments');
    }

    /**
     * Vrai quand la quantité est au niveau du seuil ou en dessous.
     */
    public function estEnAlerte(): bool
    {
        return (int) $this->quantite <= (int) $this->seuil_alerte;
    }
}
