<?php

return [
    'base_url' => env('CENTRAL_BASE_URL'),
    'catalog_path' => env('CENTRAL_CATALOG_PATH', '/api/gate/catalog'),
    'catalog_auth_header_value' => env('CENTRAL_CATALOG_AUTH_VALUE', 'central'),
    'catalog_driver' => env('CENTRAL_CATALOG_DRIVER', 'fake'),
    'sync_interval_minutes' => (int) env('CENTRAL_SYNC_INTERVAL_MINUTES', 5),
    'portaria_id' => (int) env('CENTRAL_PORTARIA_ID'),

    // Outbox de logs de acesso (Portaria -> Servidor Central)
    'access_log_path' => env('CENTRAL_ACCESS_LOG_PATH', '/api/gate/access-logs'),
    'access_log_auth_header_value' => env('CENTRAL_ACCESS_LOG_AUTH_VALUE', env('CENTRAL_CATALOG_AUTH_VALUE', 'central')),
    'outbox_driver' => env('CENTRAL_OUTBOX_DRIVER', 'fake'),
    'outbox_batch_size' => max(1, min(500, (int) env('CENTRAL_OUTBOX_BATCH_SIZE', 500))),
    'outbox_daily_time' => env('CENTRAL_OUTBOX_DAILY_TIME', '22:10'),
];
