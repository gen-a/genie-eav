<?php

declare(strict_types=1);

return [
    'enabled' => true,

    'admin' => [
        'web_prefix' => 'admin',
        'api_prefix' => 'api',
        'api_admin_prefix' => 'admin',
        'middleware' => [
            'web' => ['web'],
            'api' => ['api'],
        ],
        'per_page' => 20,
    ],
];
