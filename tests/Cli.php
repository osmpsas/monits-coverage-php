<?php

declare(strict_types=1);

namespace Osmp\MonitsCoverage\Tests;

use RuntimeException;

final class Cli
{
    /**
     * @param list<string> $args
     * @return array{int, string, string}
     */
    public static function run(array $args, string $program = 'bin/monits-coverage'): array
    {
        // Keep the PHP runtime and its extensions when testing a non-system binary.
        // Never inherit a real Monits credential from the developer or CI.
        $runtime = array_intersect_key(getenv(), array_flip([
            'PHPRC', 'PHP_INI_SCAN_DIR', 'LD_LIBRARY_PATH', 'DYLD_LIBRARY_PATH', 'SystemRoot', 'PATH',
        ]));
        $process = proc_open(
            [PHP_BINARY, $program, ...$args],
            [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']],
            $pipes,
            dirname(__DIR__),
            ['MONITS_API_TOKEN' => ''] + $runtime,
        );
        if (!is_resource($process)) {
            throw new RuntimeException('Unable to run the CLI.');
        }

        /** @var array{0: resource, 1: resource, 2: resource} $pipes */
        fclose($pipes[0]);
        $out = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $err = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $exit = proc_close($process);
        if ($out === false || $err === false) {
            throw new RuntimeException('Unable to read the CLI output.');
        }

        return [$exit, $out, $err];
    }
}
