<?php

require __DIR__.'/../vendor/autoload.php';

// O docker-compose exporta DB_* como variáveis de ambiente do container, o que
// popula $_SERVER — e o env() do Laravel lê $_SERVER ANTES de getenv, tendo
// precedência sobre o <env> do phpunit.xml (que só mexe em putenv/$_ENV).
// Forçamos aqui, nas três fontes, o banco de teste isolado — para que a suíte
// (que usa RefreshDatabase → migrate:fresh) JAMAIS toque o banco de dev.
$overrides = [
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => ':memory:',
    'CENTRAL_CATALOG_DRIVER' => 'fake',
];

foreach ($overrides as $key => $value) {
    putenv("{$key}={$value}");
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
}
