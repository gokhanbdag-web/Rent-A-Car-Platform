<?php
declare(strict_types=1);
$routes = file_get_contents(__DIR__ . '/../routes/web.php');
foreach (['calendar-sync', 'calendar-feed', '/calendar/export/'] as $path) {
    if (preg_match("~\\\$router->(?:get|post)\\('([^']*" . preg_quote($path, '~') . "[^']*)'~", $routes)) {
        throw new RuntimeException('External calendar route remains: ' . $path);
    }
}
foreach (['/admin/properties/availability/save', '/vendor/properties/availability/save'] as $path) {
    if (!str_contains($routes, $path)) {
        throw new RuntimeException('Internal availability route missing: ' . $path);
    }
}
echo "Calendar route scope passed\n";
