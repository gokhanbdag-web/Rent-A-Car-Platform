<?php
declare(strict_types=1);
namespace App\Core;

use PDO;
use DomainException;

final class RentalQuoteStore
{
    public function __construct(private PDO $pdo) {}

    public function rules(int $modelId,bool $lock=false): array
    {
        $s=$this->pdo->prepare('SELECT rules FROM vehicle_pricing_rules WHERE vehicle_model_id=?'.($lock?' FOR UPDATE':''));
        $s->execute([$modelId]);$json=$s->fetchColumn();
        return $json===false?RentalPricing::defaults():json_decode($json,true,512,JSON_THROW_ON_ERROR);
    }

    public function saveRules(FleetManager $fleet,int $modelId,array $input): void
    {
        $rules=RentalPricing::parse($input);
        $this->pdo->beginTransaction();
        try{
            $s=$this->pdo->prepare('SELECT id FROM vehicle_models WHERE id=? FOR UPDATE');$s->execute([$modelId]);
            if(!$s->fetchColumn())throw new DomainException('Vehicle model not found.');
            $fleet->model($modelId);
            $s=$this->pdo->prepare('INSERT INTO vehicle_pricing_rules(vehicle_model_id,rules,updated_at) VALUES (?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE rules=VALUES(rules),updated_at=UTC_TIMESTAMP()');
            $s->execute([$modelId,json_encode($rules,JSON_THROW_ON_ERROR)]);
            $this->pdo->commit();
        }catch(\Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }

    public function append(int $id,array $quote): void
    {
        if(!$this->pdo->inTransaction())throw new DomainException('A reservation transaction is required.');
        $s=$this->pdo->prepare('SELECT revision FROM vehicle_reservation_quotes WHERE reservation_id=? ORDER BY revision DESC LIMIT 1 FOR UPDATE');
        $s->execute([$id]);$revision=(int)$s->fetchColumn()+1;
        $s=$this->pdo->prepare('INSERT INTO vehicle_reservation_quotes(reservation_id,revision,quote,created_at) VALUES (?,?,?,UTC_TIMESTAMP())');
        $s->execute([$id,$revision,json_encode($quote,JSON_THROW_ON_ERROR)]);
    }

    public function latest(int $id,bool $lock=false): ?array
    {
        $s=$this->pdo->prepare('SELECT quote FROM vehicle_reservation_quotes WHERE reservation_id=? ORDER BY revision DESC LIMIT 1'.($lock?' FOR UPDATE':''));
        $s->execute([$id]);$json=$s->fetchColumn();
        return $json===false?null:json_decode($json,true,512,JSON_THROW_ON_ERROR);
    }
}
