<?php

return [
    'host' => env('RASPBERRY_HOST'),                       // IP:porta do Pi na LAN, ex.: 192.168.0.50:8080
    'open_path' => env('RASPBERRY_OPEN_PATH', '/open'),         // rota fixa /open
    'secret' => env('RASPBERRY_SECRET'),                     // opcional; header Authorization só se preenchido
    'timeout_seconds' => (int) env('RASPBERRY_TIMEOUT_SECONDS', 5),   // curto: operador esperando
    'driver' => env('RASPBERRY_DRIVER', 'fake'),             // fake | http
];
