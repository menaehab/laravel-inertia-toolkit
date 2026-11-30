<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Pagination Per-Page Options
    |--------------------------------------------------------------------------
    |
    | Allowed page sizes used by PerPageRule and DataTable components.
    |
    */
    'per_page_options' => [10, 25, 50, 100],

    /*
    |--------------------------------------------------------------------------
    | Translation File / Prefix
    |--------------------------------------------------------------------------
    |
    | Default translation prefix used by HasActivityLog and CRUD generators.
    |
    */
    'translation_prefix' => 'keywords',

    /*
    |--------------------------------------------------------------------------
    | CRUD Generator Paths
    |--------------------------------------------------------------------------
    */
    'crud' => [
        'pages_path' => 'resources/js/pages',
        'components_path' => 'resources/js/components/forms',
        'types_path' => 'resources/js/types',
    ],
];
