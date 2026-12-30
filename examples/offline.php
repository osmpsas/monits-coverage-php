<?php

declare(strict_types=1);

require 'vendor/autoload.php';

use Osmp\Monits\Monits;
use Osmp\MonitsCoverage\Coverage;
use Osmp\MonitsCoverage\Manifest;

$manifest = Manifest::parse('{"version":1,"services":[{"service":"shop-import","monitor_id":"11111111-1111-4111-8111-111111111111"}]}');
$report = Coverage::check(Monits::demo(), $manifest);

echo 'Simulated shop import, coverage exit code ', $report->exitCode(), PHP_EOL;
exit($report->exitCode());
