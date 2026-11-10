<?php

namespace App\Counter;

final class CounterCommand
{
    /**
     * @param  array<string, mixed>  $data  Normalized intake data for intake commands.
     */
    public function __construct(
        public readonly string $opId,
        public readonly string $type,
        public readonly ?string $repairId,
        public readonly ?int $expectedVersion,
        public readonly array $data,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function digestPayload(): array
    {
        return [
            'repair_id' => $this->repairId,
            'expected_version' => $this->expectedVersion,
            'data' => $this->data,
        ];
    }
}
