<?php

return [
    'driver' => env('SCOUT_DRIVER', 'meilisearch'),

    'prefix' => env('SCOUT_PREFIX', ''),

    'queue' => env('SCOUT_QUEUE', false),

    'chunk' => env('SCOUT_CHUNK', 500),

    'after_commit' => false,

    'soft_delete' => false,

    'algolia' => [
        'id' => env('ALGOLIA_APP_ID'),
        'secret' => env('ALGOLIA_SECRET'),
    ],

    'database' => [
        'mode' => 'n-gram',
    ],

    'meilisearch' => [
        'host' => env('MEILISEARCH_HOST', 'http://127.0.0.1:7700'),
        'key' => env('MEILISEARCH_KEY', null),
        'index-settings' => [
            App\Models\Document::class => [
                'filterableAttributes' => ['directory', 'extension', 'mime'],
                'sortableAttributes' => ['modified_at'],
                'searchableAttributes' => ['name', 'path', 'text'],
            ],
        ],
    ],
];
