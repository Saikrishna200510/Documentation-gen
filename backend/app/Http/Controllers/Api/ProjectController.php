<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Approval;
use App\Models\DocumentationTemplate;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\ProjectMember;
use App\Models\Staff;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProjectController extends Controller
{
    public function metadata(): JsonResponse
    {
        return response()->json([
            'data' => [
                'categories' => ProjectCategory::where('is_active', true)->orderBy('name')->get(),
                'templates' => DocumentationTemplate::where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get(),
                'staff' => Staff::with('user:id,name,email')->orderBy('employee_code')->get(),
            ],
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Project::with(['latestDocument:id,project_id,title,status,current_version', 'category:id,name', 'template:id,name']);

        // Students MUST only access their own projects
        if ($user->isStudent()) {
            $query->where('user_id', $user->id);
        } elseif ($user->isStaff() && $user->staff) {
            $staffId = $user->staff->id;
            $query->where(function ($q) use ($staffId) {
                $q->where('assigned_staff_id', $staffId)->orWhereNull('assigned_staff_id');
            });
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('project_title', 'like', "%{$search}%")
                    ->orWhere('student_name', 'like', "%{$search}%")
                    ->orWhere('roll_number', 'like', "%{$search}%")
                    ->orWhere('department', 'like', "%{$search}%");
            });
        }

        if ($status = trim((string) $request->query('status', ''))) {
            $query->where('status', $status);
        }

        if ($categoryId = $request->query('category_id')) {
            $query->where('category_id', (int) $categoryId);
        }

        $perPage = min(max((int) $request->query('per_page', 10), 1), 50);
        $paginated = $query->latest()->paginate($perPage);

        return response()->json([
            'data' => $paginated->items(),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateProject($request);
        $user = $request->user();

        $project = DB::transaction(function () use ($validated, $user) {
            $members = $validated['team_members'] ?? [];
            unset($validated['team_members']);

            $project = Project::create([
                ...$validated,
                'user_id' => $user->id,
                'student_id' => $user->student?->id,
                'status' => 'draft',
            ]);

            $now = now();
            $memberRows = [];
            foreach ($members as $idx => $m) {
                if (!empty($m['member_name'])) {
                    $memberRows[] = [
                        'project_id' => $project->id,
                        'member_name' => $m['member_name'],
                        'roll_number' => $m['roll_number'] ?? null,
                        'role_in_team' => $m['role_in_team'] ?? 'Team Member',
                        'email' => $m['email'] ?? null,
                        'sort_order' => $idx + 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
            if (!empty($memberRows)) {
                ProjectMember::insert($memberRows);
            }

            return $project;
        });

        ActivityLogger::log(
            $user->id,
            'project.created',
            "Created project '{$project->project_title}'.",
            'Project',
            $project->id,
            [],
            $request
        );

        return response()->json([
            'data' => $project->load(['members', 'latestDocument']),
        ], 201);
    }

    public function show(Request $request, Project $project): JsonResponse
    {
        $this->authorizeProjectAccess($request->user(), $project);

        return response()->json([
            'data' => $project->load(['members', 'latestDocument', 'approvals.reviewer:id,name', 'category', 'template']),
        ]);
    }

    public function update(Request $request, Project $project): JsonResponse
    {
        $this->authorizeProjectAccess($request->user(), $project);
        $validated = $this->validateProject($request);

        DB::transaction(function () use ($project, $validated, $request) {
            $members = $validated['team_members'] ?? null;
            unset($validated['team_members']);

            if (!$request->user()->isAdmin() && !$request->user()->isStaff()) {
                unset($validated['assigned_staff_id']);
            }

            $project->update($validated);

            if (is_array($members)) {
                $project->members()->delete();
                foreach ($members as $idx => $m) {
                    if (!empty($m['member_name'])) {
                        ProjectMember::create([
                            'project_id' => $project->id,
                            'member_name' => $m['member_name'],
                            'roll_number' => $m['roll_number'] ?? null,
                            'role_in_team' => $m['role_in_team'] ?? 'Team Member',
                            'email' => $m['email'] ?? null,
                            'sort_order' => $idx + 1,
                        ]);
                    }
                }
            }
        });

        ActivityLogger::log(
            $request->user()->id,
            'project.updated',
            "Updated project '{$project->project_title}'.",
            'Project',
            $project->id,
            [],
            $request
        );

        return response()->json([
            'data' => $project->fresh()->load(['members', 'latestDocument']),
        ]);
    }

    public function destroy(Request $request, Project $project): JsonResponse
    {
        $this->authorizeProjectAccess($request->user(), $project);
        $title = $project->project_title;
        $id = $project->id;
        $project->delete();

        ActivityLogger::log($request->user()->id, 'project.deleted', "Deleted project '{$title}'.", 'Project', $id, [], $request);

        return response()->json(['message' => 'Project deleted.']);
    }

    public function submit(Request $request, Project $project): JsonResponse
    {
        $this->authorizeProjectAccess($request->user(), $project);

        $project->update([
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        Approval::create([
            'project_id' => $project->id,
            'project_document_id' => $project->latestDocument?->id,
            'status' => 'pending',
            'remarks' => 'Submitted by student for documentation review.',
        ]);

        ActivityLogger::log($request->user()->id, 'project.submitted', "Submitted '{$project->project_title}' for review.", 'Project', $project->id, [], $request);

        return response()->json(['data' => $project->fresh()]);
    }

    public function review(Request $request, Project $project): JsonResponse
    {
        $user = $request->user();
        if (!$user->isAdmin() && !$user->isStaff()) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:approved,revision_requested,rejected'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ]);

        $project->update([
            'status' => $validated['status'],
            'approved_at' => $validated['status'] === 'approved' ? now() : null,
        ]);

        if ($project->latestDocument) {
            $project->latestDocument->update([
                'status' => $validated['status'] === 'approved' ? 'approved' : 'edited',
            ]);
        }

        Approval::create([
            'project_id' => $project->id,
            'project_document_id' => $project->latestDocument?->id,
            'reviewer_id' => $user->id,
            'status' => $validated['status'],
            'remarks' => $validated['remarks'] ?? null,
            'reviewed_at' => now(),
        ]);

        ActivityLogger::log(
            $user->id,
            'project.reviewed',
            "Marked project '{$project->project_title}' as {$validated['status']}.",
            'Project',
            $project->id,
            ['remarks' => $validated['remarks'] ?? null],
            $request
        );

        return response()->json(['data' => $project->fresh()->load('approvals')]);
    }

    private function validateProject(Request $request): array
    {
        return $request->validate([
            'student_name' => ['required', 'string', 'max:255'],
            'roll_number' => ['required', 'string', 'max:60'],
            'college_name' => ['required', 'string', 'max:255'],
            'department' => ['required', 'string', 'max:255'],
            'university_name' => ['required', 'string', 'max:255'],
            'academic_year' => ['required', 'string', 'max:30'],
            'project_title' => ['required', 'string', 'max:255'],
            'project_domain' => ['required', 'string', 'max:150'],
            'guide_name' => ['required', 'string', 'max:255'],
            'guide_designation' => ['required', 'string', 'max:150'],
            'category_id' => ['nullable', 'integer', 'exists:project_categories,id'],
            'template_id' => ['nullable', 'integer', 'exists:documentation_templates,id'],
            'assigned_staff_id' => ['nullable', 'integer', 'exists:staff,id'],
            'project_abstract' => ['required', 'string'],
            'project_objectives' => ['required', 'string'],
            'technologies_used' => ['required', 'string'],
            'software_requirements' => ['required', 'string'],
            'hardware_requirements' => ['required', 'string'],
            'project_description' => ['required', 'string'],
            'team_members' => ['nullable', 'array'],
            'team_members.*.member_name' => ['nullable', 'string', 'max:255'],
            'team_members.*.roll_number' => ['nullable', 'string', 'max:60'],
            'team_members.*.role_in_team' => ['nullable', 'string', 'max:100'],
            'team_members.*.email' => ['nullable', 'email', 'max:150'],
        ]);
    }

    private function authorizeProjectAccess($user, Project $project): void
    {
        if ($user->isStudent() && (int) $project->user_id !== (int) $user->id) {
            abort(403, 'Students may only access their own projects.');
        }
    }
}
