<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$home = file_get_contents($root . '/themes/default/templates/pages/landing.php');
$routes = file_get_contents($root . '/routes/web.php');
require $root . '/app/Core/HomepageDesign.php';
foreach (['data-location-autocomplete','id="guestPopover"',"showBase('destinations')","active('gallery')","active('styles')",'images.unsplash.com/photo-1600596542815'] as $obsolete) {
    if (str_contains($home, $obsolete)) throw new RuntimeException('Retired homepage component: ' . $obsolete);
}
if (str_contains($routes, "home:countries_query") || isset(\App\Core\HomepageDesign::SECTIONS['destinations'])) {
    throw new RuntimeException('Homepage geographic dependency remains');
}
echo "Rental homepage scope passed\n";
