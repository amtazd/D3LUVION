<?php

return [

    'host' => env('MQTT_HOST', 'deluvion-mosquitto'),

    'port' => (int) env('MQTT_PORT', 8883),

    'username' => env('MQTT_USERNAME'),

    'password' => env('MQTT_PASSWORD'),

    'client_id' => env('MQTT_CLIENT_ID', 'deluvion-backend-receiver'),

    'tls' => [
        'enabled' => env('MQTT_TLS_ENABLED', true),
        'verify_peer' => env('MQTT_TLS_VERIFY_PEER', true),
        'verify_peer_name' => env('MQTT_TLS_VERIFY_PEER_NAME', true),
        'allow_self_signed' => env('MQTT_TLS_ALLOW_SELF_SIGNED', false),
        'ca_file' => env('MQTT_TLS_CA_FILE', '/app/certs/ca.crt'),
    ],

    'connection' => [
        'keep_alive' => (int) env('MQTT_KEEP_ALIVE', 60),
        'connect_timeout' => (int) env('MQTT_CONNECT_TIMEOUT', 10),
        'qos' => (int) env('MQTT_QOS', 1),
    ],

    'topics' => [
        'test' => env('MQTT_TEST_TOPIC', 'deluvion/test/telemetry'),
        'telemetry' => env('MQTT_TELEMETRY_TOPIC', 'deluvion/nodes/+/telemetry'),
        'status' => env('MQTT_STATUS_TOPIC', 'deluvion/nodes/+/status'),
    ],
    'timestamp' => [
        'max_future_seconds' => 60,
    ],

];
