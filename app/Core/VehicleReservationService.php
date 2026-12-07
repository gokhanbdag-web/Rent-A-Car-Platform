<?php
declare(strict_types=1);
namespace App\Core;

use PDO;
use DomainException;
use InvalidArgumentException;

final class VehicleReservationService
{
    public function __construct(private PDO $pdo) {}

    public function hold(int $customerId,int $modelId,RentalPeriod $period,string $requestKey,array $deliveryAddress,array $returnAddress,?string $offerToken=null): array
    {
        if (!preg_match('/^[a-f0-9]{32}$/D',$requestKey)) throw new InvalidArgumentException('Invalid reservation request.');
        if($period->pickup->getTimestamp()<=time()||$period->billableDays()>365)throw new InvalidArgumentException('Invalid rental period.');
        $bounds=RentalAvailability::bounds($period);
        $this->pdo->beginTransaction();
        try {
            // All allocation writers must acquire the model lock before locking units.
            // Locking reads below see committed reservations after competing requests finish.
            $s=$this->pdo->prepare('SELECT id,vendor_id,status,daily_rate,currency FROM vehicle_models WHERE id=? FOR UPDATE');$s->execute([$modelId]);$model=$s->fetch(PDO::FETCH_ASSOC);
            if(!$model||$model['status']!=='published')throw new DomainException('Vehicle is not available.');
            if($model['vendor_id']!==null){
                $s=$this->pdo->prepare('SELECT status FROM vendors WHERE id=? FOR UPDATE');$s->execute([$model['vendor_id']]);
                if($s->fetchColumn()!=='approved')throw new DomainException('Rental partner is not available.');
            }
            $deliveryPolicy=new DeliveryPolicy($this->pdo);
            $delivery=$deliveryPolicy->validatePair((int)($model['vendor_id']??0),$period,$deliveryAddress,$returnAddress);
            $s=$this->pdo->prepare("SELECT id FROM users WHERE id=? AND role='customer' AND status='active' FOR UPDATE");$s->execute([$customerId]);
            if(!$s->fetchColumn())throw new DomainException('Active customer account required.');
            $offer=$offerToken===null?null:(new RentalPriceOffer($this->pdo))->find($customerId,$modelId,$offerToken,true);
            if($offer!==null&&$offerToken!==$requestKey)throw new DomainException('Invalid offer request key.');
            $s=$this->pdo->prepare('SELECT *,expires_at>UTC_TIMESTAMP() AS unexpired FROM vehicle_reservations WHERE customer_id=? AND request_key=? FOR UPDATE');$s->execute([$customerId,$requestKey]);$old=$s->fetch(PDO::FETCH_ASSOC);
            if($old){
                if($offer!==null&&(int)$offer['accepted_reservation_id']!==(int)$old['id'])throw new DomainException('Offer already used.');
                if((int)$old['vehicle_model_id']!==$modelId||$old['pickup_at']!==$bounds[1]||$old['return_at']!==$bounds[0]||$old['status']!=='held'||!(bool)$old['unexpired'])throw new DomainException('Reservation request is no longer valid.');
                $saved=$deliveryPolicy->savedPair((int)$old['id']);
                if($saved['pickup']!==$delivery['pickup']['address']||$saved['return']!==$delivery['return']['address'])throw new DomainException('Reservation address changed. Start a new request.');
                $this->pdo->commit();return $old;
            }
            $s=$this->pdo->prepare("SELECT id FROM fleet_units WHERE vehicle_model_id=? AND status='active' ORDER BY id FOR UPDATE");$s->execute([$modelId]);$units=$s->fetchAll(PDO::FETCH_COLUMN);
            $unitId=null;
            $legacy=$this->pdo->prepare("SELECT id FROM rental_allocations WHERE fleet_unit_id=? AND status NOT IN ('cancelled','rejected','expired','released','completed') AND pickup_at < ? AND return_at > ? LIMIT 1 FOR UPDATE");
            $current=$this->pdo->prepare("SELECT id FROM vehicle_reservations WHERE fleet_unit_id=? AND (status IN ('confirmed','active') OR (status='held' AND expires_at>UTC_TIMESTAMP())) AND pickup_at < ? AND return_at > ? LIMIT 1 FOR UPDATE");
            $maintenance=$this->pdo->prepare('SELECT id FROM fleet_maintenance_blocks WHERE fleet_unit_id=? AND starts_at < ? AND ends_at > ? LIMIT 1 FOR UPDATE');
            foreach($units as $unit){
                $maintenance->execute([$unit,$bounds[0],$bounds[1]]);
                if($maintenance->fetchColumn())continue;
                $legacy->execute([$unit,$bounds[0],$bounds[1]]);
                if($legacy->fetchColumn())continue;
                $current->execute([$unit,$bounds[0],$bounds[1]]);
                if(!$current->fetchColumn()){$unitId=(int)$unit;break;}
            }
            if($unitId===null)throw new DomainException('No fleet unit is available for these times.');
            $rate=(string)$model['daily_rate'];
            $quotes=new RentalQuoteStore($this->pdo);
            if($offer!==null){
                // MySQL JSON can reorder object keys and serialize whole coordinates as integers.
                $payload=$offer['payload'];$quote=$payload['quote'];
                if($offer['accepted_reservation_id']!==null||!(bool)$offer['unexpired']||DeliveryPolicy::address($payload['pickup'])!==$delivery['pickup']['address']||DeliveryPolicy::address($payload['return'])!==$delivery['return']['address']||$quote['pickup']!==$bounds[1]||$quote['return']!==$bounds[0])throw new DomainException('Offer no longer matches reservation.');
                $rate=RentalPricing::money($quote['daily']);
            }else{
                $quote=RentalPricing::quote($period,RentalPricing::cents($rate),$model['currency'],$quotes->rules($modelId,true),$delivery['pickup']['distance'],$delivery['return']['distance']);
            }
            $total=RentalPricing::money($quote['total']);
            $reference=bin2hex(random_bytes(16));
            $s=$this->pdo->prepare("INSERT INTO vehicle_reservations(reference,request_key,customer_id,fleet_unit_id,vehicle_model_id,pickup_at,return_at,billable_days,daily_rate,total,currency,status,expires_at,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,'held',DATE_ADD(UTC_TIMESTAMP(),INTERVAL 15 MINUTE),UTC_TIMESTAMP())");
            $s->execute([$reference,$requestKey,$customerId,$unitId,$modelId,$bounds[1],$bounds[0],$period->billableDays(),$rate,$total,$quote['currency']]);
            $reservationId=(int)$this->pdo->lastInsertId();
            $deliveryPolicy->recordPair($reservationId,$delivery);
            $quotes->append($reservationId,$quote);
            if($offer!==null){$s=$this->pdo->prepare('UPDATE rental_price_offers SET accepted_reservation_id=? WHERE token=?');$s->execute([$reservationId,$offerToken]);}
            $this->pdo->commit();
            return $this->find($customerId,$reference);
        }catch(\Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }

    public function find(int $customerId,string $reference): array
    {
        $s=$this->pdo->prepare("SELECT r.*,v.make,v.model,d.address AS delivery_address,d.distance_km,ret.address AS return_address,ret.distance_km AS return_distance_km,CASE WHEN r.status='held' AND r.expires_at<=UTC_TIMESTAMP() THEN 'expired' ELSE r.status END AS effective_status FROM vehicle_reservations r JOIN vehicle_models v ON v.id=r.vehicle_model_id LEFT JOIN rental_delivery_addresses d ON d.reservation_id=r.id LEFT JOIN rental_return_addresses ret ON ret.reservation_id=r.id WHERE r.customer_id=? AND r.reference=?");
        $s->execute([$customerId,$reference]);$row=$s->fetch(PDO::FETCH_ASSOC);
        if(!$row)throw new DomainException('Reservation not found.');
        $row['quote']=(new RentalQuoteStore($this->pdo))->latest((int)$row['id']);
        return $row;
    }

    public function cancelHold(int $customerId,string $reference): void
    {
        $s=$this->pdo->prepare("UPDATE vehicle_reservations SET status='cancelled' WHERE customer_id=? AND reference=? AND status='held'");
        $s->execute([$customerId,$reference]);
    }
}
