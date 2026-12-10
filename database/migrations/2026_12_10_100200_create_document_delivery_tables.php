<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The exact content of an issued document, frozen. PDFs are rendered from this, never from live data.
        Schema::create('document_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('documentable_type', 50);
            $table->unsignedBigInteger('documentable_id');
            $table->unsignedSmallInteger('version')->default(1);
            $table->string('template_version', 20);
            $table->jsonb('payload');
            $table->char('payload_sha256', 64);
            $table->timestampTz('created_at')->useCurrent();

            $table->unique(['documentable_type', 'documentable_id', 'version']);
        });

        // Rendered PDF files (a cache of the snapshot). Kept on the private disk with a content hash.
        Schema::create('document_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_snapshot_id')->unique()->constrained()->restrictOnDelete();
            $table->string('disk', 20);
            $table->string('path');
            $table->unsignedInteger('size_bytes');
            $table->char('sha256', 64);
            $table->string('renderer', 40);
            $table->timestampTz('created_at')->useCurrent();
        });

        // Expiring, revocable links a client opens without signing in. Only the token's hash is stored.
        Schema::create('document_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('documentable_type', 50);
            $table->unsignedBigInteger('documentable_id');
            $table->char('token_hash', 64)->unique();
            $table->timestampTz('expires_at');
            $table->timestampTz('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('view_count')->default(0);
            $table->timestampTz('last_viewed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['documentable_type', 'documentable_id']);
        });

        // Every attempt to give a document to a client. "delivered" is only used when a provider confirms it.
        Schema::create('delivery_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('documentable_type', 50);
            $table->unsignedBigInteger('documentable_id');
            $table->string('channel', 20);
            $table->string('status', 20);
            $table->string('recipient')->nullable();
            $table->foreignId('document_link_id')->nullable()->constrained()->nullOnDelete();
            $table->text('detail')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['documentable_type', 'documentable_id']);
        });
        DB::statement("ALTER TABLE delivery_logs ADD CONSTRAINT delivery_logs_channel_chk CHECK (channel IN ('download', 'print', 'share', 'whatsapp_link', 'copy_link', 'email', 'client_view'))");
        DB::statement("ALTER TABLE delivery_logs ADD CONSTRAINT delivery_logs_status_chk CHECK (status IN ('queued', 'sent', 'failed', 'delivered', 'opened'))");

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION append_only_block() RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION '% is append-only (% blocked)', TG_TABLE_NAME, TG_OP
                    USING ERRCODE = 'insufficient_privilege';
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER document_snapshots_append_only BEFORE UPDATE OR DELETE ON document_snapshots
                FOR EACH ROW EXECUTE FUNCTION append_only_block();
            CREATE TRIGGER document_files_append_only BEFORE UPDATE OR DELETE ON document_files
                FOR EACH ROW EXECUTE FUNCTION append_only_block();
            CREATE TRIGGER delivery_logs_append_only BEFORE UPDATE OR DELETE ON delivery_logs
                FOR EACH ROW EXECUTE FUNCTION append_only_block();
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP TRIGGER IF EXISTS delivery_logs_append_only ON delivery_logs;
            DROP TRIGGER IF EXISTS document_files_append_only ON document_files;
            DROP TRIGGER IF EXISTS document_snapshots_append_only ON document_snapshots;
            DROP FUNCTION IF EXISTS append_only_block();
        SQL);
        Schema::dropIfExists('delivery_logs');
        Schema::dropIfExists('document_links');
        Schema::dropIfExists('document_files');
        Schema::dropIfExists('document_snapshots');
    }
};
