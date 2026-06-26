<?php

return [
    // Global commission rate used when vendor/driver doesn't have a custom commission rate.
    // Store in percent, e.g. 10.00 for 10%.
    'default_rate' => env('DEFAULT_COMMISSION_RATE', 10.00),
];

