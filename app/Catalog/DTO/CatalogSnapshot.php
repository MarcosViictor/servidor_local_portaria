<?php

namespace App\Catalog\DTO;

use Carbon\CarbonInterface;

class CatalogSnapshot
{
    public function __construct(
        public readonly CarbonInterface $generatedAt,
        public readonly array $gates,
        public readonly array $groups,
        public readonly array $vehicles,
        public readonly array $staff,
        public readonly array $groupGateLinks,
        public readonly array $tagGroupLinks,
        public readonly array $schedules,
        public readonly array $events = [],
    ) {}

    public static function empty(): self
    {
        return new self(now(), [], [], [], [], [], [], []);
    }
}
