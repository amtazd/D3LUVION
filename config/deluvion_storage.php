<?php

return [

    'url' => env('SUPABASE_URL'),

    'key' => env('SUPABASE_STORAGE_KEY'),

    'bucket' => env(
        'SUPABASE_STORAGE_BUCKET',
        'deluvion-monitoring'
    ),

    'timeout' => (int) env(
        'SUPABASE_STORAGE_TIMEOUT',
        30
    ),

    'max_size_kb' => (int) env(
        'PHOTO_MAX_SIZE_KB',
        2048
    ),

    'node_tokens' => [

        '2' => env('PHOTO_API_TOKEN_NODE_2'),

    ],

];
