<?php

declare(strict_types=1);

namespace Osmp\MonitsCoverage;

use InvalidArgumentException;
use Osmp\Monits\Monits;
use Throwable;

/** @internal */
final class Command
{
    private const USAGE = 'monits-coverage [--json] [--demo|--demo=incomplete] [services.json]';

    /** @param list<string> $args */
    public static function run(array $args): int
    {
        if ($args === ['--help']) {
            fwrite(STDOUT, self::USAGE."\n".
                "Supply a local manifest and set MONITS_API_TOKEN for a read-only check.\n".
                "Use --demo for the offline shop or --demo=incomplete for a failed read.\n".
                "Exit 0 confirms coverage, 1 signals gaps, 2 signals an error or incomplete inventory.\n");

            return 0;
        }

        $json = in_array('--json', $args, true);
        $partial = in_array('--demo=incomplete', $args, true);
        $demo = $partial || in_array('--demo', $args, true);
        $source = $demo ? 'demo' : 'monits';
        $expected = null;
        $reason = 'invalid_arguments';

        try {
            $paths = array_values(array_filter($args, static fn (string $arg): bool => !str_starts_with($arg, '-')));
            // Exactly one optional flag per mode. Reject unknown, repeated and conflicting flags.
            if (count($paths) > 1 || (!$demo && $paths === [])
                || count($args) !== count($paths) + (int) $demo + (int) $json) {
                throw new InvalidArgumentException(self::USAGE);
            }

            $reason = 'invalid_manifest';
            $manifest = Manifest::read($paths[0] ?? dirname(__DIR__).'/examples/services.json');
            $expected = count($manifest->services);

            $reason = 'invalid_token';
            $client = $demo ? Monits::demo($partial) : Monits::fromEnvironment();
            $reason = 'unexpected_error';
            $report = Coverage::check($client, $manifest);

            $reason = $report->failure;
            $diagnostic = 'Inventory incomplete. Check your read permissions, quota and connection before retrying.';
        } catch (InvalidArgumentException $exception) {
            $diagnostic = match ($reason) {
                'invalid_manifest' => $exception->getMessage(),
                'invalid_arguments' => self::USAGE,
                'invalid_token' => 'Provide a valid MONITS_API_TOKEN with monitors:read.',
                default => 'Unable to evaluate coverage.',
            };
        } catch (Throwable) {
            // HTTP and SDK exceptions can carry sensitive data.
            $reason = 'unexpected_error';
            $diagnostic = 'Unable to evaluate coverage.';
        }

        if ($json) {
            fwrite(STDOUT, json_encode([
                'version' => 1,
                'source' => $source,
                'result' => isset($report) ? ['covered', 'gaps', 'incomplete'][$report->exitCode()] : 'error',
                'expected' => $expected,
                'findings' => $report->findings ?? [],
                'error' => $reason,
            ], JSON_THROW_ON_ERROR)."\n");
        } elseif (isset($report) && $report->failure === null) {
            self::printReport($source, $report);
        }

        if ($reason !== null) {
            fwrite(STDERR, sprintf("[%s] %s. %s\n", $source, $reason, $diagnostic));
        }

        return isset($report) ? $report->exitCode() : 2;
    }

    private static function printReport(string $source, Coverage $report): void
    {
        if ($report->findings === []) {
            $unit = $report->expected === 1 ? 'service' : 'services';
            fwrite(STDOUT, sprintf("[%s] Coverage confirmed for %d %s.\n", $source, $report->expected, $unit));

            return;
        }

        fwrite(STDOUT, sprintf("[%s] Coverage gaps found (%d).\n", $source, count($report->findings)));
        foreach ($report->findings as $finding) {
            fwrite(STDOUT, sprintf("%s  %s  %s\n", $finding['code'], $finding['service'], $finding['monitor_id'] ?? '-'));
        }
    }
}
