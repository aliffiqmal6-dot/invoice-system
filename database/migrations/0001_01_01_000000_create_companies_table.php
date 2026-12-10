<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            // Legal identity. Identifiers stay null until the owner enters them; never fabricated.
            $table->string('legal_name');
            $table->string('trading_name')->nullable();
            $table->string('ssm_registration_no', 40)->nullable();
            $table->string('tin', 40)->nullable();
            $table->string('sst_registration_no', 40)->nullable();

            // Contact and address.
            $table->string('address_line1')->nullable();
            $table->string('address_line2')->nullable();
            $table->string('postcode', 10)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state', 100)->nullable();
            $table->char('country_code', 2)->default('MY');
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->string('logo_path')->nullable();

            // Bank details printed on documents (restricted to privileged users in the UI).
            $table->string('bank_name', 100)->nullable();
            $table->string('bank_account_name')->nullable();
            $table->string('bank_account_no', 40)->nullable();

            // Defaults.
            $table->char('base_currency', 3)->default('MYR');
            $table->string('timezone', 64)->default('Asia/Kuala_Lumpur');
            $table->string('default_locale', 5)->default('ms');
            $table->unsignedSmallInteger('fiscal_year_start_month')->default(1);
            $table->unsignedSmallInteger('default_payment_terms_days')->default(14);
            $table->text('quotation_terms')->nullable();
            $table->text('invoice_terms')->nullable();

            $table->timestamps();
        });

        DB::statement('ALTER TABLE companies ADD CONSTRAINT companies_fiscal_month_chk CHECK (fiscal_year_start_month BETWEEN 1 AND 12)');
        DB::statement('ALTER TABLE companies ADD CONSTRAINT companies_terms_days_chk CHECK (default_payment_terms_days BETWEEN 0 AND 365)');
        DB::statement("ALTER TABLE companies ADD CONSTRAINT companies_locale_chk CHECK (default_locale IN ('ms', 'en'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
