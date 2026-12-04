<?php

namespace App\Catalog\Contracts;

use App\Catalog\DTO\CatalogSnapshot;
use Carbon\CarbonInterface;

interface CatalogClient
{
    /**
     * Busca o catálogo do servidor central. Quando $since é null, retorna o catálogo completo;
     * caso contrário, apenas o que mudou desde $since.
     */
    public function fetchCatalog(?CarbonInterface $since): CatalogSnapshot;
}
