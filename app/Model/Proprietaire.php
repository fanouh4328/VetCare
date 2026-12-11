<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * @property int $id
 * @property string $nom
 * @property string $prenom
 * @property string|null $telephone
 * @property string|null $email
 * @property string|null $adresse
 * @property string|null $photo
 * @property string|null $deleted_at
 * @property string $date_creation
 */
class Proprietaire extends ActiveRecord
{
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'proprietaires');
    }
}

