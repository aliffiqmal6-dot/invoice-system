<?php

return [
    /*
    | Admin and Accounts users must turn on two-factor authentication before they can use the app.
    */
    'require_mfa_for_privileged' => (bool) env('KOTAKFLASH_REQUIRE_MFA', true),

    /*
    | Interface languages. Labels are translated in lang/{locale}.json.
    */
    'locales' => ['ms' => 'Bahasa Melayu', 'en' => 'English'],
];
