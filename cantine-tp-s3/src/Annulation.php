<?php

declare(strict_types=1);

namespace App;

/**
 * T6 : règle R8 (remboursement selon le temps restant avant le premier repas).
 */
final class Annulation
{
    /** Pourcentage remboursé selon l'écart, ou null si l'annulation est refusée (réservation déjà commencée). */
    public static function pourcentage(int $ecart): ?int
    {
        if ($ecart < 0) {
            return null;
        }

        return match (true) {
            $ecart >= 7 => 100,
            $ecart >= 3 => 50,
            default => 0,
        };
    }
}
