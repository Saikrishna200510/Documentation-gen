<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Approval;
use App\Models\GeneratedFile;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function adminSummary(): JsonResponse
    {
        $totalStudents = Student::count();
        $totalProjects = Project::count();
        $totalGeneratedDocuments = ProjectDocument::count() + GeneratedFile::whereIn('file_type', ['docx', 'pdf'])->count();
        $pendingApprovals = Project::whereIn('status', ['submitted', 'under_review'])->count();
        $completedProjects = Project::whereIn('status', ['approved', 'completed'])->count();

        $statusBreakdown = Project::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        $departmentBreakdown = Project::selectRaw('department, COUNT(*) as count')
            ->groupBy('department')
            ->orderByDesc('count')
            ->limit(6)
            ->get();

        $recentActivities = ActivityLog::with('user:id,name,email')
            ->latest()
            ->limit(10)
            ->get();

        $pendingQueue = Project::with(['latestDocument', 'category:id,name'])
            ->whereIn('status', ['submitted', 'under_review'])
            ->latest()
            ->limit(8)
            ->get();

        return response()->json([
            'data' => [
                'stats' => [
                    'total_students' => $totalStudents,
                    'total_projects' => $totalProjects,
                    'total_generated_documents' => $totalGeneratedDocuments,
                    'pending_approvals' => $pendingApprovals,
                    'completed_projects' => $completedProjects,
                ],
                'status_breakdown' => $statusBreakdown,
                'department_breakdown' => $departmentBreakdown,
                'recent_activities' => $recentActivities,
                'pending_queue' => $pendingQueue,
            ],
        ]);
    }

    public function staffSummary(Request $request): JsonResponse
    {
        $user = $request->user();
        $staffId = $user->staff?->id;

        $baseQuery = Project::query();
        if ($staffId) {
            $baseQuery->where(function ($q) use ($staffId) {
                $q->where('assigned_staff_id', $staffId)->orWhereNull('assigned_staff_id');
            });
        }

        $assignedCount = (clone $baseQuery)->count();
        $pendingReviews = (clone $baseQuery)->whereIn('status', ['submitted', 'under_review'])->count();
        $approvedByMe = Approval::where('reviewer_id', $user->id)->where('status', 'approved')->count();

        $projects = (clone $baseQuery)
            ->with(['latestDocument', 'category:id,name'])
            ->latest()
            ->limit(10)
            ->get();

        return response()->json([
            'data' => [
                'stats' => [
                    'assigned_projects' => $assignedCount,
                    'pending_reviews' => $pendingReviews,
                    'approved_count' => $approvedByMe,
                ],
                'projects' => $projects,
            ],
        ]);
    }

    public function studentSummary(Request $request): JsonResponse
    {
        $user = $request->user();

        $projects = Project::with(['latestDocument', 'category:id,name', 'approvals' => fn ($q) => $q->latest()->limit(1)])
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $downloads = GeneratedFile::with('project:id,project_title')
            ->whereHas('project', fn ($q) => $q->where('user_id', $user->id))
            ->whereIn('file_type', ['docx', 'pdf'])
            ->latest()
            ->limit(8)
            ->get();

        return response()->json([
            'data' => [
                'stats' => [
                    'total_projects' => $projects->count(),
                    'generated_documents' => $projects->filter(fn ($p) => $p->latestDocument !== null)->count(),
                    'approved_projects' => $projects->whereIn('status', ['approved', 'completed'])->count(),
                    'total_downloads' => $downloads->count(),
                ],
                'projects' => $projects,
                'recent_downloads' => $downloads,
            ],
        ]);
    }
}
