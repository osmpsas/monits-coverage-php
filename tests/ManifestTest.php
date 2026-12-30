<?php

declare(strict_types=1);

namespace Osmp\MonitsCoverage\Tests;

use InvalidArgumentException;
use Osmp\MonitsCoverage\Manifest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ManifestTest extends TestCase
{
    public function testCanonicalIdsAndExplicitlyUnassignedService(): void
    {
        $manifest = Manifest::parse(<<<'JSON'
        {
            "version": 1,
            "services": [
                {"service": "Order.Processor-1", "monitor_id": "AAAABBBB-CCCC-7111-A222-EEEEEEFFFFFF"},
                {"monitor_id": null, "service": "import"}
            ]
        }
        JSON);

        self::assertSame([
            ['service' => 'Order.Processor-1', 'monitor_id' => 'aaaabbbb-cccc-7111-a222-eeeeeeffffff'],
            ['service' => 'import', 'monitor_id' => null],
        ], $manifest->services);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidManifests(): iterable
    {
        yield 'malformed' => ['{'];
        yield 'invalid encoding' => ["{\"services\":\"\xF0\"}"];
        yield 'top-level list' => ['[]'];
        yield 'unsupported version' => ['{"version":2,"services":[{"service":"api","monitor_id":null}]}'];
        yield 'empty list' => ['{"version":1,"services":[]}'];
        yield 'numeric object' => ['{"version":1,"services":{"0":{"service":"api","monitor_id":null}}}'];
        yield 'duplicate key' => ['{"version":2,"version":1,"services":[{"service":"api","monitor_id":null}]}'];
        yield 'extra field' => ['{"version":1,"ignore":true,"services":[{"service":"api","monitor_id":null}]}'];

        foreach ([
            'scalar' => 'false',
            'no monitor' => '{"service":"api"}',
            'misspelled key' => '{"service":"api","monitr_id":null}',
            'unrecognized key' => '{"service":"api","monitor_id":null,"ignore":true}',
            'untrusted terminal control' => '{"service":"api\u001b","monitor_id":null}',
            'empty service' => '{"service":"","monitor_id":null}',
            'invalid id' => '{"service":"api","monitor_id":"shop"}',
            'invalid variant' => '{"service":"api","monitor_id":"11111111-1111-4111-1111-111111111111"}',
            'URL instead of id' => '{"service":"api","monitor_id":"https://shop.example"}',
            'numeric id' => '{"service":"api","monitor_id":1}',
            'fallback key' => '{"service":"api","monitor_id":null,"monitor_\u0069d":null}',
        ] as $case => $row) {
            yield $case => ['{"version":1,"services":['.$row.']}'];
        }
    }

    #[DataProvider('invalidManifests')]
    public function testInvalidManifest(string $json): void
    {
        $this->expectException(InvalidArgumentException::class);
        Manifest::parse($json);
    }

    public function testStreamWrappersAreRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Manifest::read('php://memory');
    }

    public function testSizeLimitAppliesBeforeDecoding(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'coverage-');
        self::assertIsString($file);
        try {
            file_put_contents($file, str_repeat(' ', 1_048_577));
            $this->expectException(InvalidArgumentException::class);
            $this->expectExceptionMessage('1 MiB');
            Manifest::read($file);
        } finally {
            unlink($file);
        }
    }
}
