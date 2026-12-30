# Maintaining compatibility with Monits

Use this checklist when a Monits release affects the coverage CLI.

- When the [Monits SDK](https://github.com/osmpsas/monits-php) changes, test the documented minimum and newest compatible published SDK. Check UUID normalization, paused state, read permissions and incomplete reads. Keep authentication and collection traversal in the SDK.
- Review the [manifest and CI output](../README.md#results-for-ci) before changing any flags, fields, finding codes or exits. Preserve the existing schema for current consumers. Document a migration before introducing a breaking schema.
- Recheck coverage with a complete inventory, a paused monitor, a missing UUID, duplicate assignments, invalid input and an interrupted read. Incomplete reads must never produce absence findings.
- Test the installed `vendor/bin/monits-coverage` proxy in a clean project. Exercise exit codes 0, 1 and 2, parse stdout as a single JSON document in `--json` mode and verify that diagnostics remain on stderr.

## Release checks

Use fictional examples for all fixtures, reports and documentation. Do not include production responses, credentials or customer identifiers in a bug report or test.

Run these commands in a clean checkout with each PHP version in the CI matrix.

```sh
composer validate --strict
composer install
composer test
composer analyse
composer examples
composer audit
```

Repeat with `composer update --prefer-lowest --prefer-stable` on the minimum supported PHP version. Check the README, French guide and recipes against the installed package. Record behavior changes and any migration steps in the [changelog](../CHANGELOG.md).

Publish a new SemVer tag after the commit passes CI. Preserve previous tags. After indexing, verify the package in an empty Composer project and confirm that the public documentation describes the new version. See the [security policy](../SECURITY.md) for private reports.
