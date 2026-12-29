<?php

declare(strict_types=1);

use SymfonyTesto\Tests\Fixtures\Kernel;
use Testo\Application\Config\ApplicationConfig;
use Testo\Application\Config\SuiteConfig;
use Testo\Convention\NamingConventionPlugin;

$_SERVER['KERNEL_CLASS'] = Kernel::class;
$_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = 'test';
$_SERVER['APP_DEBUG'] = '0';

return new ApplicationConfig(suites: [
    new SuiteConfig(
        name: 'Bridge',
        location: [__DIR__.'/tests'],
        plugins: [new NamingConventionPlugin()],
    ),
]);
