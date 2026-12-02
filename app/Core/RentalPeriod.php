<?php
declare(strict_types=1);
namespace App\Core;

use DateTimeImmutable;
use InvalidArgumentException;

final class RentalPeriod
{
    public function __construct(public readonly DateTimeImmutable $pickup, public readonly DateTimeImmutable $return)
    {
        if ($return <= $pickup) throw new InvalidArgumentException('Return must follow pickup.');
    }

    public function billableDays(): int
    {
        return (int) ceil(($this->return->getTimestamp() - $this->pickup->getTimestamp()) / 86400);
    }

    public function overlaps(self $other): bool
    {
        return $this->pickup < $other->return && $other->pickup < $this->return;
    }
}
