<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * T2 : règles R1 (saisies) et R2 (dates).
 * Les contrôles renvoient null si tout va bien, sinon le message d'erreur (qui commence par le numéro de la règle).
 */
final class Validation
{
    /** R1 : nom de 1 à 40 caractères, couverts entier de 1 à 50, menu existant. */
    public static function r1(PDO $pdo, string $client, string $couverts, string $menu): ?string
    {
        $longueur = mb_strlen(trim($client));
        if ($longueur < 1 || $longueur > 40) {
            return 'R1 : le nom du client doit compter de 1 à 40 caractères.';
        }

        if (!ctype_digit($couverts) || (int) $couverts < 1 || (int) $couverts > 50) {
            return 'R1 : le nombre de couverts par jour doit être un entier de 1 à 50.';
        }

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE code = :code');
        $stmt->execute([':code' => $menu]);
        if ((int) $stmt->fetchColumn() === 0) {
            return 'R1 : ce menu n\'existe pas.';
        }

        return null;
    }

    /** R2 : dates qui existent, fin pas avant début, 5 jours au plus (premier et dernier compris). */
    public static function r2(string $debut, string $fin): ?string
    {
        if (Dates::valide($debut) === null || Dates::valide($fin) === null) {
            return 'R2 : les dates doivent être au format AAAA-MM-JJ et exister.';
        }
        if ($fin < $debut) {
            return 'R2 : la date de fin ne peut pas être avant la date de début.';
        }
        if (Dates::ecart($debut, $fin) + 1 > 5) {
            return 'R2 : la durée est de 5 jours au plus.';
        }

        return null;
    }
}
