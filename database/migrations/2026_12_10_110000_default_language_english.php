<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Owner decision 2026-12-10: English is the default language for screens and documents.
 * Malay stays available per user (screens) and per company (documents).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE companies ALTER COLUMN default_locale SET DEFAULT 'en'");
        DB::statement("ALTER TABLE users ALTER COLUMN locale SET DEFAULT 'en'");
        DB::statement("ALTER TABLE products ALTER COLUMN unit SET DEFAULT 'package'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE companies ALTER COLUMN default_locale SET DEFAULT 'ms'");
        DB::statement("ALTER TABLE users ALTER COLUMN locale SET DEFAULT 'ms'");
        DB::statement("ALTER TABLE products ALTER COLUMN unit SET DEFAULT 'pakej'");
    }
};
