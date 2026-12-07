<?php
declare(strict_types=1);
namespace App\Core;

use DomainException;
use InvalidArgumentException;

final class PhotonAddressSearch
{
    /** Endpoint is deployment configuration only, never a request or panel field. */
    public function search(string $query): array
    {
        $query=trim($query);
        if(mb_strlen($query)<3||mb_strlen($query)>160)throw new InvalidArgumentException('Enter 3 to 160 address characters.');
        $base=rtrim((string)getenv('RENTAL_PHOTON_URL'),'/');
        if($base===''||!preg_match('~^https?://[^?#]+$~D',$base))throw new DomainException('Address search is not configured.');
        if(!function_exists('curl_init'))throw new DomainException('Address search is unavailable.');
        $url=$base.'/api/?'.http_build_query(['q'=>$query,'limit'=>7]);
        $ch=curl_init($url);$body='';
        curl_setopt_array($ch,[CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>6,CURLOPT_PROTOCOLS=>CURLPROTO_HTTP|CURLPROTO_HTTPS,CURLOPT_USERAGENT=>'RentACar-AddressSearch/1.0',CURLOPT_HTTPHEADER=>['Accept: application/json'],CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$body):int{if(strlen($body)+strlen($chunk)>262144)return 0;$body.=$chunk;return strlen($chunk);}]);
        $ok=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);
        if(!$ok||$status!==200)throw new DomainException('Address search is temporarily unavailable.');
        $data=json_decode($body,true);
        if(!is_array($data))throw new DomainException('Address search returned invalid data.');
        return self::parse($data);
    }

    public static function parse(array $data): array
    {
        $results=[];
        foreach(array_slice(is_array($data['features']??null)?$data['features']:[],0,7) as $feature){
            if(!is_array($feature)||($feature['geometry']['type']??'')!=='Point')continue;
            $p=$feature['properties']??[];$coords=$feature['geometry']['coordinates']??[];
            if(!is_array($p)||!is_array($coords))continue;
            // Reject city/country-only matches: delivery requires a street or named place.
            if(empty($p['street'])&&empty($p['housenumber'])&&!in_array($p['type']??'',['house','street','locality','other'],true))continue;
            $parts=[];
            foreach(['name','street','housenumber','district','city','state','postcode','country'] as $key)if(is_string($p[$key]??null)&&trim($p[$key])!=='')$parts[]=trim($p[$key]);
            try{$a=DeliveryPolicy::address(['label'=>mb_substr(implode(', ',array_unique($parts)),0,500),'lat'=>$coords[1]??null,'lon'=>$coords[0]??null]);}catch(InvalidArgumentException $e){continue;}
            $results[]=$a;
        }
        return $results;
    }

    public static function issue(array $address): string
    {
        $now=time();$tokens=$_SESSION['rental_address_tokens']??[];
        foreach($tokens as $key=>$entry)if(($entry['until']??0)<=$now)unset($tokens[$key]);
        $token=bin2hex(random_bytes(16));$tokens[$token]=['address'=>DeliveryPolicy::address($address),'until'=>$now+1800];
        $_SESSION['rental_address_tokens']=array_slice($tokens,-100,null,true);
        return $token;
    }

    public static function resolve(string $token): array
    {
        if(!preg_match('/^[a-f0-9]{32}$/D',$token))throw new InvalidArgumentException('Select an address from the suggestions.');
        $entry=$_SESSION['rental_address_tokens'][$token]??null;
        if(!$entry||($entry['until']??0)<=time())throw new InvalidArgumentException('Address selection expired. Search again.');
        return DeliveryPolicy::address($entry['address']);
    }
}
