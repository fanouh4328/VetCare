<?php

declare(strict_types=1);

namespace App\Utils;

use flight\net\UploadedFile;

/**
 * Enregistrement et suppression des photos envoyées par formulaire.
 *
 * Le nom stocké en base est un chemin relatif au dossier public/uploads,
 * par exemple "proprietaires/3f2a....jpg".
 */
final class PhotoStorage
{
    private const TAILLE_MAX = 2097152; // 2 Mo

    /** @var array<string, string> */
    private const TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    /**
     * Enregistre une image et renvoie son chemin relatif.
     *
     * @return array{0: string|null, 1: string|null} [chemin, message d'erreur]
     */
    public static function enregistrer(?UploadedFile $fichier, string $sousDossier): array
    {
        if ($fichier === null || $fichier->getError() === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }

        if ($fichier->getError() !== UPLOAD_ERR_OK) {
            return [null, "L'image n'a pas pu être envoyée."];
        }

        if ($fichier->getSize() > self::TAILLE_MAX) {
            return [null, "L'image ne doit pas dépasser 2 Mo."];
        }

        $infos = @getimagesize($fichier->getTempName());
        $type = $infos !== false ? (string) $infos['mime'] : '';

        if (!isset(self::TYPES[$type])) {
            return [null, "Format d'image non accepté (JPG, PNG, WEBP ou GIF)."];
        }

        $dossier = self::dossier($sousDossier);

        if (!is_dir($dossier) && !mkdir($dossier, 0775, true) && !is_dir($dossier)) {
            return [null, "Dossier d'images indisponible."];
        }

        $nom = bin2hex(random_bytes(12)) . '.' . self::TYPES[$type];
        $cible = $dossier . '/' . $nom;
        $source = $fichier->getTempName();

        $deplace = is_uploaded_file($source)
            ? move_uploaded_file($source, $cible)
            : rename($source, $cible);

        if ($deplace === false) {
            return [null, "Enregistrement de l'image impossible."];
        }

        return [$sousDossier . '/' . $nom, null];
    }

    /**
     * Supprime une image stockée dans public/uploads.
     */
    public static function supprimer(?string $chemin): void
    {
        if ($chemin === null || $chemin === '' || str_contains($chemin, '..')) {
            return;
        }

        $cible = self::dossier('') . '/' . $chemin;

        if (is_file($cible)) {
            @unlink($cible);
        }
    }

    private static function dossier(string $sousDossier): string
    {
        $racine = dirname(__DIR__, 2) . '/public/uploads';

        return $sousDossier === '' ? $racine : $racine . '/' . $sousDossier;
    }
}
