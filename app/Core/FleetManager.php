<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use InvalidArgumentException;
use DomainException;

final class FleetManager
{
    public function __construct(private PDO $pdo, private ?int $vendorId = null) {}

    private static function text(array $data, string $field, int $max): string
    {
        $value = is_string($data[$field] ?? null) ? trim($data[$field]) : '';
        if ($value === '' || mb_strlen($value) > $max) {
            throw new InvalidArgumentException('Invalid '.$field);
        }
        return $value;
    }

    private static function integer(array $data, string $field, int $min, int $max): int
    {
        $value = filter_var($data[$field] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>$min,'max_range'=>$max]]);
        if ($value === false) throw new InvalidArgumentException('Invalid '.$field);
        return $value;
    }

    private static function choice(array $data, string $field, array $choices): string
    {
        $value = self::text($data,$field,30);
        if (!in_array($value,$choices,true)) throw new InvalidArgumentException('Invalid '.$field);
        return $value;
    }

    public function models(): array
    {
         $sql="SELECT v.*, b.business_name, (SELECT COUNT(*) FROM fleet_units u WHERE u.vehicle_model_id=v.id) AS unit_count, (SELECT COUNT(*) FROM fleet_units u WHERE u.vehicle_model_id=v.id AND u.status='active') AS active_count FROM vehicle_models v LEFT JOIN vendors b ON b.id=v.vendor_id ";
        $stmt=$this->pdo->prepare($sql.($this->vendorId===null?"":" WHERE v.vendor_id=?")." ORDER BY v.id DESC");
        $stmt->execute($this->vendorId===null?[]:[$this->vendorId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function model(int $id): array
    {
        $stmt=$this->pdo->prepare('SELECT * FROM vehicle_models WHERE id=?');
        $stmt->execute([$id]);
        $row=$stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row || ($this->vendorId!==null && (int)$row['vendor_id']!==$this->vendorId)) throw new DomainException('Vehicle model not found.');
        return $row;
    }

    public function units(int $id): array
    {
        $this->model($id);
        $stmt=$this->pdo->prepare('SELECT * FROM fleet_units WHERE vehicle_model_id=? ORDER BY id DESC');
        $stmt->execute([$id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function saveModel(int $id, array $data): int
    {
        $rate=self::text($data,'daily_rate',13);
        if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D',$rate) || (float)$rate<=0) throw new InvalidArgumentException('Invalid daily rate.');
        $currency=strtoupper(self::text($data,'currency',3));
        if (!preg_match('/^[A-Z]{3}$/D',$currency)) throw new InvalidArgumentException('Invalid currency.');
        $vendorId=$this->vendorId ?? self::integer($data,'vendor_id',0,PHP_INT_MAX);
        $values=[
            $vendorId ?: null,
            self::text($data,'make',100),self::text($data,'model',100),
            self::integer($data,'model_year',1900,(int)date('Y')+2),
            self::text($data,'segment',80),
            self::choice($data,'transmission',['manual','automatic']),
            self::choice($data,'fuel_type',['petrol','diesel','hybrid','electric','lpg','other']),
            self::integer($data,'seats',1,255),$rate,$currency,
            self::choice($data,'status',['draft','published','archived']),
        ];
        if ($vendorId) {
            $vendor=$this->pdo->prepare('SELECT id FROM vendors WHERE id=?');
            $vendor->execute([$vendorId]);
            if (!$vendor->fetchColumn()) throw new InvalidArgumentException('Unknown rental partner.');
        }
        if ($id>0) {
            $existing=$this->model($id);
            if ((int)$existing['vendor_id']!==$vendorId) throw new DomainException('Vehicle ownership cannot be changed after creation.');
            $stmt=$this->pdo->prepare('UPDATE vehicle_models SET vendor_id=?,make=?,model=?,model_year=?,segment=?,transmission=?,fuel_type=?,seats=?,daily_rate=?,currency=?,status=? WHERE id=?');
            $stmt->execute([...$values,$id]);
            return $id;
        }
        $stmt=$this->pdo->prepare('INSERT INTO vehicle_models(vendor_id,make,model,model_year,segment,transmission,fuel_type,seats,daily_rate,currency,status) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute($values);
        return (int)$this->pdo->lastInsertId();
    }

    public function saveUnit(int $modelId, int $id, array $data): int
    {
        $this->model($modelId);
        $plate=strtoupper(preg_replace('/\s+/u','',self::text($data,'registration_plate',32)));
        if (!preg_match('/^[A-Z0-9-]{2,32}$/D',$plate)) throw new InvalidArgumentException('Invalid registration plate.');
        $odometer=self::integer($data,'odometer_km',0,4294967295);
        $status=self::choice($data,'status',['active','maintenance','inactive','archived']);
        $this->pdo->beginTransaction();
        try {
            if ($id>0) {
                $stmt=$this->pdo->prepare('SELECT odometer_km FROM fleet_units WHERE id=? AND vehicle_model_id=? FOR UPDATE');
                $stmt->execute([$id,$modelId]);
                $previous=$stmt->fetchColumn();
                if ($previous===false) throw new DomainException('Fleet unit not found for this model.');
                if ($odometer<(int)$previous) throw new InvalidArgumentException('Odometer cannot decrease.');
                $stmt=$this->pdo->prepare('UPDATE fleet_units SET registration_plate=?,odometer_km=?,status=? WHERE id=? AND vehicle_model_id=?');
                $stmt->execute([$plate,$odometer,$status,$id,$modelId]);
            } else {
                $stmt=$this->pdo->prepare('INSERT INTO fleet_units(vehicle_model_id,registration_plate,odometer_km,status) VALUES (?,?,?,?)');
                $stmt->execute([$modelId,$plate,$odometer,$status]);
                $id=(int)$this->pdo->lastInsertId();
            }
            $this->pdo->commit();
            return $id;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }
}
