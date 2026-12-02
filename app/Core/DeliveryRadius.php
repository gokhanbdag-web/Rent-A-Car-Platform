<?php
declare(strict_types=1);
namespace App\Core;

use InvalidArgumentException;

final class DeliveryRadius
{
    private static function validate(float $lat, float $lon): void
    {
        if (!is_finite($lat) || !is_finite($lon) || abs($lat) > 90 || abs($lon) > 180) {
            throw new InvalidArgumentException('Invalid address coordinates.');
        }
    }

    public static function distanceKm(float $originLat, float $originLon, float $lat, float $lon): float
    {
        self::validate($originLat, $originLon);
        self::validate($lat, $lon);
        $a = sin(deg2rad($lat - $originLat) / 2) ** 2
            + cos(deg2rad($originLat)) * cos(deg2rad($lat))
            * sin(deg2rad($lon - $originLon) / 2) ** 2;
        return 6371.0088 * 2 * asin(sqrt(max(0.0, min(1.0, $a))));
    }

    public static function allows(float $originLat, float $originLon, float $lat, float $lon, ?float $radiusKm): bool
    {
        $distance = self::distanceKm($originLat, $originLon, $lat, $lon);
        if ($radiusKm === null) return true;
        if (!is_finite($radiusKm) || $radiusKm <= 0) {
            throw new InvalidArgumentException('Delivery radius must be positive.');
        }
        return $distance <= $radiusKm;
    }
}
