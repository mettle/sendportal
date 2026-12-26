<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Unlayer Project ID
    |--------------------------------------------------------------------------
    |
    | Public project id from the Unlayer developer console
    | (Project → Settings). Used by the embed editor only.
    |
    */

    'project_id' => (int) env('UNLAYER_PROJECT_ID', 0),

    /*
    |--------------------------------------------------------------------------
    | Display mode
    |--------------------------------------------------------------------------
    |
    | Unlayer displayMode for the builder. SendPortal emails use "email".
    |
    */

    'display_mode' => env('UNLAYER_DISPLAY_MODE', 'email'),

    /*
    |--------------------------------------------------------------------------
    | Editor height
    |--------------------------------------------------------------------------
    */

    'editor_height' => env('UNLAYER_EDITOR_HEIGHT', '700px'),

];
