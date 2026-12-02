<?php

declare(strict_types=1);

namespace App\Core;

final class Geo
{
    /** Distância em km entre dois pontos (fórmula de Haversine). */
    public static function distanciaKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $raioTerra = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $raioTerra * asin(min(1.0, sqrt($a)));
    }
}
