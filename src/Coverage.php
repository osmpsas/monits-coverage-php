<?php

declare(strict_types=1);

namespace Osmp\MonitsCoverage;

use Osmp\Monits\Monits;

final readonly class Coverage
{
    /**
     * @param list<array{code: string, service: string, monitor_id: ?string}> $findings
     */
    private function __construct(
        public int $expected,
        public array $findings,
        public ?string $failure = null,
    ) {
    }

    public static function check(Monits $client, Manifest $manifest): self
    {
        $expected = count($manifest->services);
        $inventory = $client->monitors();
        if (!$inventory->isComplete()) {
            return new self($expected, [], $inventory->failure?->reason->value ?? 'incomplete_inventory');
        }

        $paused = [];
        foreach ($inventory->items as $monitor) {
            $paused[$monitor->id] = $monitor->paused;
        }

        $findings = [];
        $seen = [];
        $owners = [];
        foreach ($manifest->services as $row) {
            $service = $row['service'];
            $id = $row['monitor_id'];
            if (isset($seen[$service])) {
                $findings[] = ['code' => 'duplicate_service'] + $row;
            }
            $seen[$service] = true;

            if ($id === null) {
                $findings[] = ['code' => 'unassigned'] + $row;

                continue;
            }

            $owners[$id] ??= $service;
            if ($owners[$id] !== $service) {
                $findings[] = ['code' => 'duplicate_monitor'] + $row;
            }

            if (!isset($paused[$id])) {
                $findings[] = ['code' => 'missing'] + $row;
            } elseif ($paused[$id]) {
                $findings[] = ['code' => 'paused'] + $row;
            }
        }

        return new self($expected, $findings);
    }

    /** @return 0|1|2 */
    public function exitCode(): int
    {
        if ($this->failure !== null) {
            return 2;
        }

        return $this->findings === [] ? 0 : 1;
    }
}
