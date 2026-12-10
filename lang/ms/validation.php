<?php

/*
 * Malay messages for the validation rules this app uses. Rules not listed here
 * fall back to the English messages in lang/en/validation.php.
 */
return [
    'between' => [
        'numeric' => ':attribute mesti antara :min dan :max.',
        'string' => ':attribute mesti antara :min dan :max aksara.',
    ],
    'boolean' => ':attribute mesti benar atau palsu.',
    'confirmed' => 'Pengesahan :attribute tidak sepadan.',
    'current_password' => 'Kata laluan tidak betul.',
    'email' => ':attribute mesti alamat e-mel yang sah.',
    'enum' => ':attribute yang dipilih tidak sah.',
    'in' => ':attribute yang dipilih tidak sah.',
    'integer' => ':attribute mesti nombor bulat.',
    'max' => [
        'numeric' => ':attribute tidak boleh melebihi :max.',
        'string' => ':attribute tidak boleh melebihi :max aksara.',
    ],
    'min' => [
        'numeric' => ':attribute mesti sekurang-kurangnya :min.',
        'string' => ':attribute mesti sekurang-kurangnya :min aksara.',
    ],
    'password' => [
        'letters' => ':attribute mesti mengandungi sekurang-kurangnya satu huruf.',
        'mixed' => ':attribute mesti mengandungi huruf besar dan huruf kecil.',
        'numbers' => ':attribute mesti mengandungi sekurang-kurangnya satu nombor.',
        'symbols' => ':attribute mesti mengandungi sekurang-kurangnya satu simbol.',
        'uncompromised' => ':attribute ini pernah bocor dalam kebocoran data. Sila pilih yang lain.',
    ],
    'regex' => 'Format :attribute tidak sah.',
    'required' => ':attribute diperlukan.',
    'string' => ':attribute mesti teks.',
    'unique' => ':attribute ini sudah digunakan.',
    'url' => ':attribute mesti URL yang sah.',

    'attributes' => [
        'legal_name' => 'nama perniagaan berdaftar',
        'trading_name' => 'nama dagangan',
        'ssm_registration_no' => 'no. pendaftaran SSM',
        'tin' => 'TIN',
        'sst_registration_no' => 'no. pendaftaran SST',
        'address_line1' => 'alamat baris 1',
        'address_line2' => 'alamat baris 2',
        'postcode' => 'poskod',
        'city' => 'bandar',
        'state' => 'negeri',
        'phone' => 'telefon',
        'email' => 'e-mel',
        'website' => 'laman web',
        'bank_name' => 'nama bank',
        'bank_account_name' => 'nama akaun',
        'bank_account_no' => 'no. akaun',
        'default_locale' => 'bahasa dokumen',
        'fiscal_year_start_month' => 'bulan mula tahun kewangan',
        'default_payment_terms_days' => 'tempoh bayaran',
        'quotation_terms' => 'terma sebut harga',
        'invoice_terms' => 'terma invois',
        'name' => 'nama',
        'role' => 'peranan',
        'password' => 'kata laluan',
        'current_password' => 'kata laluan semasa',
        'code' => 'kod',
        'recovery_code' => 'kod pemulihan',
    ],
];
