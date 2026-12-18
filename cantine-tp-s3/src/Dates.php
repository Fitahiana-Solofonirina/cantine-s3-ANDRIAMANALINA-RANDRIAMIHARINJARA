<?php

declare(strict_types=1);

namespace App;

use DateTime;

/**
 * Outils de dates partagés par les règles. Aucune lecture de l'horloge : les dates viennent du formulaire.
 */
final class Dates
{
    /** Renvoie un DateTime si $texte est une date AAAA-MM-JJ qui existe vraiment, sinon null. */
    public static function valide(string $texte): ?DateTime
    {
        $d = DateTime::createFromFormat('!Y-m-d', $texte);

        return ($d !== false && $d->format('Y-m-d') === $texte) ? $d : null;
    }

    /** Nombre de jours entre deux dates AAAA-MM-JJ (négatif si $b est avant $a). */
    public static function ecart(string $a, string $b): int
    {
        return (int) (new DateTime($a))->diff(new DateTime($b))->format('%r%a');
    }
}
