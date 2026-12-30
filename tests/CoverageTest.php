<?php

declare(strict_types=1);

namespace Osmp\MonitsCoverage\Tests;

use Osmp\Monits\Monits;
use Osmp\MonitsCoverage\Coverage;
use Osmp\MonitsCoverage\Manifest;
use PHPUnit\Framework\TestCase;

final class CoverageTest extends TestCase
{
    public function testAnActiveMonitorCanCoverADownService(): void
    {
        $report = Coverage::check(Monits::demo(), Manifest::read(__DIR__.'/../examples/services.json'));

        self::assertSame(0, $report->exitCode());
        self::assertSame(1, $report->expected);
        self::assertNull($report->failure);
        self::assertSame([], $report->findings);
    }

    public function testAllFindingsAreReportedInManifestOrder(): void
    {
        $report = Coverage::check(Monits::demo(), Manifest::read(__DIR__.'/../examples/gaps.json'));

        self::assertSame(1, $report->exitCode());
        self::assertSame(6, $report->expected);
        self::assertNull($report->failure);
        self::assertSame([
            ['code' => 'paused', 'service' => 'warehouse', 'monitor_id' => '33333333-3333-4333-8333-333333333333'],
            ['code' => 'missing', 'service' => 'returns', 'monitor_id' => '55555555-5555-4555-8555-555555555555'],
            ['code' => 'unassigned', 'service' => 'checkout', 'monitor_id' => null],
            ['code' => 'duplicate_monitor', 'service' => 'catalogue', 'monitor_id' => '11111111-1111-4111-8111-111111111111'],
            ['code' => 'duplicate_service', 'service' => 'shop-import', 'monitor_id' => '22222222-2222-4222-8222-222222222222'],
        ], $report->findings);
    }

    public function testAnExactDisplayNameCannotProveCoverage(): void
    {
        $manifest = Manifest::parse('{"version":1,"services":[{"service":"Storefront","monitor_id":"55555555-5555-4555-8555-555555555555"}]}');
        $report = Coverage::check(Monits::demo(), $manifest);

        self::assertSame(1, $report->exitCode());
        self::assertSame('missing', $report->findings[0]['code']);
    }

    public function testAnIncompleteReadNeverEstablishesAGapOrSuccess(): void
    {
        foreach (['services', 'gaps'] as $name) {
            $manifest = Manifest::read(__DIR__.'/../examples/'.$name.'.json');
            $report = Coverage::check(Monits::demo(true), $manifest);

            self::assertSame(2, $report->exitCode());
            self::assertNotNull($report->failure);
            self::assertSame([], $report->findings);
        }
    }

    public function testLargeManifest(): void
    {
        $rows = [];
        for ($i = 1; $i <= 1_000; ++$i) {
            $rows[] = ['service' => 'site-'.$i, 'monitor_id' => sprintf('00000000-0000-4000-8000-%012d', $i)];
        }
        $manifest = Manifest::parse(json_encode(['version' => 1, 'services' => $rows], JSON_THROW_ON_ERROR));

        $report = Coverage::check(Monits::demo(), $manifest);
        self::assertSame(1, $report->exitCode());
        self::assertCount(1_000, $report->findings);
    }
}
