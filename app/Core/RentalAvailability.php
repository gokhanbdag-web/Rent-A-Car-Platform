<?php
declare(strict_types=1);
namespace App\Core;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

final class RentalAvailability
{
    public static function period(string $pickup,string $return): RentalPeriod
    {
        $tz=new DateTimeZone('Europe/Istanbul');
        $parse=static function(string $value)use($tz):DateTimeImmutable {
            $d=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$value,$tz);
            if(!$d||$d->format('Y-m-d\TH:i')!==$value)throw new InvalidArgumentException('Enter valid pickup and return times.');
            return $d;
        };
        $period=new RentalPeriod($parse($pickup),$parse($return));
        if($period->pickup<new DateTimeImmutable('now',$tz)||$period->billableDays()>365)throw new InvalidArgumentException('Choose future dates within a 365-day rental period.');
        return $period;
    }

    // The unit alias must be a fixed SQL identifier supplied by the caller.
    public static function freeUnitSql(): string
    {
        return "NOT EXISTS (SELECT 1 FROM rental_allocations a WHERE a.fleet_unit_id=u.id AND a.status NOT IN ('cancelled','rejected','expired','released','completed') AND a.pickup_at < ? AND a.return_at > ?)
          AND NOT EXISTS (SELECT 1 FROM vehicle_reservations r WHERE r.fleet_unit_id=u.id AND (r.status IN ('confirmed','active') OR (r.status='held' AND r.expires_at>UTC_TIMESTAMP())) AND r.pickup_at < ? AND r.return_at > ?) AND NOT EXISTS (SELECT 1 FROM fleet_maintenance_blocks m WHERE m.fleet_unit_id=u.id AND m.starts_at < ? AND m.ends_at > ?)";
    }

    public static function bounds(RentalPeriod $period): array
    {
        $tz=new DateTimeZone('Europe/Istanbul');
        $end=$period->return->setTimezone($tz)->format('Y-m-d H:i:s');
        $start=$period->pickup->setTimezone($tz)->format('Y-m-d H:i:s');
        return [$end,$start,$end,$start,$end,$start];
    }
}
