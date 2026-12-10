<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('quotation_prefix', 10)->default('QUO');
            $table->string('invoice_prefix', 10)->default('INV');
            $table->unsignedSmallInteger('quotation_valid_days')->default(14);
        });
        DB::statement("ALTER TABLE companies ADD CONSTRAINT companies_prefix_chk CHECK (quotation_prefix ~ '^[A-Z0-9]{1,10}$' AND invoice_prefix ~ '^[A-Z0-9]{1,10}$')");

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('type', 10); // company | person
            $table->string('name');
            $table->string('contact_person')->nullable();
            $table->string('registration_no', 40)->nullable();
            $table->string('tin', 40)->nullable();
            $table->string('sst_registration_no', 40)->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('address_line1')->nullable();
            $table->string('address_line2')->nullable();
            $table->string('postcode', 10)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state', 100)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['company_id', 'name']);
        });
        DB::statement("ALTER TABLE customers ADD CONSTRAINT customers_type_chk CHECK (type IN ('company', 'person'))");

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('sku', 40);
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('category', 20); // photobooth | booth_360 | ai_booth | addon | other
            $table->string('unit', 20)->default('pakej');
            $table->bigInteger('unit_price_sen');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'sku']);
            $table->index(['company_id', 'is_active']);
        });
        DB::statement('ALTER TABLE products ADD CONSTRAINT products_price_chk CHECK (unit_price_sen >= 0)');
        DB::statement("ALTER TABLE products ADD CONSTRAINT products_category_chk CHECK (category IN ('photobooth', 'booth_360', 'ai_booth', 'addon', 'other'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
        Schema::dropIfExists('customers');
        DB::statement('ALTER TABLE companies DROP CONSTRAINT IF EXISTS companies_prefix_chk');
        Schema::table('companies', fn (Blueprint $table) => $table->dropColumn(['quotation_prefix', 'invoice_prefix', 'quotation_valid_days']));
    }
};
