<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Envoi d'e-mail simulé.
 *
 * VetCare n'a pas encore de serveur d'envoi : chaque message est écrit dans
 * `app/log/mails.log`. Le fichier est ignoré par Git. Les tests changent
 * `MailSimule::$repertoire` pour écrire dans un dossier temporaire.
 */
final class MailSimule
{
    public static string $repertoire = '';

    public static function envoyer(string $destinataire, string $sujet, string $message): void
    {
        $repertoire = self::$repertoire !== ''
            ? self::$repertoire
            : dirname(__DIR__) . DIRECTORY_SEPARATOR . 'log';

        if (!is_dir($repertoire)) {
            mkdir($repertoire, 0775, true);
        }

        $ligne = '[' . date('Y-m-d H:i:s') . '] À : ' . $destinataire . PHP_EOL
            . 'Sujet : ' . $sujet . PHP_EOL
            . $message . PHP_EOL
            . str_repeat('-', 60) . PHP_EOL;

        file_put_contents($repertoire . DIRECTORY_SEPARATOR . 'mails.log', $ligne, FILE_APPEND);
    }
}
