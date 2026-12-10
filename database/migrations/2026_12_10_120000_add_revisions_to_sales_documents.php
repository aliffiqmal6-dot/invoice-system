<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Controlled revisions: an issued quotation or invoice may be changed (e.g. the client switches
 * package) while keeping its number. Every revision has a reason, gets its own frozen snapshot,
 * and earlier versions stay on record. The database only accepts changes to an issued document
 * through the revision protocol:
 *
 *   1. UPDATE … SET revising = true, revision = revision + 1   (nothing else may change)
 *   2. change line items / deposit schedule                      (allowed while revising)
 *   3. UPDATE … SET <new content>, revising = false              (allowed because OLD.revising)
 *
 * The number never changes, and a document never goes back to draft.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['quotations', 'invoices'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->unsignedSmallInteger('revision')->default(1);
                $t->boolean('revising')->default(false);
                $t->timestampTz('revised_at')->nullable();
                $t->text('revision_reason')->nullable();
            });
        }

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION sales_lines_block_when_issued() RETURNS trigger AS $$
            DECLARE
                parent_status text;
                parent_revising boolean;
                parent_id bigint;
            BEGIN
                IF TG_TABLE_NAME = 'quotation_items' THEN
                    parent_id := COALESCE(NEW.quotation_id, OLD.quotation_id);
                    SELECT status, revising INTO parent_status, parent_revising FROM quotations WHERE id = parent_id;
                ELSE
                    parent_id := COALESCE(NEW.invoice_id, OLD.invoice_id);
                    SELECT status, revising INTO parent_status, parent_revising FROM invoices WHERE id = parent_id;
                END IF;

                IF parent_status IS NOT NULL AND parent_status <> 'draft' AND NOT parent_revising THEN
                    RAISE EXCEPTION '% cannot change: document % is % (use a revision)', TG_TABLE_NAME, parent_id, parent_status
                        USING ERRCODE = 'integrity_constraint_violation';
                END IF;

                IF TG_OP = 'DELETE' THEN RETURN OLD; END IF;
                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;

            CREATE OR REPLACE FUNCTION sales_document_freeze() RETURNS trigger AS $$
            DECLARE
                content_changed boolean;
            BEGIN
                IF OLD.number IS NOT NULL AND NEW.number IS DISTINCT FROM OLD.number THEN
                    RAISE EXCEPTION '% %: the document number never changes', TG_TABLE_NAME, OLD.id
                        USING ERRCODE = 'integrity_constraint_violation';
                END IF;

                IF OLD.status = 'draft' THEN
                    RETURN NEW;
                END IF;

                IF NEW.status = 'draft' THEN
                    RAISE EXCEPTION '% %: an issued document cannot go back to draft', TG_TABLE_NAME, OLD.id
                        USING ERRCODE = 'integrity_constraint_violation';
                END IF;

                content_changed :=
                    NEW.customer_id IS DISTINCT FROM OLD.customer_id OR
                    NEW.issue_date IS DISTINCT FROM OLD.issue_date OR
                    NEW.event_date IS DISTINCT FROM OLD.event_date OR
                    NEW.event_time IS DISTINCT FROM OLD.event_time OR
                    NEW.venue IS DISTINCT FROM OLD.venue OR
                    NEW.duration IS DISTINCT FROM OLD.duration OR
                    NEW.booking_reference IS DISTINCT FROM OLD.booking_reference OR
                    NEW.discount_type IS DISTINCT FROM OLD.discount_type OR
                    NEW.discount_value IS DISTINCT FROM OLD.discount_value OR
                    NEW.subtotal_sen IS DISTINCT FROM OLD.subtotal_sen OR
                    NEW.discount_sen IS DISTINCT FROM OLD.discount_sen OR
                    NEW.tax_sen IS DISTINCT FROM OLD.tax_sen OR
                    NEW.total_sen IS DISTINCT FROM OLD.total_sen OR
                    NEW.terms IS DISTINCT FROM OLD.terms OR
                    NEW.notes IS DISTINCT FROM OLD.notes;

                IF OLD.revising THEN
                    -- Step 3: content may change; the revision counter may not.
                    IF NEW.revision <> OLD.revision THEN
                        RAISE EXCEPTION '% %: revision counter changed during a revision', TG_TABLE_NAME, OLD.id
                            USING ERRCODE = 'integrity_constraint_violation';
                    END IF;
                    RETURN NEW;
                END IF;

                IF NEW.revising THEN
                    -- Step 1: open a revision, changing nothing else.
                    IF NEW.revision <> OLD.revision + 1 OR content_changed THEN
                        RAISE EXCEPTION '% %: a revision must start on its own with revision + 1', TG_TABLE_NAME, OLD.id
                            USING ERRCODE = 'integrity_constraint_violation';
                    END IF;
                    RETURN NEW;
                END IF;

                IF content_changed OR NEW.revision <> OLD.revision THEN
                    RAISE EXCEPTION '% % is % and cannot be edited (use a revision)', TG_TABLE_NAME, OLD.id, OLD.status
                        USING ERRCODE = 'integrity_constraint_violation';
                END IF;

                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;
        SQL);
    }

    public function down(): void
    {
        // Restore the strict pre-revision triggers.
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION sales_lines_block_when_issued() RETURNS trigger AS $$
            DECLARE parent_status text; parent_id bigint;
            BEGIN
                IF TG_TABLE_NAME = 'quotation_items' THEN
                    parent_id := COALESCE(NEW.quotation_id, OLD.quotation_id);
                    SELECT status INTO parent_status FROM quotations WHERE id = parent_id;
                ELSE
                    parent_id := COALESCE(NEW.invoice_id, OLD.invoice_id);
                    SELECT status INTO parent_status FROM invoices WHERE id = parent_id;
                END IF;
                IF parent_status IS NOT NULL AND parent_status <> 'draft' THEN
                    RAISE EXCEPTION '% cannot change: document % is %', TG_TABLE_NAME, parent_id, parent_status USING ERRCODE = 'integrity_constraint_violation';
                END IF;
                IF TG_OP = 'DELETE' THEN RETURN OLD; END IF;
                RETURN NEW;
            END; $$ LANGUAGE plpgsql;

            CREATE OR REPLACE FUNCTION sales_document_freeze() RETURNS trigger AS $$
            BEGIN
                IF OLD.status <> 'draft' AND (
                    NEW.number IS DISTINCT FROM OLD.number OR NEW.customer_id IS DISTINCT FROM OLD.customer_id OR
                    NEW.issue_date IS DISTINCT FROM OLD.issue_date OR NEW.event_date IS DISTINCT FROM OLD.event_date OR
                    NEW.venue IS DISTINCT FROM OLD.venue OR NEW.subtotal_sen IS DISTINCT FROM OLD.subtotal_sen OR
                    NEW.discount_sen IS DISTINCT FROM OLD.discount_sen OR NEW.tax_sen IS DISTINCT FROM OLD.tax_sen OR
                    NEW.total_sen IS DISTINCT FROM OLD.total_sen OR NEW.terms IS DISTINCT FROM OLD.terms OR
                    NEW.notes IS DISTINCT FROM OLD.notes OR NEW.status = 'draft'
                ) THEN
                    RAISE EXCEPTION '% % is % and cannot be edited', TG_TABLE_NAME, OLD.id, OLD.status USING ERRCODE = 'integrity_constraint_violation';
                END IF;
                RETURN NEW;
            END; $$ LANGUAGE plpgsql;
        SQL);

        foreach (['quotations', 'invoices'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn(['revision', 'revising', 'revised_at', 'revision_reason']));
        }
    }
};
