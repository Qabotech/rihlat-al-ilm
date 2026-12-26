<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per (slug, version, locale). The "current" version of a slug is
        // the one with the latest published_at that is <= now.
        Schema::create('legal_documents', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 32);      // terms|privacy
            $table->string('version', 32);   // e.g. 2025-01-15
            $table->string('locale', 2);     // ar|en
            $table->string('title');
            $table->text('summary_of_changes')->nullable();
            $table->timestamp('published_at');
            $table->string('body_path_or_text', 2048); // path relative to resources/legal, or inline markdown
            $table->timestamps();
            $table->unique(['slug', 'version', 'locale']);
            $table->index(['slug', 'published_at']);
        });

        // APPEND-ONLY audit trail. No updated_at; the LegalAcceptance model refuses
        // updates and deletes at the application layer.
        Schema::create('legal_acceptances', function (Blueprint $table) {
            $table->id();
            // Kept (user_id nulled) if the account is deleted, so the audit trail survives.
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('document_slug', 32);   // terms|privacy|guardian_consent
            $table->string('document_version', 32);
            $table->string('locale', 2)->nullable();
            $table->timestamp('accepted_at');
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->index(['user_id', 'document_slug', 'accepted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legal_acceptances');
        Schema::dropIfExists('legal_documents');
    }
};
