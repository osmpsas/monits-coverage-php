<?php

declare(strict_types=1);

namespace Osmp\MonitsCoverage;

use InvalidArgumentException;
use JsonException;
use stdClass;

final readonly class Manifest
{
    private const MAX_BYTES = 1_048_576;
    private const SERVICE = '/\A[A-Za-z0-9][A-Za-z0-9._-]{0,99}\z/';
    private const UUID = '/\A[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/i';

    /** @param non-empty-list<array{service: string, monitor_id: ?string}> $services */
    private function __construct(public array $services)
    {
    }

    public static function read(string $path): self
    {
        if (str_contains($path, '://') || str_contains($path, "\0") || !@is_file($path)) {
            throw new InvalidArgumentException('Provide a local JSON manifest file.');
        }

        $json = @file_get_contents($path, length: self::MAX_BYTES + 1);
        if ($json === false) {
            throw new InvalidArgumentException('Cannot read the manifest file.');
        }

        return self::parse($json);
    }

    public static function parse(string $json): self
    {
        if (strlen($json) > self::MAX_BYTES) {
            throw new InvalidArgumentException('Use a manifest of at most 1 MiB.');
        }

        try {
            $input = json_decode($json, false, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new InvalidArgumentException('Use valid UTF-8 JSON.');
        }

        if (!$input instanceof stdClass || count((array) $input) !== 2 || ($input->version ?? null) !== 1
            || !is_array($input->services ?? null) || $input->services === []) {
            throw new InvalidArgumentException('Expected version 1 and a non-empty services array.');
        }

        $services = [];
        foreach ($input->services as $index => $row) {
            if (!$row instanceof stdClass || count((array) $row) !== 2
                || !is_string($row->service ?? null) || preg_match(self::SERVICE, $row->service) !== 1
                || !property_exists($row, 'monitor_id')
                || ($row->monitor_id !== null && (!is_string($row->monitor_id) || preg_match(self::UUID, $row->monitor_id) !== 1))) {
                throw new InvalidArgumentException(sprintf(
                    'Service #%d requires exactly a service key and a monitor_id (UUID or null).',
                    $index + 1,
                ));
            }

            $services[] = [
                'service' => $row->service,
                'monitor_id' => $row->monitor_id === null ? null : strtolower($row->monitor_id),
            ];
        }

        // json_decode keeps only the last occurrence of a key. The closed v1 grammar
        // allows no colons inside keys or values, so every colon must be a field separator.
        if (substr_count($json, ':') !== 2 + 2 * count($services)) {
            throw new InvalidArgumentException('Use each JSON field exactly once.');
        }

        return new self($services);
    }
}
