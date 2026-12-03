<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Personal Access PIN / Password
    |--------------------------------------------------------------------------
    |
    | Set IPL_ACCESS_PIN in your .env or Vercel Environment Variables to protect
    | this personal IPL application behind a login screen. Leave empty only if
    | you intentionally want open local access without login.
    |
    */
    'access_pin' => env('IPL_ACCESS_PIN', ''),

    'owner_name' => env('IPL_OWNER_NAME', 'Admin Pribadi'),
];
