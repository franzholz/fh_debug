<?php

declare(strict_types=1);

use JambageCom\FhDebug\Middleware\Bootstrap;

return [
    'backend' => [
        'jambagecom/fh-debug/preprocessing' => [
            'target' => Bootstrap::class,
            'before' => [
                'typo3/cms-backend/locked-backend',
            ],
        ],
    ],
    'frontend' => [
        'jambagecom/fh-debug/preprocessing' => [
            'target' => Bootstrap::class,
            'before' => [
                'typo3/cms-frontend/maintenance-mode',
            ],
        ],
    ],
];
