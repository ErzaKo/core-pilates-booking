<?php

/*
| The studio's public contact details, shown on the booking pages.
| Can be overridden in .env; anything left empty is simply not shown.
*/
return [

    // Not provided yet.
    'phone' => env('STUDIO_PHONE'),

    'address' => env('STUDIO_ADDRESS', 'Gëzim Sahiti, Ferizaj'),

    // Handle without the @.
    'instagram' => env('STUDIO_INSTAGRAM', 'core_pilatesstudioo'),

];
