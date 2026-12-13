<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 120)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('documentation_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('slug', 150)->unique();
            $table->text('description')->nullable();
            $table->string('university_format', 120)->default('Standard Engineering A4');
            $table->string('font_family', 80)->default('Times New Roman');
            $table->unsignedSmallInteger('body_font_size')->default(12);
            $table->unsignedSmallInteger('heading_font_size')->default(14);
            $table->decimal('line_spacing', 3, 2)->default(1.50);
            $table->string('page_size', 20)->default('A4');
            $table->decimal('margin_top_mm', 5, 2)->default(25.40);
            $table->decimal('margin_bottom_mm', 5, 2)->default(25.40);
            $table->decimal('margin_left_mm', 5, 2)->default(25.40);
            $table->decimal('margin_right_mm', 5, 2)->default(25.40);
            $table->string('header_text')->nullable();
            $table->string('footer_text')->default('SL IT Solutions — Final Year Project Report');
            $table->boolean('is_default')->default(false)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('documentation_chapters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('documentation_templates')->cascadeOnDelete();
            $table->unsignedInteger('chapter_number')->default(1);
            $table->string('title', 200);
            $table->string('slug', 200);
            $table->string('chapter_type', 30)->default('chapter'); // front_matter, chapter, back_matter
            $table->longText('default_content_html')->nullable();
            $table->text('instructions')->nullable();
            $table->unsignedInteger('sort_order')->default(1);
            $table->boolean('is_required')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['template_id', 'sort_order']);
        });

        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('assigned_staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('project_categories')->nullOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('documentation_templates')->nullOnDelete();

            $table->string('student_name');
            $table->string('roll_number', 60)->index();
            $table->string('college_name');
            $table->string('department');
            $table->string('university_name');
            $table->string('academic_year', 30)->index();

            $table->string('project_title');
            $table->string('project_domain', 150);
            $table->string('guide_name');
            $table->string('guide_designation', 150);

            $table->text('project_abstract');
            $table->text('project_objectives');
            $table->text('technologies_used');
            $table->text('software_requirements');
            $table->text('hardware_requirements');
            $table->longText('project_description');

            $table->string('status', 40)->default('draft')->index();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('project_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('member_name');
            $table->string('roll_number', 60)->nullable();
            $table->string('role_in_team', 100)->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->unsignedInteger('sort_order')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_members');
        Schema::dropIfExists('projects');
        Schema::dropIfExists('documentation_chapters');
        Schema::dropIfExists('documentation_templates');
        Schema::dropIfExists('project_categories');
    }
};
