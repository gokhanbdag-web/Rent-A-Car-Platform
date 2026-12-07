<?php
declare(strict_types=1);
namespace App\Core;

use PDO;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use InvalidArgumentException;

final class RentalCoupons
{
    public function __construct(private PDO $pdo) {}

    public static function code(string $code): string
    {
        $code=strtoupper(trim($code));
        if(!preg_match('/^[A-Z0-9_-]{3,40}$/D',$code))throw new InvalidArgumentException('Coupon codes must contain 3 to 40 letters, digits, hyphens or underscores.');
        return $code;
    }

    public function list(int $modelId): array
    {
        $s=$this->pdo->prepare('SELECT * FROM rental_coupons WHERE vehicle_model_id=? ORDER BY code');
        $s->execute([$modelId]);return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    public function save(FleetManager $fleet,int $modelId,array $data): void
    {
        $code=self::code((string)($data['code']??''));
        $bp=RentalPricing::cents((string)($data['discount']??''));
        if($bp<1||$bp>10000)throw new InvalidArgumentException('Coupon percentage must be between 0.01 and 100.');
        $tz=new DateTimeZone('Europe/Istanbul');$utc=new DateTimeZone('UTC');
        $parse=static function(string $v)use($tz,$utc):string{
            $date=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$v,$tz);
            if(!$date||$date->format('Y-m-d\TH:i')!==$v)throw new InvalidArgumentException('Enter valid coupon dates.');
            return $date->setTimezone($utc)->format('Y-m-d H:i:s');
        };
        $start=$parse((string)($data['starts_at']??''));$end=$parse((string)($data['ends_at']??''));
        if($end<=$start)throw new InvalidArgumentException('Coupon end must follow start.');
        $this->pdo->beginTransaction();
        try{
            $s=$this->pdo->prepare('SELECT id FROM vehicle_models WHERE id=? FOR UPDATE');$s->execute([$modelId]);
            if(!$s->fetchColumn())throw new DomainException('Vehicle model not found.');
            $fleet->model($modelId);
            $s=$this->pdo->prepare('INSERT INTO rental_coupons(vehicle_model_id,code,discount_bp,starts_at,ends_at,enabled) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE discount_bp=VALUES(discount_bp),starts_at=VALUES(starts_at),ends_at=VALUES(ends_at),enabled=VALUES(enabled)');
            $s->execute([$modelId,$code,$bp,$start,$end,($data['enabled']??'')==='1'?1:0]);
            $this->pdo->commit();
        }catch(\Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }

    public function resolve(int $modelId,string $code): ?array
    {
        if(trim($code)==='')return null;
        $code=self::code($code);
        $s=$this->pdo->prepare('SELECT code,discount_bp FROM rental_coupons WHERE vehicle_model_id=? AND code=? AND enabled=1 AND starts_at<=UTC_TIMESTAMP() AND ends_at>UTC_TIMESTAMP() FOR UPDATE');
        $s->execute([$modelId,$code]);$row=$s->fetch(PDO::FETCH_ASSOC);
        if(!$row)throw new DomainException('Coupon is not valid for this vehicle.');
        return ['code'=>$row['code'],'discount_bp'=>(int)$row['discount_bp']];
    }
}
