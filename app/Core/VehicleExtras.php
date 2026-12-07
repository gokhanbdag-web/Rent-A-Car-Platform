<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use InvalidArgumentException;
use DomainException;

final class VehicleExtras
{
    public function __construct(private PDO $pdo, private FleetManager $fleet, private string $directory) {}

    public function equipment(): array
    {
        return $this->pdo->query('SELECT id,name FROM vehicle_equipment ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function details(int $id): array
    {
        $this->fleet->model($id);
        $s=$this->pdo->prepare('SELECT color,luggage FROM vehicle_model_details WHERE vehicle_model_id=?');
        $s->execute([$id]);
        $details=$s->fetch(PDO::FETCH_ASSOC)?:['color'=>'','luggage'=>0];
        $s=$this->pdo->prepare('SELECT equipment_id FROM vehicle_model_equipment WHERE vehicle_model_id=?');
        $s->execute([$id]);
        $details['equipment']=array_map('intval',$s->fetchAll(PDO::FETCH_COLUMN));
        return $details;
    }

    public function saveDetails(int $id,array $data): void
    {
        $this->fleet->model($id);
        $color=is_string($data['color']??null)?trim($data['color']):'';
        $luggage=filter_var($data['luggage']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>255]]);
        $raw=$data['equipment']??[];
        if(mb_strlen($color)>80||$luggage===false||!is_array($raw)||count($raw)>200) throw new InvalidArgumentException('Invalid vehicle details.');
        $allowed=array_column($this->equipment(),'id');
        $selected=[];
        foreach($raw as $value){
            $key=filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if($key===false||!in_array($key,array_map('intval',$allowed),true)) throw new InvalidArgumentException('Unknown equipment.');
            $selected[$key]=$key;
        }
        $this->pdo->beginTransaction();
        try{
            $lock=$this->pdo->prepare('SELECT id FROM vehicle_models WHERE id=? FOR UPDATE');$lock->execute([$id]);
            $s=$this->pdo->prepare('INSERT INTO vehicle_model_details(vehicle_model_id,color,luggage) VALUES (?,?,?) ON DUPLICATE KEY UPDATE color=VALUES(color),luggage=VALUES(luggage)');$s->execute([$id,$color,$luggage]);
            $s=$this->pdo->prepare('DELETE FROM vehicle_model_equipment WHERE vehicle_model_id=?');$s->execute([$id]);
            $s=$this->pdo->prepare('INSERT INTO vehicle_model_equipment(vehicle_model_id,equipment_id) VALUES (?,?)');
            foreach($selected as $key)$s->execute([$id,$key]);
            $this->pdo->commit();
        }catch(\Throwable $e){$this->pdo->rollBack();throw $e;}
    }

    public function media(int $id): array
    {
        $this->fleet->model($id);
        $s=$this->pdo->prepare('SELECT id,filename,sort_order FROM vehicle_media WHERE vehicle_model_id=? ORDER BY sort_order,id');$s->execute([$id]);
        return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function imageExtension(string $path): string
    {
        $size=is_file($path)?filesize($path):false;
        if($size===false||$size<1||$size>15*1024*1024)throw new InvalidArgumentException('Image must be at most 15 MB.');
        $info=@getimagesize($path);
        $types=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if(!$info||!isset($types[$mime])||($info['mime']??'')!==$mime||$info[0]<1||$info[1]<1||$info[0]*$info[1]>24000000)throw new InvalidArgumentException('Use a valid JPEG, PNG or WebP image up to 24 megapixels.');
        return $types[$mime];
    }

    public static function normalizeUploads(array $input): array
    {
        if (!is_array($input['tmp_name'] ?? null)) return [$input];
        $files=[];
        foreach ($input['tmp_name'] as $key=>$tmp) {
            if (!is_string($tmp) || !isset($input['error'][$key]) || !is_int($input['error'][$key])) throw new InvalidArgumentException('Invalid upload batch.');
            $files[]=['tmp_name'=>$tmp,'error'=>$input['error'][$key]];
        }
        if (!$files || count($files)>10) throw new InvalidArgumentException('Select between 1 and 10 photos per upload.');
        return $files;
    }

    public function upload(int $id,array $file): void
    {
        $this->uploadBatch($id,[$file]);
    }

    public function uploadBatch(int $id,array $files): void
    {
        $this->fleet->model($id);
        if (!$files || count($files)>10) throw new InvalidArgumentException('Select between 1 and 10 photos per upload.');
        $validated=[];$bytes=0;
        foreach ($files as $file) {
            $tmp=$file['tmp_name']??'';
            if (($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK || !is_string($tmp) || !is_uploaded_file($tmp)) throw new InvalidArgumentException('Image upload failed. No photos were added.');
            $ext=self::imageExtension($tmp);
            $bytes+=filesize($tmp);
            if ($bytes>50*1024*1024) throw new InvalidArgumentException('Upload batch exceeds 50 MB.');
            $validated[]=[$tmp,$ext];
        }
        if (!is_dir($this->directory)&&!mkdir($this->directory,0750,true)&&!is_dir($this->directory)) throw new DomainException('Media storage unavailable.');
        $written=[];
        $this->pdo->beginTransaction();
        try {
            $s=$this->pdo->prepare('SELECT id FROM vehicle_models WHERE id=? FOR UPDATE');$s->execute([$id]);
            $s=$this->pdo->prepare('SELECT COUNT(*),COALESCE(MAX(sort_order),0) FROM vehicle_media WHERE vehicle_model_id=?');$s->execute([$id]);
            [$count,$order]=$s->fetch(PDO::FETCH_NUM);
            if ((int)$count+count($validated)>30) throw new InvalidArgumentException('Maximum 30 photos per model.');
            $s=$this->pdo->prepare('INSERT INTO vehicle_media(vehicle_model_id,filename,sort_order) VALUES (?,?,?)');
            foreach ($validated as [$tmp,$ext]) {
                $name=bin2hex(random_bytes(24)).'.'.$ext;
                $path=$this->directory.'/'.$name;
                if (!move_uploaded_file($tmp,$path)) throw new DomainException('Cannot store image.');
                $written[]=$path;
                chmod($path,0640);
                $s->execute([$id,$name,++$order]);
            }
            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            foreach ($written as $path) if (is_file($path)) unlink($path);
            throw $e;
        }
    }

    public function reorderMedia(int $id,array $ids): void
    {
        $this->fleet->model($id);
        if (count($ids)>30) throw new InvalidArgumentException('Invalid gallery order.');
        $ordered=[];
        foreach ($ids as $value) {
            $key=filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if ($key===false || isset($ordered[$key])) throw new InvalidArgumentException('Invalid gallery order.');
            $ordered[$key]=$key;
        }
        $this->pdo->beginTransaction();
        try {
            $lock=$this->pdo->prepare('SELECT id FROM vehicle_models WHERE id=? FOR UPDATE');$lock->execute([$id]);
            $actual=array_map('intval',array_column($this->media($id),'id'));
            $submitted=array_values($ordered);
            $sorted=$submitted;sort($sorted);sort($actual);
            if ($sorted!==$actual) throw new InvalidArgumentException('Gallery changed. Reload and try again.');
            $s=$this->pdo->prepare('UPDATE vehicle_media SET sort_order=? WHERE id=? AND vehicle_model_id=?');
            foreach ($submitted as $i=>$key) $s->execute([$i+1,$key,$id]);
            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    public function manageMedia(int $id,int $mediaId,string $action): void
    {
        $this->fleet->model($id);
        $this->pdo->beginTransaction();
        try{
            $s=$this->pdo->prepare('SELECT id FROM vehicle_models WHERE id=? FOR UPDATE');$s->execute([$id]);
            $rows=$this->media($id);$index=array_search($mediaId,array_map('intval',array_column($rows,'id')),true);
            if($index===false)throw new DomainException('Photo not found.');
            $remove=null;
            if($action==='delete'){
                $remove=$rows[$index]['filename'];array_splice($rows,$index,1);
                $s=$this->pdo->prepare('DELETE FROM vehicle_media WHERE id=? AND vehicle_model_id=?');$s->execute([$mediaId,$id]);
            }elseif(in_array($action,['cover','up','down'],true)){
                $target=match($action){'cover'=>0,'up'=>max(0,$index-1),'down'=>min(count($rows)-1,$index+1)};
                $row=array_splice($rows,$index,1)[0];array_splice($rows,$target,0,[$row]);
            }else throw new InvalidArgumentException('Unknown media action.');
            $s=$this->pdo->prepare('UPDATE vehicle_media SET sort_order=? WHERE id=? AND vehicle_model_id=?');
            foreach($rows as $i=>$row)$s->execute([$i+1,$row['id'],$id]);
            $this->pdo->commit();
            if($remove!==null&&preg_match('/^[a-f0-9]{48}\.(jpg|png|webp)$/D',$remove)&&is_file($this->directory.'/'.$remove))@unlink($this->directory.'/'.$remove);
        }catch(\Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }
}
