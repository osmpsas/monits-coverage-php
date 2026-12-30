<?php

declare(strict_types=1);

namespace Osmp\MonitsCoverage\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CommandTest extends TestCase
{
    public function testDemoJson(): void
    {
        [$exit, $out, $err] = Cli::run(['--json', '--demo']);

        self::assertSame(0, $exit);
        self::assertSame('', $err);
        self::assertSame('{"version":1,"source":"demo","result":"covered","expected":1,"findings":[],"error":null}'."\n", $out);
    }

    public function testHumanOutput(): void
    {
        [$exit, $out, $err] = Cli::run(['examples/gaps.json', '--demo']);

        self::assertSame(1, $exit);
        self::assertSame('', $err);
        self::assertStringContainsString('paused  warehouse', $out);
        self::assertStringContainsString('missing  returns', $out);
        self::assertStringNotContainsString('Storefront', $out);
    }

    public function testJsonGaps(): void
    {
        [$exit, $out, $err] = Cli::run(['--demo', 'examples/gaps.json', '--json']);
        $data = json_decode($out, true, flags: JSON_THROW_ON_ERROR);

        self::assertSame(1, $exit);
        self::assertSame('', $err);
        self::assertIsArray($data);
        self::assertSame('gaps', $data['result']);
        self::assertIsArray($data['findings']);
        self::assertCount(5, $data['findings']);
        self::assertNull($data['error']);
    }

    public function testIncompleteReadYieldsJsonAndSeparateDiagnostics(): void
    {
        [$exit, $out, $err] = Cli::run(['--demo=incomplete', 'examples/gaps.json', '--json']);
        $data = json_decode($out, true, flags: JSON_THROW_ON_ERROR);

        self::assertSame(2, $exit);
        self::assertIsArray($data);
        self::assertSame('incomplete', $data['result']);
        self::assertSame('demo', $data['source']);
        self::assertSame([], $data['findings']);
        self::assertIsString($data['error']);
        self::assertStringContainsString($data['error'], $err);
        self::assertStringNotContainsString('missing', $out);
    }

    /** @return iterable<string, array{list<string>, string}> */
    public static function invalidCalls(): iterable
    {
        yield 'no file' => [[], 'invalid_arguments'];
        yield 'unknown option' => [['--demo', '--DO_NOT_LEAK'], 'invalid_arguments'];
        yield 'ambiguous mode' => [['--demo', '--demo=incomplete'], 'invalid_arguments'];
        yield 'duplicate option' => [['--demo', '--json'], 'invalid_arguments'];
        yield 'two files' => [['one', 'two'], 'invalid_arguments'];
        yield 'missing file' => [['--demo', 'DO_NOT_LEAK.json'], 'invalid_manifest'];
        yield 'no credential' => [['examples/services.json'], 'invalid_token'];
        yield 'disallowed file' => [['--demo', 'data:text/plain,DO_NOT_LEAK'], 'invalid_manifest'];
    }

    /**
     * @param list<string> $args
     */
    #[DataProvider('invalidCalls')]
    public function testErrorsNeverExposeInputs(array $args, string $reason): void
    {
        [$exit, $out, $err] = Cli::run([...$args, '--json']);
        $data = json_decode($out, true, flags: JSON_THROW_ON_ERROR);

        self::assertSame(2, $exit);
        self::assertIsArray($data);
        self::assertSame('error', $data['result']);
        self::assertSame([], $data['findings']);
        self::assertSame($reason, $data['error']);
        self::assertStringContainsString($reason, $err);
        self::assertStringNotContainsString('DO_NOT_LEAK', $out.$err);
    }

    public function testWithoutJsonErrorsOnlyUseStderr(): void
    {
        [$exit, $out, $err] = Cli::run(['--demo', 'missing.json']);
        self::assertSame(2, $exit);
        self::assertSame('', $out);
        self::assertStringContainsString('invalid_manifest', $err);
    }

    public function testHelpIsLocal(): void
    {
        [$exit, $out, $err] = Cli::run(['--help']);
        self::assertSame(0, $exit);
        self::assertStringContainsString('MONITS_API_TOKEN', $out);
        self::assertSame('', $err);
    }
}
