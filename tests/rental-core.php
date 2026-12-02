<?php
declare(strict_types=1);
require __DIR__ . '/../app/Core/DeliveryRadius.php';
require __DIR__ . '/../app/Core/RentalPeriod.php';
use App\Core\DeliveryRadius;
use App\Core\RentalPeriod;
function check(bool $ok): void { if (!$ok) throw new RuntimeException('Rental core test failed'); }
check(DeliveryRadius::allows(0,0,0,0.17,20));
check(!DeliveryRadius::allows(0,0,0,0.19,20));
check(DeliveryRadius::allows(0,0,0,0.19,null));
$d = DeliveryRadius::distanceKm(0,0,0,0.19);
check(DeliveryRadius::allows(0,0,0,0.19,$d));
try { DeliveryRadius::allows(91,0,0,0,null); throw new RuntimeException('Invalid coordinates accepted'); } catch (InvalidArgumentException $e) {}
$a = new RentalPeriod(new DateTimeImmutable('2026-12-01T10:00:00Z'),new DateTimeImmutable('2026-12-02T11:00:00Z'));
$b = new RentalPeriod($a->return,new DateTimeImmutable('2026-12-03T11:00:00Z'));
check($a->billableDays() === 2);
check(!$a->overlaps($b));
check($a->overlaps($a));
echo "Rental core tests passed\n";
