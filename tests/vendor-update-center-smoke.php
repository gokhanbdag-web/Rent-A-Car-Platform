<?php
require_once __DIR__.'/../app/Core/VendorUpdateManifest.php';
$result = \App\Core\VendorUpdateManifest::check('0.1.0');
if ($result['connected'] || $result['available']) exit(1);
echo "Independent update source disabled\n";
