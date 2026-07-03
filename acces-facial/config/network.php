<?php

return [
    'default_access_point' => env('NETWORK_DEFAULT_ACCESS_POINT', 'default'),

    'access_point_map' => [
        env('NETWORK_ACCESS_POINT_PREFIX_LOCAL', '127.') => 'default',
        env('NETWORK_ACCESS_POINT_PREFIX_OFFICE', '10.') => 'default',
        env('NETWORK_ACCESS_POINT_PREFIX_SITE', '192.168.') => 'default',
    ],

    'access_points' => [
        'default' => [
            'camera_url' => env('NETWORK_CAMERA_URL', 'http://10.230.220.128:8080'),
            'python_url' => env('NETWORK_PYTHON_URL', 'http://10.230.220.48:5000'),
            'mqtt_url' => env('NETWORK_MQTT_URL', 'ws://10.230.220.48:9001/mqtt'),
            'mqtt_broker' => env('NETWORK_MQTT_BROKER', '10.230.220.48'),
            'esp32_url' => env('NETWORK_ESP32_URL', 'http://10.230.220.60'),
        ],
    ],
];
