<?php

declare(strict_types=1);

namespace Osmp\MonitsCoverage\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use Osmp\Monits\Monits;
use Osmp\MonitsCoverage\Coverage;
use Osmp\MonitsCoverage\Manifest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class InventoryTest extends TestCase
{
    private function inspect(int $status, string $body): Coverage
    {
        $handler = new MockHandler([new Response($status, [], $body)]);
        $client = Monits::connect('offline', new Client(['handler' => $handler]));
        $report = Coverage::check($client, Manifest::read(__DIR__.'/../examples/services.json'));

        $request = $handler->getLastRequest();
        self::assertNotNull($request);
        self::assertSame('GET', $request->getMethod());
        self::assertSame('/api/monitors', $request->getUri()->getPath());
        self::assertCount(0, $handler);

        return $report;
    }

    public function testTheAuthorizedInventoryCanBeEmpty(): void
    {
        $report = $this->inspect(200, '{"data":[]}');

        self::assertSame(1, $report->exitCode());
        self::assertSame('missing', $report->findings[0]['code']);
    }

    public function testCoverageIsIndependentOfTheLastObservation(): void
    {
        $report = $this->inspect(200, <<<'JSON'
        {"data":[{
          "id":"11111111-1111-4111-8111-111111111111",
          "name":"New name",
          "type":"http",
          "status":"active",
          "lastCheckedAt":null,
          "lastStatus":null
        }]}
        JSON);

        self::assertSame(0, $report->exitCode());
        self::assertSame([], $report->findings);
    }

    /** @return iterable<string, array{int, string, string}> */
    public static function incompleteInventories(): iterable
    {
        yield 'refused' => [403, '', 'forbidden'];
        yield 'limited' => [429, '', 'rate_limited'];
        yield 'unavailable' => [503, '', 'unavailable'];
        yield 'truncated' => [206, '{"data":[]}', 'partial'];
        yield 'inconsistent metadata' => [200, '{"data":[],"total":1}', 'partial'];
        yield 'malformed' => [200, '{"data":null}', 'invalid_response'];

        $row = '{"id":"11111111-1111-4111-8111-111111111111","name":"API","type":"http","status":"active"}';
        yield 'duplicate inventory ID' => [200, '{"data":['.$row.','.$row.']}', 'invalid_response'];
    }

    #[DataProvider('incompleteInventories')]
    public function testReadFailuresAreNeverGaps(int $status, string $body, string $reason): void
    {
        $report = $this->inspect($status, $body);
        self::assertSame(2, $report->exitCode());
        self::assertSame([], $report->findings);
        self::assertSame($reason, $report->failure);
    }
}
