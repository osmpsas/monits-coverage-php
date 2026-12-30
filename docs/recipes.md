# Release checks with Monits Coverage

From a PHP 8.2+ project using Composer’s default vendor directory, install the package once.

```sh
composer require osmp/monits-coverage
```

All commands containing `--demo` run offline against the Monits SDK’s fictional shop. No credentials are required.

## Which services still need monitoring before I ship?

Use the supplied example manifest. The same command accepts any local version 1 manifest, including one you keep in source control.

```sh
vendor/bin/monits-coverage --demo vendor/osmp/monits-coverage/examples/gaps.json
```

```text
[demo] Coverage gaps found (5).
paused  warehouse  33333333-3333-4333-8333-333333333333
missing  returns  55555555-5555-4555-8555-555555555555
unassigned  checkout  -
duplicate_monitor  catalogue  11111111-1111-4111-8111-111111111111
duplicate_service  shop-import  22222222-2222-4222-8222-222222222222
```

Exit 1 is expected. Review the warehouse pause, verify whether the token can see the returns monitor, then assign a monitor to checkout. The catalogue reuses the import monitor ID, and the manifest declares the import twice. Correct the assignments and run the check again. Similar names never imply shared coverage.

If the command exits 2, fix the manifest or restore read access before drawing conclusions. A missing UUID means it was absent in the accessible inventory. It may still exist in a different workspace.

## Can I let CI approve a release if the inventory read stops early?

Exercise the failure branch with a simulated refusal of the second batch. The shop import is already visible in the first batch.

```sh
vendor/bin/monits-coverage --demo=incomplete --json
```

```json
{"version":1,"source":"demo","result":"incomplete","expected":1,"findings":[],"error":"forbidden"}
```

The command exits 2. A diagnostic goes to stderr. Keep the release blocked even though the findings list is empty. A real refusal calls for checking the workspace, REST token and `monitors:read` scope. Rate limits and network errors also produce exit 2.

Run the successful branch with the same simulated assignment.

```sh
vendor/bin/monits-coverage --demo --json
```

```json
{"version":1,"source":"demo","result":"covered","expected":1,"findings":[],"error":null}
```

The command exits 0. The import itself is down in the demo. This result confirms its monitor is assigned and active. Read the [SDK’s incident example](https://github.com/osmpsas/monits-php) to investigate.

### Use the real gate

Prepare [services.json](../examples/services.json) with your own UUIDs, set `MONITS_API_TOKEN` in your CI secret store and run this as a job step after `composer install`. This step makes a read-only request to Monits.

```sh
vendor/bin/monits-coverage --json services.json > coverage.json
```

The shell passes through the command’s exit code. Configure the job to require exit 0. The JSON file contains `"source":"monits"` and can include internal service keys and monitor IDs. Restrict access to that artifact. Keep the demo flag out of deployment jobs.
