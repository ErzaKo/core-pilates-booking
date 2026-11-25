<?php

return [

    /*
    | How many days ahead a single session can be booked (today included).
    | The studio allows booking up to one week ahead.
    */
    'days_ahead' => (int) env('BOOKING_DAYS_AHEAD', 7),

];
