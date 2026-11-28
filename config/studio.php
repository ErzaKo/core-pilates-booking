<?php

/*
| The studio's public contact details, shown on the booking pages.
| Can be overridden in .env (an empty value there falls back to these).
*/
return [

    'phone' => env('STUDIO_PHONE') ?: '+383 48 566 092',

    'address' => env('STUDIO_ADDRESS') ?: 'Gëzim Sahiti, Ferizaj',

    // Handle without the @.
    'instagram' => env('STUDIO_INSTAGRAM') ?: 'core_pilatesstudioo',

];
