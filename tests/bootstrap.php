<?php

declare(strict_types=1);

$flzCalendarRoot = dirname(__DIR__);

require_once $flzCalendarRoot . '/vendor/flz-shared/php/vendor/autoload.php';
require_once __DIR__ . '/../../test-harness/bootstrap.php';
require_once __DIR__ . '/Support/template_source.php';

spl_autoload_register(static function (string $class) use ($flzCalendarRoot): void {
    foreach ([
        'OCA\\FlzCalendar\\' => $flzCalendarRoot . '/lib/',
        'OCA\\FlzDataProtection\\' => $flzCalendarRoot . '/tests/stubs/FlzDataProtection/',
        'OCA\\FlzDpa\\PublicApi\\V1\\' => $flzCalendarRoot . '/tests/stubs/FlzDpa/PublicApi/V1/',
        'OCA\\FlzKapazitaet\\PublicApi\\V1\\' => $flzCalendarRoot . '/tests/stubs/FlzKapazitaet/PublicApi/V1/',
        'OCA\\FlzOrganization\\' => $flzCalendarRoot . '/../flz_organization/lib/',
    ] as $prefix => $directory) {
        if (!str_starts_with($class, $prefix)) continue;
        $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
        $path = $directory . $relative . '.php';
        if (is_file($path)) require_once $path;
        return;
    }
});
