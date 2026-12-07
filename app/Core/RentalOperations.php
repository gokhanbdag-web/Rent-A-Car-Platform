<?php
declare(strict_types=1);
namespace App\Core;

use PDO;
use DomainException;
use InvalidArgumentException;
use DateTimeImmutable;
use DateTimeZone;

/** Administrative operations share the allocation service's model -> unit lock order. */
final class RentalOperations
{
    public function __construct(private PDO $pdo) {}

    private function transaction(callable $callback): mixed
    {
        $this->pdo->beginTransaction();
        try { $result=$callback();$this->pdo->commit();return $result; }
        catch(\Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }

    private function lockUnit(int $modelId,int $unitId): array
    {
        $s=$this->pdo->prepare('SELECT id,status,vendor_id FROM vehicle_models WHERE id=? FOR UPDATE');
        $s->execute([$modelId]);$model=$s->fetch(PDO::FETCH_ASSOC);
        if(!$model)throw new DomainException('Vehicle model not found.');
        $s=$this->pdo->prepare('SELECT id,status FROM fleet_units WHERE id=? AND vehicle_model_id=? FOR UPDATE');
        $s->execute([$unitId,$modelId]);$unit=$s->fetch(PDO::FETCH_ASSOC);
        if(!$unit)throw new DomainException('Fleet unit not found.');
        return [$model,$unit];
    }

    private function lockReservation(string $reference): array
    {
        $s=$this->pdo->prepare('SELECT vehicle_model_id,fleet_unit_id FROM vehicle_reservations WHERE reference=?');
        $s->execute([$reference]);$hint=$s->fetch(PDO::FETCH_ASSOC);
        if(!$hint)throw new DomainException('Reservation not found.');
        [$model,$unit]=$this->lockUnit((int)$hint['vehicle_model_id'],(int)$hint['fleet_unit_id']);
        $s=$this->pdo->prepare('SELECT *,expires_at>UTC_TIMESTAMP() AS unexpired FROM vehicle_reservations WHERE reference=? FOR UPDATE');
        $s->execute([$reference]);$r=$s->fetch(PDO::FETCH_ASSOC);
        if(!$r||(int)$r['fleet_unit_id']!==(int)$unit['id'])throw new DomainException('Reservation changed.');
        return [$r,$model,$unit];
    }

    private function assertFree(int $unitId,string $start,string $end,int $exclude=0): void
    {
        $queries=[
            ["SELECT id FROM rental_allocations WHERE fleet_unit_id=? AND status NOT IN ('cancelled','rejected','expired','released','completed') AND pickup_at < ? AND return_at > ? LIMIT 1 FOR UPDATE",[$unitId,$end,$start]],
            ["SELECT id FROM vehicle_reservations WHERE fleet_unit_id=? AND id<>? AND (status IN ('confirmed','active') OR (status='held' AND expires_at>UTC_TIMESTAMP())) AND pickup_at < ? AND return_at > ? LIMIT 1 FOR UPDATE",[$unitId,$exclude,$end,$start]],
            ['SELECT id FROM fleet_maintenance_blocks WHERE fleet_unit_id=? AND starts_at < ? AND ends_at > ? LIMIT 1 FOR UPDATE',[$unitId,$end,$start]],
        ];
        foreach($queries as [$sql,$params]){$s=$this->pdo->prepare($sql);$s->execute($params);if($s->fetchColumn())throw new DomainException('The requested period conflicts with an existing allocation or maintenance block.');}
    }

    public function confirm(string $reference): void
    {
        $this->transaction(function()use($reference):void{
            [$r,$model,$unit]=$this->lockReservation($reference);
            if($r['status']==='confirmed')return;
            if($r['status']!=='held'||!(bool)$r['unexpired']||$model['status']!=='published'||$unit['status']!=='active')throw new DomainException('Only a valid available hold can be confirmed.');
            if($r['pickup_at']<=(new DateTimeImmutable('now',new DateTimeZone('Europe/Istanbul')))->format('Y-m-d H:i:s'))throw new DomainException('Pickup time has passed.');
            if($model['vendor_id']!==null){$s=$this->pdo->prepare('SELECT status FROM vendors WHERE id=? FOR UPDATE');$s->execute([$model['vendor_id']]);if($s->fetchColumn()!=='approved')throw new DomainException('Rental partner is unavailable.');}
            (new DeliveryPolicy($this->pdo))->revalidate((int)($model['vendor_id']??0),$r);
            $this->assertFree((int)$unit['id'],$r['pickup_at'],$r['return_at'],(int)$r['id']);
            $s=$this->pdo->prepare("UPDATE vehicle_reservations SET status='confirmed' WHERE id=?");$s->execute([$r['id']]);
        });
    }

    public function cancel(string $reference): void
    {
        $this->transaction(function()use($reference):void{
            [$r]=$this->lockReservation($reference);
            if(!in_array($r['status'],['held','confirmed','cancelled'],true))throw new DomainException('Reservation cannot be cancelled.');
            $s=$this->pdo->prepare("UPDATE vehicle_reservations SET status='cancelled' WHERE id=?");$s->execute([$r['id']]);
        });
    }

    public function extend(string $reference,string $return): void
    {
        $this->transaction(function()use($reference,$return):void{
            [$r,$model,$unit]=$this->lockReservation($reference);
            if(!in_array($r['status'],['confirmed','active'],true)||$unit['status']!=='active')throw new DomainException('Reservation cannot be extended.');
            $tz=new DateTimeZone('Europe/Istanbul');
            $end=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$return,$tz);
            if(!$end||$end->format('Y-m-d\TH:i')!==$return||$end->format('Y-m-d H:i:s')<=$r['return_at'])throw new InvalidArgumentException('New return must follow current return.');
            $period=new RentalPeriod(new DateTimeImmutable($r['pickup_at'],$tz),$end);
            if($period->billableDays()>365)throw new InvalidArgumentException('Maximum rental duration is 365 days.');
            $policy=(new DeliveryPolicy($this->pdo))->get((int)($model['vendor_id']??0),true);
            if(!$policy)throw new DomainException('Delivery settings unavailable.');
            DeliveryPolicy::assertTime($policy,$end);
            $pair=(new DeliveryPolicy($this->pdo))->savedPair((int)$r['id']);
            if(!DeliveryPolicy::distance($policy,$pair['return'])['allowed'])throw new DomainException('Return address is outside the current delivery radius.');
            $endSql=$end->format('Y-m-d H:i:s');
            $this->assertFree((int)$unit['id'],$r['return_at'],$endSql,(int)$r['id']);
            $s=$this->pdo->prepare('SELECT reservation_id FROM rental_mileage_assessments WHERE reservation_id=? FOR UPDATE');$s->execute([$r['id']]);
            if($s->fetchColumn())throw new DomainException('A mileage assessment already exists.');
            $quotes=new RentalQuoteStore($this->pdo);
            $old=$quotes->latest((int)$r['id'],true);
            if(!$old)throw new DomainException('Legacy reservation has no frozen quote. Review it manually before extending.');
            $quote=RentalPricing::quote($period,$old['daily'],$old['currency'],$old['rules'],$old['pickup_km'],$old['return_km'],$old['coupon']??null);
            $total=RentalPricing::money($quote['total']);
            $quotes->append((int)$r['id'],$quote);
            $s=$this->pdo->prepare('UPDATE vehicle_reservations SET return_at=?,billable_days=?,total=? WHERE id=?');$s->execute([$endSql,$period->billableDays(),$total,$r['id']]);
        });
    }

    public function assessMileage(string $reference,int $pickup,int $return): array
    {
        return $this->transaction(function()use($reference,$pickup,$return):array{
            [$r]=$this->lockReservation($reference);
            if(!in_array($r['status'],['confirmed','active','completed'],true)||$r['return_at']>(new DateTimeImmutable('now',new DateTimeZone('Europe/Istanbul')))->format('Y-m-d H:i:s'))throw new DomainException('Mileage assessment is available after the scheduled return.');
            $s=$this->pdo->prepare('SELECT pickup_odometer,return_odometer,assessment FROM rental_mileage_assessments WHERE reservation_id=? FOR UPDATE');$s->execute([$r['id']]);$old=$s->fetch(PDO::FETCH_ASSOC);
            if($old){
                if((int)$old['pickup_odometer']!==$pickup||(int)$old['return_odometer']!==$return)throw new DomainException('Mileage already assessed. Review manually.');
                $assessment=json_decode($old['assessment'],true,512,JSON_THROW_ON_ERROR);
                ksort($assessment);
                return $assessment;
            }
            $quote=(new RentalQuoteStore($this->pdo))->latest((int)$r['id'],true);
            if(!$quote)throw new DomainException('No frozen mileage tariff.');
            $assessment=RentalMileage::calculate($quote,$pickup,$return);
            // MySQL JSON object key order is not stable across persistence.
            ksort($assessment);
            $s=$this->pdo->prepare('INSERT INTO rental_mileage_assessments(reservation_id,pickup_odometer,return_odometer,assessment,created_at) VALUES (?,?,?,?,UTC_TIMESTAMP())');$s->execute([$r['id'],$pickup,$return,json_encode($assessment,JSON_THROW_ON_ERROR)]);
            return $assessment;
        });
    }

    public function block(int $modelId,int $unitId,RentalPeriod $period,string $reason): int
    {
        $reason=trim($reason);
        if($reason===''||mb_strlen($reason)>200)throw new InvalidArgumentException('Enter a maintenance reason.');
        return $this->transaction(function()use($modelId,$unitId,$period,$reason):int{
            $this->lockUnit($modelId,$unitId);
            $bounds=RentalAvailability::bounds($period);
            $this->assertFree($unitId,$bounds[1],$bounds[0]);
            $s=$this->pdo->prepare('INSERT INTO fleet_maintenance_blocks(fleet_unit_id,starts_at,ends_at,reason,created_at) VALUES (?,?,?,?,UTC_TIMESTAMP())');
            $s->execute([$unitId,$bounds[1],$bounds[0],$reason]);return (int)$this->pdo->lastInsertId();
        });
    }

    public function removeBlock(int $id): void
    {
        $this->transaction(function()use($id):void{
            $s=$this->pdo->prepare('SELECT b.fleet_unit_id,u.vehicle_model_id FROM fleet_maintenance_blocks b JOIN fleet_units u ON u.id=b.fleet_unit_id WHERE b.id=?');$s->execute([$id]);$row=$s->fetch(PDO::FETCH_ASSOC);
            if(!$row)throw new DomainException('Maintenance block not found.');
            $this->lockUnit((int)$row['vehicle_model_id'],(int)$row['fleet_unit_id']);
            $s=$this->pdo->prepare('DELETE FROM fleet_maintenance_blocks WHERE id=?');$s->execute([$id]);
        });
    }
}
