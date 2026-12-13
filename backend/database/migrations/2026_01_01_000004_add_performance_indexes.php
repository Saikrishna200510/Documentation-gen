<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'idx_projects_status_created');
            $table->index(['user_id', 'created_at'], 'idx_projects_user_created');
            $table->index(['assigned_staff_id', 'status'], 'idx_projects_staff_status');
            $table->index('department', 'idx_projects_department');
            $table->index('project_title', 'idx_projects_title');
            $table->index('student_name', 'idx_projects_student_name');
        });

        Schema::table('project_documents', function (Blueprint $table) {
            $table->index(['project_id', 'created_at'], 'idx_project_docs_project_created');
        });

        Schema::table('generated_files', function (Blueprint $table) {
            $table->string('source_hash', 64)->nullable()->after('checksum');
            $table->index(['project_document_id', 'file_type', 'source_hash'], 'idx_generated_files_reuse');
            $table->index(['project_id', 'file_type', 'created_at'], 'idx_generated_files_history');
        });

        Schema::table('approvals', function (Blueprint $table) {
            $table->index(['project_id', 'created_at'], 'idx_approvals_project_created');
            $table->index(['reviewer_id', 'status'], 'idx_approvals_reviewer_status');
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->index('created_at', 'idx_activity_logs_created');
            $table->index(['user_id', 'created_at'], 'idx_activity_logs_user_created');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index(['role_id', 'is_active'], 'idx_users_role_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('idx_users_role_active');
        });
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropIndex('idx_activity_logs_user_created');
            $table->dropIndex('idx_activity_logs_created');
        });
        Schema::table('approvals', function (Blueprint $table) {
            $table->dropIndex('idx_approvals_reviewer_status');
            $table->dropIndex('idx_approvals_project_created');
        });
        Schema::table('generated_files', function (Blueprint $table) {
            $table->dropIndex('idx_generated_files_history');
            $table->dropIndex('idx_generated_files_reuse');
            $table->dropColumn('source_hash');
        });
        Schema::table('project_documents', function (Blueprint $table) {
            $table->dropIndex('idx_project_docs_project_created');
        });
        Schema::table('projects', function (Blueprint $table) {
            $table->dropIndex('idx_projects_student_name');
            $table->dropIndex('idx_projects_title');
            $table->dropIndex('idx_projects_department');
            $table->dropIndex('idx_projects_staff_status');
            $table->dropIndex('idx_projects_user_created');
            $table->dropIndex('idx_projects_status_created');
        });
    }
};
