# Monits Coverage for PHP

Catch unmonitored services before a release. This read-only CLI compares a JSON manifest with the monitor IDs visible to your [Monits](https://monits.com/) API token.

Published by [OSMP](https://osmp.com/) for [Monits](https://monits.com/).

```sh
composer require osmp/monits-coverage
```

Try the simulated shop offline. No account or token is needed after installation.

```sh
vendor/bin/monits-coverage --demo
```

```text
[demo] Coverage confirmed for 1 service.
```

The simulated shop import failed. Its monitor is active and detected the outage, so the coverage check passes. To run the same check in PHP, save this file in the project root and run it with PHP 8.2 or newer.

```php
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
```

```text
Simulated shop import, coverage exit code 0
```

Use the [Monits SDK](https://github.com/osmpsas/monits-php) alone to inspect outages and incidents. Add this package to check assignments before deployment. The SDK and its HTTP transport are installed automatically. [Monits Health](https://github.com/osmpsas/monits-health-php) can expose the import freshness check in your application independently.

## Check your workspace

1. Ask a workspace administrator to create a [REST API token](https://monits.com/app/settings/api-tokens) with only `monitors:read`. Supply `MONITS_API_TOKEN` through your server or CI secret store. A token issued for [MCP](https://monits.com/integrations/mcp) uses a separate authorization system. Keep it out of your repository, commands and logs.
2. Save this example as `services.json`. Replace the fictional ID with the actual UUID from the monitor detail URL or the SDK inventory. Use `null` to mark a service still waiting for a monitor.
3. Commit the manifest in your application repository if its identifiers are safe to share with your team.

```json
{
  "version": 1,
  "services": [
    {"service": "shop-import", "monitor_id": "11111111-1111-4111-8111-111111111111"}
  ]
}
```

Run the check from the project root. This command makes a real read with the SDK.

```sh
vendor/bin/monits-coverage services.json
```

In PHP, replace `Monits::demo()` with `Monits::fromEnvironment()` and load `Manifest::read('services.json')`. A malformed manifest or absent token raises `InvalidArgumentException`. A failed read yields exit code 2 and a reason in `$report->failure`.

Each service represents one expected assignment. Use distinct keys such as `checkout.http` and `checkout.ssl` for separate checks on one component. Keys are case-sensitive, use 1–100 ASCII letters, digits, dots, underscores or hyphens, and start with a letter or digit. Use a hyphenated UUID with a standard variant and version 1–8. UUIDs are compared in lowercase. The manifest must be a non-empty UTF-8 JSON document up to 1 MiB with the exact fields shown, a non-empty list and no repeated object keys.

## Results for CI

```sh
vendor/bin/monits-coverage --demo --json
```

```json
{"version":1,"source":"demo","result":"covered","expected":1,"findings":[],"error":null}
```

Use `--demo` with an optional local manifest to test without network access, or `--demo=incomplete` to simulate a failed second batch. The live mode requires a local file path. Run `vendor/bin/monits-coverage --help` for the argument summary.

With `--json`, stdout contains one JSON object followed by a newline. Diagnostics go to stderr. Preserve the command's exit code in your CI job.

| Exit | Result | Meaning |
| --- | --- | --- |
| 0 | `covered` | Every expected UUID is present once and its monitor is active. |
| 1 | `gaps` | A complete read established one or more assignment problems. |
| 2 | `incomplete` | The SDK could not establish a complete, consistent inventory. Findings are withheld. |
| 2 | `error` | Invalid arguments, credentials, manifest or an unexpected error prevented evaluation. |

The version 1 object contains `source` (`demo` or `monits`), `result`, the number of manifest entries in `expected` (null before successful parsing), `findings` in manifest order and a machine-readable `error` code or null. Each finding contains `code`, `service` and `monitor_id`.

| Code | What to check |
| --- | --- |
| `missing` | The exact UUID is absent from the authorized inventory. Check the workspace and access scope before adding a monitor. |
| `unassigned` | The manifest explicitly sets `monitor_id` to null. |
| `paused` | The monitor is suspended. Check whether the pause is intentional. |
| `duplicate_service` | A service key is repeated in the manifest. |
| `duplicate_monitor` | Different service keys claim the same UUID. |

This check only examines assignments. The service key is a local reference. Remote names and targets never determine a match. Extra monitors outside the manifest are ignored. Active monitors can be down, degraded or awaiting observations. An empty, complete inventory and an incomplete read produce different results.

## Requirements and limits

PHP 8.2+ and Composer 2.2+ are required. The live check reads the inventory once through the SDK. It uses no write access, AI model or probe. Monits account limits and any plan charges still apply. The live REST inventory arrives in one response. The two batches in the offline demo simulate an interrupted read. If access is denied or limits are reached, fix permissions or wait before retrying. No token, target or remote message appears in the report.

[Recipes and CI](docs/recipes.md) · [Guide en français](docs/quickstart.fr.md) · [Security](SECURITY.md) · [Changelog](CHANGELOG.md)

[MIT license](LICENSE) · [Maintaining compatibility](docs/maintenance.md)
