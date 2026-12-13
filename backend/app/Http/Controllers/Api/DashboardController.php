<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Approval;
use App\Models\GeneratedFile;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public static function invalidateDashboardCaches(?int $userId = null): void
    {
        Cache::forget('dashboard_admin_v1');
        if ($userId) {
            Cache::forget("dashboard_student_{$userId}");
            Cache::forget("dashboard_staff_{$userId}");
        }
    }

    public function adminSummary(): JsonResponse
    {
        $payload = Cache::remember('dashboard_admin_v1', 30, function () {
            // Single aggregated query for scalar entity counts
            $counts = DB::selectOne(
                'SELECT
                    (SELECT COUNT(*) FROM students) AS total_students,
                    (SELECT COUNT(*) FROM project_documents) AS total_docs,
                    (SELECT COUNT(*) FROM generated_files WHERE file_type IN (?, ?)) AS total_files',
                ['docx', 'pdf']
            );

            // Single GROUP BY query for total projects, status breakdown, pending & completed
            $statusBreakdown = Project::selectRaw('status, COUNT(*) as count')
                ->groupBy('status')
                ->pluck('count', 'status');

            $totalProjects = (int) $statusBreakdown->sum();
            $pendingApprovals = (int) (($statusBreakdown['submitted'] ?? 0) + ($statusBreakdown['under_review'] ?? 0));
            $completedProjects = (int) (($statusBreakdown['approved'] ?? 0) + ($statusBreakdown['completed'] ?? 0));

            $departmentBreakdown = Project::selectRaw('department, COUNT(*) as count')
                ->groupBy('department')
                ->orderByDesc('count')
                ->limit(6)
                ->get();

            $recentActivities = ActivityLog::with('user:id,name,email')
                ->select(['id', 'user_id', 'action', 'description', 'created_at'])
                ->latest()
                ->limit(10)
                ->get();

            $pendingQueue = Project::with(['latestDocument:id,project_id,title,status', 'category:id,name'])
                ->select(['id', 'category_id', 'project_title', 'student_name', 'roll_number', 'department', 'status', 'created_at'])
                ->whereIn('status', ['submitted', 'under_review'])
                ->latest()
                ->limit(8)
                ->get();

            return [
                'stats' => [
                    'total_students' => (int) ($counts->total_students ?? 0),
                    'total_projects' => $totalProjects,
                    'total_generated_documents' => (int) (($counts->total_docs ?? 0) + ($counts->total_files ?? 0)),
                    'pending_approvals' => $pendingApprovals,
                    'completed_projects' => $completedProjects,
                ],
                'status_breakdown' => $statusBreakdown->toArray(),
                'department_breakdown' => $departmentBreakdown->toArray(),
                'recent_activities' => $recentActivities->toArray(),
                'pending_queue' => $pendingQueue->toArray(),
            ];
        });

        return response()->json(['data' => $payload]);
    }

    public function staffSummary(Request $request): JsonResponse
    {
        $user = $request->user();
        $staffId = $user->staff?->id;

        $payload = Cache::remember("dashboard_staff_{$user->id}", 20, function () use ($user, $staffId) {
            $baseQuery = Project::query();
            if ($staffId) {
                $baseQuery->where(function ($q) use ($staffId) {
                    $q->where('assigned_staff_id', $staffId)->orWhereNull('assigned_staff_id');
                });
            }

            $statusCounts = (clone $baseQuery)
                ->selectRaw('status, COUNT(*) as count')
                ->groupBy('status')
                ->pluck('count', 'status');

            $assignedCount = (int) $statusCounts->sum();
            $pendingReviews = (int) (($statusCounts['submitted'] ?? 0) + ($statusCounts['under_review'] ?? 0));
            $approvedByMe = Approval::where('reviewer_id', $user->id)->where('status', 'approved')->count();

            $projects = (clone $baseQuery)
                ->with(['latestDocument:id,project_id,title,status', 'category:id,name'])
                ->select(['id', 'category_id', 'project_title', 'student_name', 'roll_number', 'status', 'created_at'])
                ->latest()
                ->limit(10)
                ->get();

            return [
                'stats' => [
                    'assigned_projects' => $assignedCount,
                    'pending_reviews' => $pendingReviews,
                    'approved_count' => $approvedByMe,
                ],
                'projects' => $projects->toArray(),
            ];
        });

        return response()->json(['data' => $payload]);
    }

    public function studentSummary(Request $request): JsonResponse
    {
        $user = $request->user();

        $payload = Cache::remember("dashboard_student_{$user->id}", 20, function () use ($user) {
            $projects = Project::with([
                'latestDocument:id,project_id,title,status',
                'category:id,name',
                'approvals' => fn ($q) => $q->select(['id', 'project_id', 'status', 'remarks', 'created_at'])->latest()->limit(1),
            ])
                ->select(['id', 'user_id', 'category_id', 'project_title', 'project_domain', 'status', 'created_at'])
                ->where('user_id', $user->id)
                ->latest()
                ->get();

            $downloads = GeneratedFile::with('project:id,project_title')
                ->select(['id', 'project_id', 'file_type', 'file_name', 'file_size', 'created_at'])
                ->whereHas('project', fn ($q) => $q->where('user_id', $user->id))
                ->whereIn('file_type', ['docx', 'pdf'])
                ->latest()
                ->limit(8)
                ->get();

            return [
                'stats' => [
                    'total_projects' => $projects->count(),
                    'generated_documents' => $projects->filter(fn ($p) => $p->latestDocument !== null)->count(),
                    'approved_projects' => $projects->whereIn('status', ['approved', 'completed'])->count(),
                    'total_downloads' => $downloads->count(),
                ],
                'projects' => $projects->toArray(),
                'recent_downloads' => $downloads->toArray(),
            ];
        });

        return response()->json(['data' => $payload]);
    }
}
