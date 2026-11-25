<?php

return [

    /*
    | How many days ahead a single session can be booked (today included).
    | The studio allows booking up to one week ahead.
    */
    'days_ahead' => (int) env('BOOKING_DAYS_AHEAD', 7),

    /*
    | Clients must cancel at least this many hours before the class starts.
    | Later cancellations are still possible by the studio, but marked as late.
    */
    'cancel_hours_before' => (int) env('BOOKING_CANCEL_HOURS_BEFORE', 3),

];
