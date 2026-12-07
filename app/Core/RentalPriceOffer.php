<?php
declare(strict_types=1);
namespace App\Core;

use PDO;
use DomainException;
use DateTimeImmutable;
use DateTimeZone;

final class RentalPriceOffer
{
    public function __construct(private PDO $pdo) {}

    public function create(int $customerId,int $modelId,RentalPeriod $period,array $pickup,array $return,string $coupon): array
    {
        $this->pdo->beginTransaction();
        try{
            $s=$this->pdo->prepare("SELECT id,vendor_id,daily_rate,currency FROM vehicle_models WHERE id=? AND status='published' FOR UPDATE");
            $s->execute([$modelId]);$model=$s->fetch(PDO::FETCH_ASSOC);
            if(!$model)throw new DomainException('Vehicle not available.');
            if($model['vendor_id']!==null){
                $s=$this->pdo->prepare("SELECT status FROM vendors WHERE id=? FOR UPDATE");$s->execute([$model['vendor_id']]);
                if($s->fetchColumn()!=='approved')throw new DomainException('Rental partner unavailable.');
            }
            $delivery=(new DeliveryPolicy($this->pdo))->validatePair((int)($model['vendor_id']??0),$period,$pickup,$return);
            $s=$this->pdo->prepare("SELECT id FROM users WHERE id=? AND role='customer' AND status='active' FOR UPDATE");$s->execute([$customerId]);
            if(!$s->fetchColumn())throw new DomainException('Active customer account required.');
            $s=$this->pdo->prepare("SELECT COUNT(*) FROM rental_price_offers WHERE customer_id=? AND expires_at>UTC_TIMESTAMP() AND accepted_reservation_id IS NULL");$s->execute([$customerId]);
            if((int)$s->fetchColumn()>=20)throw new DomainException('Too many active quotes. Try again after they expire.');
            $quote=RentalPricing::quote($period,RentalPricing::cents($model['daily_rate']),$model['currency'],(new RentalQuoteStore($this->pdo))->rules($modelId,true),$delivery['pickup']['distance'],$delivery['return']['distance'],(new RentalCoupons($this->pdo))->resolve($modelId,$coupon));
            $payload=['quote'=>$quote,'pickup'=>$delivery['pickup']['address'],'return'=>$delivery['return']['address']];
            $token=bin2hex(random_bytes(16));
            $s=$this->pdo->prepare('INSERT INTO rental_price_offers(token,customer_id,vehicle_model_id,payload,expires_at,created_at) VALUES (?,?,?,?,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 10 MINUTE),UTC_TIMESTAMP())');
            $s->execute([$token,$customerId,$modelId,json_encode($payload,JSON_THROW_ON_ERROR)]);
            $this->pdo->commit();return $this->find($customerId,$modelId,$token);
        }catch(\Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }

    public function find(int $customerId,int $modelId,string $token,bool $lock=false): array
    {
        if(!preg_match('/^[a-f0-9]{32}$/D',$token))throw new DomainException('Invalid price offer.');
        $s=$this->pdo->prepare('SELECT *,expires_at>UTC_TIMESTAMP() AS unexpired FROM rental_price_offers WHERE token=? AND customer_id=? AND vehicle_model_id=?'.($lock?' FOR UPDATE':''));
        $s->execute([$token,$customerId,$modelId]);$row=$s->fetch(PDO::FETCH_ASSOC);
        if(!$row||(!(bool)$row['unexpired']&&$row['accepted_reservation_id']===null))throw new DomainException('Price offer expired or unavailable.');
        $row['payload']=json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR);
        return $row;
    }

    public function accept(int $customerId,int $modelId,string $token): array
    {
        $offer=$this->find($customerId,$modelId,$token);
        $payload=$offer['payload'];$q=$payload['quote'];$tz=new DateTimeZone('Europe/Istanbul');
        $period=new RentalPeriod(new DateTimeImmutable($q['pickup'],$tz),new DateTimeImmutable($q['return'],$tz));
        return (new VehicleReservationService($this->pdo))->hold($customerId,$modelId,$period,$token,$payload['pickup'],$payload['return'],$token);
    }
}
