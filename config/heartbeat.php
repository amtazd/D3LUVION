<?php

return [

    'topic' => 'deluvion/nodes/+/status',

    'interval' => 30,

    'offline_timeout' => 600,

    'max_message_age' => 60,

    'future_tolerance' => 10,

    'max_payload_bytes' => 4096,

    'sensor_fields' => [
        'WATER_LEVEL',
        'WATER_FLOW',
        'RAIN_OMBROMETER',
        'WIND_ANEMOMETER',
        'SIRINE_STATUS',
        'CAM_MONITOR',
        'BATTERY',
    ],

];
