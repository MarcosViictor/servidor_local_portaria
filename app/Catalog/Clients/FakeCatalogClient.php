<?php

namespace App\Catalog\Clients;

use App\Catalog\Contracts\CatalogClient;
use App\Catalog\DTO\CatalogSnapshot;
use Carbon\CarbonInterface;
use Throwable;

class FakeCatalogClient implements CatalogClient
{
    public ?CarbonInterface $lastSince = null;

    private ?Throwable $failure = null;

    public function __construct(private CatalogSnapshot $snapshot) {}

    public function setSnapshot(CatalogSnapshot $snapshot): void
    {
        $this->snapshot = $snapshot;
    }

    public function failWith(Throwable $failure): void
    {
        $this->failure = $failure;
    }

    public function fetchCatalog(?CarbonInterface $since): CatalogSnapshot
    {
        $this->lastSince = $since;

        if ($this->failure !== null) {
            throw $this->failure;
        }

        return $this->snapshot;
    }
}
