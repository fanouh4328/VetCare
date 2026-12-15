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
 * @property string      $statut 'brouillon', 'partielle' ou 'payee'
 * @property string      $mode_paiement 'especes', 'mobile_money' ou 'carte'
 * @property string      $date_creation
 */
class Facture extends ActiveRecord
{
    /** Libellés des modes de paiement, par code. */
    /** @var array<string, string> */
    public const MODES_PAIEMENT = [
        'especes' => 'Espèces',
        'mobile_money' => 'Mobile Money',
        'carte' => 'Carte bancaire',
    ];

    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'factures');
    }
}
