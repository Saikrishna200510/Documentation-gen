<?php

namespace Tests\Feature;

use App\Models\DocumentationTemplate;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocGenApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function loginAs(string $email, string $password): string
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => $email,
            'password' => $password,
        ]);
        $response->assertStatus(200);

        return $response->json('data.token');
    }

    public function test_public_health_and_contact_endpoints_work(): void
    {
        $this->getJson('/api/health')->assertStatus(200)->assertJsonPath('status', 'ok');
        $this->getJson('/api/public/settings')->assertStatus(200)->assertJsonPath('data.company_name', 'SL IT Solutions');

        $this->postJson('/api/public/contact', [
            'name' => 'Rahul Sharma',
            'email' => 'rahul@example.com',
            'subject' => 'Final Year Project Inquiry',
            'message' => 'Need details on IEEE template.',
        ])->assertStatus(201);
    }

    public function test_unauthenticated_and_invalid_jwt_are_rejected(): void
    {
        $this->getJson('/api/projects')->assertStatus(401);
        $this->withHeader('Authorization', 'Bearer invalid.jwt.token')
            ->getJson('/api/auth/me')
            ->assertStatus(401);
    }

    public function test_student_rbac_and_project_isolation_are_enforced(): void
    {
        $studentToken = $this->loginAs('student@slitsolutions.in', 'Student@12345');

        // Student cannot access Super Admin dashboard
        $this->withToken($studentToken)->getJson('/api/dashboard/admin')->assertStatus(403);

        // Student cannot view another student's project
        $otherProject = Project::where('student_name', 'M. Ananya Reddy')->firstOrFail();
        $this->withToken($studentToken)->getJson("/api/projects/{$otherProject->id}")->assertStatus(403);
    }

    public function test_student_can_create_project_generate_21_chapters_edit_and_export_docx_and_pdf(): void
    {
        Storage::fake('local');
        $studentToken = $this->loginAs('student@slitsolutions.in', 'Student@12345');
        $template = DocumentationTemplate::where('is_default', true)->firstOrFail();

        // 1. Create Project
        $createRes = $this->withToken($studentToken)->postJson('/api/projects', [
            'student_name' => 'P. Sai Krishna',
            'roll_number' => '22SL1A0501',
            'college_name' => 'Sri Lakshmi Institute of Technology',
            'department' => 'Computer Science and Engineering',
            'university_name' => 'JNTU',
            'academic_year' => '2025-2026',
            'project_title' => 'AI Automated Timetable Scheduler',
            'project_domain' => 'Artificial Intelligence',
            'guide_name' => 'Dr. A. Madhava Rao',
            'guide_designation' => 'Associate Professor',
            'template_id' => $template->id,
            'project_abstract' => 'Constraint-based automated timetable scheduling for engineering departments.',
            'project_objectives' => "Eliminate faculty slot clashes\nOptimize lab room allocation",
            'technologies_used' => 'React, Laravel, PostgreSQL',
            'software_requirements' => 'PHP 8.3, Node 20, PostgreSQL',
            'hardware_requirements' => '8 GB RAM, 20 GB Disk',
            'project_description' => 'End-to-end academic scheduling platform.',
            'team_members' => [
                ['member_name' => 'P. Sai Krishna', 'roll_number' => '22SL1A0501', 'role_in_team' => 'Lead'],
            ],
        ]);
        $createRes->assertStatus(201);
        $projectId = $createRes->json('data.id');

        // 2. Generate 21-Chapter Document
        $genRes = $this->withToken($studentToken)->postJson("/api/projects/{$projectId}/generate-document", [
            'template_id' => $template->id,
        ]);
        $genRes->assertStatus(201);
        $docId = $genRes->json('data.id');
        $chapters = $genRes->json('data.chapters');
        $this->assertCount(21, $chapters);

        // 3. Edit & Auto-Save Chapter + Snapshot
        $firstChapterId = $chapters[8]['id']; // Chapter 1 – Introduction
        $editRes = $this->withToken($studentToken)->putJson("/api/documents/{$docId}/chapters/{$firstChapterId}", [
            'content_html' => '<h1>CHAPTER 1: INTRODUCTION</h1><p>Updated introduction paragraph for testing.</p>',
            'create_version' => true,
        ]);
        $editRes->assertStatus(200);
        $this->withToken($studentToken)->getJson("/api/documents/{$docId}/versions")->assertStatus(200)->assertJsonCount(1, 'data');

        // 4. Export DOCX & verify reuse when content is unchanged
        $docxRes = $this->withToken($studentToken)->postJson("/api/documents/{$docId}/export", ['format' => 'docx']);
        $docxRes->assertStatus(201)->assertJsonPath('reused', false);
        $docxId = $docxRes->json('data.id');
        $docxPath = $docxRes->json('data.storage_path');
        Storage::disk('local')->assertExists($docxPath);
        $this->assertStringStartsWith('PK', Storage::disk('local')->get($docxPath)); // Valid OOXML ZIP

        $docxReuseRes = $this->withToken($studentToken)->postJson("/api/documents/{$docId}/export", ['format' => 'docx']);
        $docxReuseRes->assertStatus(201)->assertJsonPath('reused', true)->assertJsonPath('data.id', $docxId);

        // 5. Export PDF
        $pdfRes = $this->withToken($studentToken)->postJson("/api/documents/{$docId}/export", ['format' => 'pdf']);
        $pdfRes->assertStatus(201);
        $pdfPath = $pdfRes->json('data.storage_path');
        Storage::disk('local')->assertExists($pdfPath);
        $this->assertStringStartsWith('%PDF-', Storage::disk('local')->get($pdfPath));

        // 6. Download Generated File
        $this->withToken($studentToken)->get("/api/generated-files/{$docxId}/download")->assertStatus(200);
    }

    public function test_staff_can_approve_project_and_admin_can_manage_chapters(): void
    {
        $staffToken = $this->loginAs('staff@slitsolutions.in', 'Staff@12345');
        $adminToken = $this->loginAs('admin@slitsolutions.in', 'Admin@12345');

        $submittedProject = Project::where('status', 'submitted')->firstOrFail();
        $this->withToken($staffToken)->postJson("/api/projects/{$submittedProject->id}/review", [
            'status' => 'approved',
            'remarks' => 'Approved in test suite.',
        ])->assertStatus(200)->assertJsonPath('data.status', 'approved');

        $template = DocumentationTemplate::where('is_default', true)->firstOrFail();
        $addRes = $this->withToken($adminToken)->postJson("/api/admin/templates/{$template->id}/chapters", [
            'title' => 'List of Abbreviations',
            'chapter_type' => 'front_matter',
        ]);
        $addRes->assertStatus(201);
        $newChapterId = $addRes->json('data.id');

        $this->withToken($adminToken)->putJson("/api/admin/chapters/{$newChapterId}", [
            'title' => 'List of Symbols & Abbreviations',
        ])->assertStatus(200)->assertJsonPath('data.title', 'List of Symbols & Abbreviations');

        $this->withToken($adminToken)->deleteJson("/api/admin/chapters/{$newChapterId}")->assertStatus(200);

        $this->withToken($adminToken)->getJson('/api/dashboard/admin')
            ->assertStatus(200)
            ->assertJsonStructure(['data' => ['stats', 'recent_activities', 'pending_queue']]);
    }
}
