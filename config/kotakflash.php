<?php

return [
    /*
    | Admin and Accounts users must turn on two-factor authentication before they can use the app.
    */
    'require_mfa_for_privileged' => (bool) env('KOTAKFLASH_REQUIRE_MFA', true),

    /*
    | Interface languages. Labels are translated in lang/{locale}.json.
    */
    'locales' => ['en' => 'English', 'ms' => 'Bahasa Melayu'],

    /*
    | Private disk for issued PDFs and company logos. Locally this is the "local" disk.
    | On a host with an ephemeral filesystem (e.g. Laravel Cloud) point it at a private
    | object-storage bucket disk, e.g. KOTAKFLASH_FILES_DISK=documents.
    */
    'files_disk' => env('KOTAKFLASH_FILES_DISK', 'local'),
];
