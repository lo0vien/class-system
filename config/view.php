<?php

return [
    /*
    |--------------------------------------------------------------------------
    | View Storage Paths
    |--------------------------------------------------------------------------
    |
    | Laravel loads Blade templates from the resources/views directory. The
    | compiled path is kept inside storage/framework/views and is created in
    | the project so artisan view:clear and Blade compilation can always find it.
    |
    */
    'paths' => [
        resource_path('views'),
    ],

    'compiled' => env('VIEW_COMPILED_PATH') ?: storage_path('framework/views'),
];
