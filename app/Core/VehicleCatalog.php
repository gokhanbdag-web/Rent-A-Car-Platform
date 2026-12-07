<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use DateTimeImmutable;
use InvalidArgumentException;

final class VehicleCatalog
{
    public function __construct(private PDO $pdo) {}

    public static function filters(array $input): array
    {
        $text = static fn(string $key): string => is_string($input[$key] ?? null) ? mb_substr(trim($input[$key]), 0, 120) : '';
        $pickup = $text('check_in');
        $return = $text('check_out');
        if ($pickup !== '' || $return !== '') {
            $a = DateTimeImmutable::createFromFormat('!Y-m-d', $pickup);
            $z = DateTimeImmutable::createFromFormat('!Y-m-d', $return);
            if (!$a || !$z || $a->format('Y-m-d') !== $pickup || $z->format('Y-m-d') !== $return || $a < new DateTimeImmutable('today') || $z < $a || ($z == $a && ($text('pickup_time')==='' || $text('return_time')===''))) {
                throw new InvalidArgumentException('Choose a valid pickup and return date.');
            }
        }
        $pickupTime=$text('pickup_time');$returnTime=$text('return_time');
        if($pickupTime!==''||$returnTime!==''){
            $period=RentalAvailability::period($pickup.'T'.$pickupTime,$return.'T'.$returnTime);
        }
        $sort = $text('sort');
        return [
            'q' => $text('q'), 'segment' => $text('segment'), 'transmission' => $text('transmission'),
            'fuel_type' => $text('fuel_type'), 'guests' => min(255, max(0, (int)$text('guests'))),
            'check_in' => $pickup, 'check_out' => $return, 'pickup_time'=>$pickupTime,'return_time'=>$returnTime,
            'sort' => in_array($sort, ['price_asc','price_desc'], true) ? $sort : 'newest',
        ];
    }

    public function search(array $filters, int $page = 1, int $limit = 12): array
    {
        $limit = max(1, min(50, $limit));
        $params = [];
        $unit = "u.vehicle_model_id=v.id AND u.status='active'";
        if ($filters['check_in'] !== '') {
            $unit .= ' AND '.RentalAvailability::freeUnitSql();
            $start=$filters['check_in'].' '.(($filters['pickup_time']??'')?:'00:00').':00';
            $end=$filters['check_out'].' '.(($filters['return_time']??'')?:'00:00').':00';
            $params=[$end,$start,$end,$start,$end,$start];
        }
        $where = "v.status='published' AND (v.vendor_id IS NULL OR EXISTS (SELECT 1 FROM vendors b WHERE b.id=v.vendor_id AND b.status='approved')) AND EXISTS (SELECT 1 FROM fleet_units u WHERE ".$unit.")";
        if ($filters['q'] !== '') {
            $where .= " AND CONCAT_WS(' ',v.make,v.model,v.model_year) LIKE ?";
            $params[] = '%'.$filters['q'].'%';
        }
        foreach (['segment','transmission','fuel_type'] as $field) {
            if ($filters[$field] !== '') {
                $where .= ' AND v.'.$field.'=?';
                $params[] = $filters[$field];
            }
        }
        if ($filters['guests'] > 0) {
            $where .= ' AND v.seats>=?';
            $params[] = $filters['guests'];
        }
        $count = $this->pdo->prepare('SELECT COUNT(*) FROM vehicle_models v WHERE '.$where);
        $count->execute($params);
        $total = (int)$count->fetchColumn();
        $pages = max(1, (int)ceil($total/$limit));
        $page = min($pages, max(1, $page));
        $order = match ($filters['sort']) {
            'price_asc' => 'v.currency,v.daily_rate ASC,v.id DESC',
            'price_desc' => 'v.currency,v.daily_rate DESC,v.id DESC',
            default => 'v.id DESC',
        };
        $sql = 'SELECT v.id,v.make,v.model,v.model_year,v.segment,v.transmission,v.fuel_type,v.seats,v.daily_rate,v.currency,(SELECT m.id FROM vehicle_media m WHERE m.vehicle_model_id=v.id ORDER BY m.sort_order,m.id LIMIT 1) AS cover_id FROM vehicle_models v WHERE '.$where.' ORDER BY '.$order.' LIMIT '.$limit.' OFFSET '.(($page-1)*$limit);
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $items=$stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($items) {
            $ids=array_column($items,'id');
            $marks=implode(',',array_fill(0,count($ids),'?'));
            $media=$this->pdo->prepare("SELECT vehicle_model_id,id FROM vehicle_media WHERE vehicle_model_id IN ($marks) ORDER BY sort_order,id");
            $media->execute($ids);
            $images=[];
            foreach($media->fetchAll(PDO::FETCH_ASSOC) as $row) $images[$row['vehicle_model_id']][]=(int)$row['id'];
            $details=$this->pdo->prepare("SELECT vehicle_model_id,color,luggage FROM vehicle_model_details WHERE vehicle_model_id IN ($marks)");
            $details->execute($ids);
            $specs=array_column($details->fetchAll(PDO::FETCH_ASSOC),null,'vehicle_model_id');
            $equipment=$this->pdo->prepare("SELECT m.vehicle_model_id,e.name FROM vehicle_model_equipment m JOIN vehicle_equipment e ON e.id=m.equipment_id WHERE m.vehicle_model_id IN ($marks) ORDER BY e.name");
            $equipment->execute($ids);
            $features=[];
            foreach($equipment->fetchAll(PDO::FETCH_ASSOC) as $row) $features[$row['vehicle_model_id']][]=$row['name'];
            foreach($items as &$item){
                $id=$item['id'];
                $item['gallery_ids']=$images[$id]??[];
                $item['color']=$specs[$id]['color']??'';
                $item['luggage']=isset($specs[$id])?(int)$specs[$id]['luggage']:null;
                $item['equipment']=$features[$id]??[];
            }
            unset($item);
        }
        return ['items'=>$items,'total'=>$total,'pages'=>$pages,'page'=>$page];
    }
}
