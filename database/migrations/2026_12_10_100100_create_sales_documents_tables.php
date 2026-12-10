<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Gap-free, concurrency-safe numbering: one row per company/type/year, taken with SELECT ... FOR UPDATE.
        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('doc_type', 20);
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_value')->default(0);
            $table->timestamps();

            $table->unique(['company_id', 'doc_type', 'year']);
        });

        foreach (['quotations', 'invoices'] as $docTable) {
            Schema::create($docTable, function (Blueprint $table) use ($docTable) {
                $table->id();
                $table->foreignId('company_id')->constrained()->restrictOnDelete();
                $table->foreignId('customer_id')->constrained()->restrictOnDelete();
                $table->string('status', 20)->default('draft');
                $table->string('number', 30)->nullable();

                if ($docTable === 'quotations') {
                    $table->date('valid_until')->nullable();
                    $table->timestampTz('accepted_at')->nullable();
                    $table->string('acceptance_method', 20)->nullable(); // manual | client_link
                    $table->jsonb('acceptance_evidence')->nullable();
                    $table->timestampTz('rejected_at')->nullable();
                    $table->text('rejection_reason')->nullable();
                } else {
                    $table->foreignId('quotation_id')->nullable()->unique()->constrained()->restrictOnDelete();
                    $table->date('due_date')->nullable();
                    $table->string('service_status', 20)->default('scheduled');
                    $table->timestampTz('voided_at')->nullable();
                    $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
                    $table->text('void_reason')->nullable();
                }

                $table->date('issue_date')->nullable();
                $table->date('event_date')->nullable();
                $table->string('event_time', 40)->nullable();
                $table->string('venue')->nullable();
                $table->string('duration', 40)->nullable();
                $table->string('booking_reference', 40)->nullable();
                $table->text('notes')->nullable();
                $table->text('terms')->nullable();

                $table->string('discount_type', 10)->default('none'); // none | percent | amount
                $table->bigInteger('discount_value')->default(0);     // basis points for percent, sen for amount
                $table->bigInteger('subtotal_sen')->default(0);
                $table->bigInteger('discount_sen')->default(0);
                $table->bigInteger('tax_sen')->default(0);
                $table->bigInteger('total_sen')->default(0);
                $table->char('currency', 3)->default('MYR');

                $table->timestampTz('issued_at')->nullable();
                $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['company_id', 'number']);
                $table->index(['company_id', 'status']);
                $table->index(['company_id', 'customer_id']);
            });

            $singular = rtrim($docTable, 's');
            Schema::create("{$singular}_items", function (Blueprint $table) use ($docTable, $singular) {
                $table->id();
                $table->foreignId("{$singular}_id")->constrained($docTable)->cascadeOnDelete();
                $table->unsignedSmallInteger('position');
                $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
                $table->string('description', 500);
                $table->text('details')->nullable();
                $table->decimal('quantity', 12, 3);
                $table->string('unit', 20)->nullable();
                $table->bigInteger('unit_price_sen');
                $table->bigInteger('amount_sen');
                $table->timestamps();

                $table->index(["{$singular}_id", 'position']);
            });

            DB::statement("ALTER TABLE {$singular}_items ADD CONSTRAINT {$singular}_items_qty_chk CHECK (quantity > 0)");
            DB::statement("ALTER TABLE {$singular}_items ADD CONSTRAINT {$singular}_items_price_chk CHECK (unit_price_sen >= 0 AND amount_sen >= 0)");
            DB::statement("ALTER TABLE {$docTable} ADD CONSTRAINT {$docTable}_amounts_chk CHECK (subtotal_sen >= 0 AND discount_sen >= 0 AND discount_sen <= subtotal_sen AND tax_sen >= 0 AND total_sen = subtotal_sen - discount_sen + tax_sen)");
            DB::statement("ALTER TABLE {$docTable} ADD CONSTRAINT {$docTable}_discount_chk CHECK (discount_type IN ('none', 'percent', 'amount') AND discount_value >= 0 AND (discount_type <> 'percent' OR discount_value <= 10000))");
            DB::statement("ALTER TABLE {$docTable} ADD CONSTRAINT {$docTable}_number_chk CHECK ((status = 'draft') = (number IS NULL))");
        }

        DB::statement("ALTER TABLE quotations ADD CONSTRAINT quotations_status_chk CHECK (status IN ('draft', 'issued', 'accepted', 'rejected'))");
        DB::statement("ALTER TABLE invoices ADD CONSTRAINT invoices_status_chk CHECK (status IN ('draft', 'issued', 'voided'))");
        DB::statement("ALTER TABLE invoices ADD CONSTRAINT invoices_service_chk CHECK (service_status IN ('scheduled', 'completed', 'cancelled'))");

        Schema::create('invoice_installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('label', 100);
            $table->date('due_date')->nullable();
            $table->bigInteger('amount_sen');
            $table->timestamps();
        });
        DB::statement('ALTER TABLE invoice_installments ADD CONSTRAINT invoice_installments_amount_chk CHECK (amount_sen > 0)');

        // Issued documents are immutable: line items and deposit schedules can only change while the parent is a draft.
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION sales_lines_block_when_issued() RETURNS trigger AS $$
            DECLARE
                parent_status text;
                parent_id bigint;
            BEGIN
                IF TG_TABLE_NAME = 'quotation_items' THEN
                    parent_id := COALESCE(NEW.quotation_id, OLD.quotation_id);
                    SELECT status INTO parent_status FROM quotations WHERE id = parent_id;
                ELSE
                    parent_id := COALESCE(NEW.invoice_id, OLD.invoice_id);
                    SELECT status INTO parent_status FROM invoices WHERE id = parent_id;
                END IF;

                IF parent_status IS NOT NULL AND parent_status <> 'draft' THEN
                    RAISE EXCEPTION '% cannot change: document % is %', TG_TABLE_NAME, parent_id, parent_status
                        USING ERRCODE = 'integrity_constraint_violation';
                END IF;

                IF TG_OP = 'DELETE' THEN RETURN OLD; END IF;
                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER quotation_items_immutable BEFORE INSERT OR UPDATE OR DELETE ON quotation_items
                FOR EACH ROW EXECUTE FUNCTION sales_lines_block_when_issued();
            CREATE TRIGGER invoice_items_immutable BEFORE INSERT OR UPDATE OR DELETE ON invoice_items
                FOR EACH ROW EXECUTE FUNCTION sales_lines_block_when_issued();
            CREATE TRIGGER invoice_installments_immutable BEFORE INSERT OR UPDATE OR DELETE ON invoice_installments
                FOR EACH ROW EXECUTE FUNCTION sales_lines_block_when_issued();

            -- Once issued, the number, customer, dates, event details and amounts of a document never change.
            CREATE OR REPLACE FUNCTION sales_document_freeze() RETURNS trigger AS $$
            BEGIN
                IF OLD.status <> 'draft' AND (
                    NEW.number IS DISTINCT FROM OLD.number OR
                    NEW.customer_id IS DISTINCT FROM OLD.customer_id OR
                    NEW.issue_date IS DISTINCT FROM OLD.issue_date OR
                    NEW.event_date IS DISTINCT FROM OLD.event_date OR
                    NEW.venue IS DISTINCT FROM OLD.venue OR
                    NEW.subtotal_sen IS DISTINCT FROM OLD.subtotal_sen OR
                    NEW.discount_sen IS DISTINCT FROM OLD.discount_sen OR
                    NEW.tax_sen IS DISTINCT FROM OLD.tax_sen OR
                    NEW.total_sen IS DISTINCT FROM OLD.total_sen OR
                    NEW.terms IS DISTINCT FROM OLD.terms OR
                    NEW.notes IS DISTINCT FROM OLD.notes OR
                    NEW.status = 'draft'
                ) THEN
                    RAISE EXCEPTION '% % is % and cannot be edited', TG_TABLE_NAME, OLD.id, OLD.status
                        USING ERRCODE = 'integrity_constraint_violation';
                END IF;
                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER quotations_freeze BEFORE UPDATE ON quotations FOR EACH ROW EXECUTE FUNCTION sales_document_freeze();
            CREATE TRIGGER invoices_freeze BEFORE UPDATE ON invoices FOR EACH ROW EXECUTE FUNCTION sales_document_freeze();
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP TRIGGER IF EXISTS invoices_freeze ON invoices;
            DROP TRIGGER IF EXISTS quotations_freeze ON quotations;
            DROP FUNCTION IF EXISTS sales_document_freeze();
            DROP TRIGGER IF EXISTS invoice_installments_immutable ON invoice_installments;
            DROP TRIGGER IF EXISTS invoice_items_immutable ON invoice_items;
            DROP TRIGGER IF EXISTS quotation_items_immutable ON quotation_items;
            DROP FUNCTION IF EXISTS sales_lines_block_when_issued();
        SQL);
        Schema::dropIfExists('invoice_installments');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('quotation_items');
        Schema::dropIfExists('quotations');
        Schema::dropIfExists('document_sequences');
    }
};
