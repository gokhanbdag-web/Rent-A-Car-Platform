<?php
declare(strict_types=1);
namespace App\Core;

use DomainException;
use InvalidArgumentException;

final class RentalMileage
{
    public static function calculate(array $quote,int $pickup,int $return): array
    {
        if($pickup<0||$return<$pickup||$return>4294967295)throw new InvalidArgumentException('Invalid odometer readings.');
        $driven=$return-$pickup;
        $included=$quote['included_km'];
        $excess=$included===null?0:max(0,$driven-$included);
        $rate=$quote['extra_km_rate'];
        if($excess>0&&$rate>intdiv(RentalPricing::MAX_CENTS,$excess))throw new DomainException('Mileage charge exceeds supported limit.');
        $subtotal=$excess*$rate;
        $tax=intdiv($subtotal*$quote['rules']['tax_bp']+5000,10000);
        if($subtotal+$tax>RentalPricing::MAX_CENTS)throw new DomainException('Mileage charge exceeds supported limit.');
        return ['driven_km'=>$driven,'included_km'=>$included,'excess_km'=>$excess,'rate'=>$rate,'subtotal'=>$subtotal,'tax'=>$tax,'total'=>$subtotal+$tax,'currency'=>$quote['currency']];
    }
}
