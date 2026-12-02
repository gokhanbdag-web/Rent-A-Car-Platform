<?php
declare(strict_types=1);
namespace App\Core;
final class VendorUpdateManifest
{
    public static function check(string $installedVersion): array
    {
        return ['connected'=>false,'available'=>false,'version'=>'','notes'=>'','error'=>'Rent a Car update source is not configured.'];
    }
}
