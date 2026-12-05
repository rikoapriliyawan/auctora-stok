<?php

return [
    'rabbitmq' => [
        'host' => env('RABBITMQ_HOST', 'host.docker.internal'),
        'port' => (int) env('RABBITMQ_PORT', 5672),
        'user' => env('RABBITMQ_USER', 'guest'),
        'password' => env('RABBITMQ_PASSWORD', 'guest'),
        'exchange' => 'auctora.events',
        'antrean' => 'stok.pembayaran_dikonfirmasi',
        'routing_key' => 'pembayaran.dikonfirmasi',
    ],
];
