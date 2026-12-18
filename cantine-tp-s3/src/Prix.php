<?php

declare(strict_types=1);

namespace App;

/**
 * T5 : règles R5 (base et majoration express), R6 (remise grand groupe) et R7 (arrondi).
 * Entiers uniquement : jamais de nombre à virgule ni de round().
 */
final class Prix
{
    /**
     * @param int $prixCouvert prix d'un couvert (table menus)
     * @param int $couverts    couverts par jour
     * @param int $nbJours     nombre de jours, premier et dernier compris
     * @param int $ecart       jours entre la date du jour et le premier jour
     */
    public static function montant(int $prixCouvert, int $couverts, int $nbJours, int $ecart): int
    {
        $repas = $couverts * $nbJours;
        $montant = $repas * $prixCouvert;                       // R5 : base

        if ($ecart >= 2 && $ecart <= 4) {                       // R5 : majoration express de 10 %
            $montant += intdiv($montant * 10, 100);
        }
        if ($repas >= 100) {                                    // R6 : remise de 10 % après la majoration
            $montant -= intdiv($montant * 10, 100);
        }

        return intdiv($montant + 99, 100) * 100;                // R7 : centaine supérieure
    }
}
