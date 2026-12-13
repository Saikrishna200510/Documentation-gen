<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Middleware\NeonAuthMiddleware;
use App\Models\ActivityLog;
use App\Models\College;
use App\Models\Department;
use App\Models\DocumentationChapter;
use App\Models\DocumentationTemplate;
use App\Models\ProjectCategory;
use App\Models\Role;
use App\Models\Staff;
use App\Models\Student;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\UserProfile;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function users(Request $request): JsonResponse
    {
        $query = User::with(['role', 'student', 'staff']);
        if ($role = $request->query('role')) {
            $query->whereHas('role', fn ($q) => $q->where('slug', $role));
        }
        if ($search = strtolower(trim((string) $request->query('search', '')))) {
            $like = "%{$search}%";
            $query->where(function ($q) use ($like) {
                $q->whereRaw('LOWER(name) LIKE ?', [$like])->orWhereRaw('LOWER(email) LIKE ?', [$like]);
            });
        }
        $perPage = min(max((int) $request->query('per_page', 12), 1), 50);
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

    public function storeUser(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:super_admin,staff,student'],
            'roll_number' => ['nullable', 'string', 'max:60'],
            'college_name' => ['nullable', 'string', 'max:255'],
            'department_name' => ['nullable', 'string', 'max:255'],
            'university_name' => ['nullable', 'string', 'max:255'],
            'academic_year' => ['nullable', 'string', 'max:30'],
            'employee_code' => ['nullable', 'string', 'max:60'],
            'designation' => ['nullable', 'string', 'max:120'],
        ]);

        $role = Role::where('slug', $validated['role'])->firstOrFail();

        $user = DB::transaction(function () use ($validated, $role) {
            $user = User::create([
                'role_id' => $role->id,
                'name' => $validated['name'],
                'email' => strtolower($validated['email']),
                'password' => Hash::make($validated['password']),
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            UserProfile::create(['user_id' => $user->id, 'organization' => 'SL IT Solutions']);

            if ($role->slug === 'student') {
                Student::create([
                    'user_id' => $user->id,
                    'roll_number' => $validated['roll_number'] ?: ('SL-' . $user->id . '-' . rand(100, 999)),
                    'college_name' => $validated['college_name'] ?: 'Sri Lakshmi Institute of Technology',
                    'department_name' => $validated['department_name'] ?: 'Computer Science and Engineering',
                    'university_name' => $validated['university_name'] ?: 'JNTU',
                    'academic_year' => $validated['academic_year'] ?: '2025-2026',
                ]);
            } elseif ($role->slug === 'staff') {
                Staff::create([
                    'user_id' => $user->id,
                    'employee_code' => $validated['employee_code'] ?: ('SL-STAFF-' . $user->id),
                    'designation' => $validated['designation'] ?: 'Documentation Reviewer',
                ]);
            }

            return $user;
        });

        ActivityLogger::log($request->user()->id, 'user.created', "Created {$role->slug} user {$user->email}.", 'User', $user->id, [], $request);

        return response()->json(['data' => $user->load(['role', 'student', 'staff'])], 201);
    }

    public function toggleUserActive(Request $request, User $user): JsonResponse
    {
        if ((int) $user->id === (int) $request->user()->id) {
            return response()->json(['message' => 'You cannot deactivate your own account.'], 422);
        }

        $user->update(['is_active' => !$user->is_active]);
        NeonAuthMiddleware::forgetUserCache($user);
        Cache::forget("auth_me_profile_{$user->id}");
        DashboardController::invalidateDashboardCaches($user->id);
        ActivityLogger::log(
            $request->user()->id,
            'user.status_changed',
            ($user->is_active ? 'Activated' : 'Deactivated') . " user {$user->email}.",
            'User',
            $user->id,
            [],
            $request
        );

        return response()->json(['data' => $user->fresh()->load(['role', 'student', 'staff'])]);
    }

    // Categories
    public function categories(): JsonResponse
    {
        return response()->json(['data' => ProjectCategory::withCount('projects')->orderBy('name')->get()]);
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
        ]);

        $cat = ProjectCategory::create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']) . '-' . rand(10, 99),
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);
        Cache::forget('projects_metadata_v1');

        return response()->json(['data' => $cat], 201);
    }

    public function deleteCategory(ProjectCategory $category): JsonResponse
    {
        $category->delete();
        Cache::forget('projects_metadata_v1');

        return response()->json(['message' => 'Category removed.']);
    }

    // Templates & Chapters (Add, Remove, Rename, Reorder)
    public function templates(): JsonResponse
    {
        $templates = Cache::remember('admin_templates_v1', 120, function () {
            return DocumentationTemplate::with([
                'chapters' => fn ($q) => $q->select(['id', 'template_id', 'chapter_number', 'title', 'chapter_type', 'sort_order', 'is_active'])->orderBy('sort_order'),
            ])
                ->select(['id', 'name', 'slug', 'university_format', 'is_default', 'is_active'])
                ->orderByDesc('is_default')
                ->orderBy('name')
                ->get()
                ->toArray();
        });

        return response()->json(['data' => $templates]);
    }

    public function storeTemplate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'university_format' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'header_text' => ['nullable', 'string', 'max:255'],
            'footer_text' => ['nullable', 'string', 'max:255'],
        ]);

        $tpl = DB::transaction(function () use ($validated, $request) {
            $tpl = DocumentationTemplate::create([
                ...$validated,
                'slug' => Str::slug($validated['name']) . '-' . time(),
                'footer_text' => $validated['footer_text'] ?? 'SL IT Solutions — Final Year Project Report',
                'created_by' => $request->user()->id,
            ]);

            $now = now();
            $rows = [];
            foreach (\Database\Seeders\DatabaseSeeder::predefinedChaptersDefinition() as $idx => $ch) {
                $rows[] = [
                    'template_id' => $tpl->id,
                    'chapter_number' => $idx + 1,
                    'title' => $ch['title'],
                    'slug' => Str::slug($ch['title']),
                    'chapter_type' => $ch['type'],
                    'default_content_html' => $ch['html'],
                    'instructions' => $ch['instructions'],
                    'sort_order' => $idx + 1,
                    'is_required' => true,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            DocumentationChapter::insert($rows);

            return $tpl;
        });

        Cache::forget('admin_templates_v1');
        Cache::forget('projects_metadata_v1');

        return response()->json(['data' => $tpl->load('chapters')], 201);
    }

    public function addChapter(Request $request, DocumentationTemplate $template): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'chapter_type' => ['required', 'in:front_matter,chapter,back_matter'],
            'default_content_html' => ['nullable', 'string'],
            'instructions' => ['nullable', 'string'],
        ]);

        $maxOrder = (int) $template->chapters()->max('sort_order');
        $ch = DocumentationChapter::create([
            'template_id' => $template->id,
            'chapter_number' => $maxOrder + 1,
            'title' => $validated['title'],
            'slug' => Str::slug($validated['title']),
            'chapter_type' => $validated['chapter_type'],
            'default_content_html' => !empty($validated['default_content_html'])
                ? $validated['default_content_html']
                : ('<h1>' . e(strtoupper($validated['title'])) . '</h1><p>Enter content here.</p>'),
            'instructions' => $validated['instructions'] ?? null,
            'sort_order' => $maxOrder + 1,
        ]);

        Cache::forget('admin_templates_v1');

        return response()->json(['data' => $ch], 201);
    }

    public function updateChapter(Request $request, DocumentationChapter $chapter): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'chapter_type' => ['sometimes', 'in:front_matter,chapter,back_matter'],
            'default_content_html' => ['nullable', 'string'],
        ]);

        $chapter->update([
            ...$validated,
            'slug' => Str::slug($validated['title']),
        ]);
        Cache::forget('admin_templates_v1');

        return response()->json(['data' => $chapter->fresh()]);
    }

    public function deleteChapter(DocumentationChapter $chapter): JsonResponse
    {
        $templateId = $chapter->template_id;
        $chapter->delete();

        $remaining = DocumentationChapter::where('template_id', $templateId)->orderBy('sort_order')->get();
        foreach ($remaining as $idx => $item) {
            $item->update(['sort_order' => $idx + 1, 'chapter_number' => $idx + 1]);
        }
        Cache::forget('admin_templates_v1');

        return response()->json(['message' => 'Chapter deleted and sequence re-indexed.']);
    }

    public function reorderChapters(Request $request, DocumentationTemplate $template): JsonResponse
    {
        $validated = $request->validate([
            'chapter_ids' => ['required', 'array', 'min:1'],
            'chapter_ids.*' => ['integer'],
        ]);

        DB::transaction(function () use ($validated, $template) {
            foreach ($validated['chapter_ids'] as $idx => $chapId) {
                DocumentationChapter::where('template_id', $template->id)
                    ->where('id', $chapId)
                    ->update(['sort_order' => $idx + 1, 'chapter_number' => $idx + 1]);
            }
        });
        Cache::forget('admin_templates_v1');

        return response()->json(['data' => $template->chapters()->get()]);
    }

    // Colleges & Departments
    public function colleges(): JsonResponse
    {
        return response()->json(['data' => College::with('departments')->orderBy('name')->get()]);
    }

    public function storeCollege(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:40', 'unique:colleges,code'],
            'university_name' => ['required', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
        ]);

        $college = College::create($validated);

        return response()->json(['data' => $college], 201);
    }

    public function storeDepartment(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'college_id' => ['nullable', 'integer', 'exists:colleges,id'],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:40'],
            'hod_name' => ['nullable', 'string', 'max:255'],
        ]);

        $dept = Department::create($validated);

        return response()->json(['data' => $dept], 201);
    }

    // Activity Logs
    public function activityLogs(Request $request): JsonResponse
    {
        $query = ActivityLog::with('user:id,name,email')
            ->select(['id', 'user_id', 'action', 'entity_type', 'description', 'ip_address', 'created_at']);
        if ($search = strtolower(trim((string) $request->query('search', '')))) {
            $like = "%{$search}%";
            $query->where(function ($q) use ($like) {
                $q->whereRaw('LOWER(action) LIKE ?', [$like])->orWhereRaw('LOWER(description) LIKE ?', [$like]);
            });
        }
        $perPage = min(max((int) $request->query('per_page', 15), 1), 50);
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

    // System Settings & Pricing
    public function settings(): JsonResponse
    {
        return response()->json(['data' => SystemSetting::orderBy('setting_group')->orderBy('setting_key')->get()]);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*.setting_key' => ['required', 'string', 'max:120'],
            'settings.*.setting_value' => ['nullable', 'string'],
        ]);

        foreach ($validated['settings'] as $item) {
            SystemSetting::updateOrCreate(
                ['setting_key' => $item['setting_key']],
                ['setting_value' => $item['setting_value'], 'updated_by' => $request->user()->id]
            );
        }

        Cache::forget('public_settings_v1');

        ActivityLogger::log($request->user()->id, 'settings.updated', 'Updated SL IT Solutions system settings.', 'SystemSetting', null, [], $request);

        return response()->json(['data' => SystemSetting::orderBy('setting_group')->get()]);
    }
}
