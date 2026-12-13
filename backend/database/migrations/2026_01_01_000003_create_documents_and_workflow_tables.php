<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('documentation_templates')->nullOnDelete();
            $table->string('title');
            $table->string('header_text')->nullable();
            $table->string('footer_text')->default('SL IT Solutions — Final Year Project Report');
            $table->boolean('show_page_numbers')->default(true);
            $table->string('page_size', 20)->default('A4');
            $table->string('status', 40)->default('generated')->index();
            $table->unsignedInteger('current_version')->default(1);
            $table->timestamp('last_autosaved_at')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('project_document_chapters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_document_id')->constrained('project_documents')->cascadeOnDelete();
            $table->foreignId('template_chapter_id')->nullable()->constrained('documentation_chapters')->nullOnDelete();
            $table->unsignedInteger('chapter_number')->default(1);
            $table->string('title', 200);
            $table->string('chapter_type', 30)->default('chapter');
            $table->longText('content_html')->nullable();
            $table->unsignedInteger('sort_order')->default(1);
            $table->unsignedInteger('word_count')->default(0);
            $table->foreignId('last_edited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_autosaved_at')->nullable();
            $table->timestamps();

            $table->index(['project_document_id', 'sort_order']);
        });

        Schema::create('document_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_document_id')->constrained('project_documents')->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->longText('snapshot_json');
            $table->string('change_summary')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['project_document_id', 'version_number']);
        });

        Schema::create('generated_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('project_document_id')->constrained('project_documents')->cascadeOnDelete();
            $table->string('file_type', 20)->index(); // docx, pdf, image
            $table->string('file_name');
            $table->string('storage_disk', 30)->default('local');
            $table->string('storage_path');
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('mime_type', 120)->nullable();
            $table->string('checksum', 64)->nullable();
            $table->unsignedInteger('download_count')->default(0);
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('project_document_id')->nullable()->constrained('project_documents')->nullOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 40)->index(); // pending, approved, revision_requested, rejected
            $table->text('remarks')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 100)->index();
            $table->string('entity_type', 80)->nullable()->index();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->text('description');
            $table->json('metadata_json')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();

            $table->index(['entity_type', 'entity_id']);
        });

        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('setting_key', 120)->unique();
            $table->text('setting_value')->nullable();
            $table->string('setting_group', 60)->default('general')->index();
            $table->string('description')->nullable();
            $table->boolean('is_public')->default(false);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('contact_inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 30)->nullable();
            $table->string('subject');
            $table->text('message');
            $table->string('status', 30)->default('new');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_inquiries');
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('approvals');
        Schema::dropIfExists('generated_files');
        Schema::dropIfExists('document_versions');
        Schema::dropIfExists('project_document_chapters');
        Schema::dropIfExists('project_documents');
    }
};
