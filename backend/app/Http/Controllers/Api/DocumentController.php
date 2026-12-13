<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DocumentationTemplate;
use App\Models\DocumentVersion;
use App\Models\GeneratedFile;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\ProjectDocumentChapter;
use App\Services\ActivityLogger;
use App\Services\DocxExporterService;
use App\Services\PdfExporterService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function __construct(
        private readonly DocxExporterService $docxExporter,
        private readonly PdfExporterService $pdfExporter
    ) {
    }

    public function generate(Request $request, Project $project): JsonResponse
    {
        $this->authorizeProjectAccess($request->user(), $project);

        $validated = $request->validate([
            'template_id' => ['nullable', 'integer', 'exists:documentation_templates,id'],
            'regenerate' => ['nullable', 'boolean'],
        ]);

        // If document already exists and regenerate is not forced, return existing document
        $existing = $project->latestDocument()->with('chapters')->first();
        if ($existing && empty($validated['regenerate'])) {
            return response()->json(['data' => $existing]);
        }

        $templateId = $validated['template_id'] ?? $project->template_id;
        $template = $templateId
            ? DocumentationTemplate::with('chapters')->find($templateId)
            : DocumentationTemplate::with('chapters')->where('is_default', true)->first();

        if (!$template) {
            return response()->json(['message' => 'No documentation template found.'], 422);
        }

        $project->load('members');

        $document = DB::transaction(function () use ($project, $template, $request) {
            $doc = ProjectDocument::create([
                'project_id' => $project->id,
                'template_id' => $template->id,
                'title' => $project->project_title,
                'header_text' => $project->project_title,
                'footer_text' => 'SL IT Solutions — ' . $project->department,
                'show_page_numbers' => true,
                'page_size' => $template->page_size ?: 'A4',
                'status' => 'generated',
                'current_version' => 1,
                'generated_at' => now(),
                'last_autosaved_at' => now(),
                'created_by' => $request->user()->id,
            ]);

            $now = now();
            $chapterRows = [];
            foreach ($template->chapters()->where('is_active', true)->orderBy('sort_order')->get() as $tplChapter) {
                $rendered = DatabaseSeeder::renderPlaceholders($tplChapter->default_content_html, $project);
                $chapterRows[] = [
                    'project_document_id' => $doc->id,
                    'template_chapter_id' => $tplChapter->id,
                    'chapter_number' => $tplChapter->chapter_number,
                    'title' => $tplChapter->title,
                    'chapter_type' => $tplChapter->chapter_type,
                    'content_html' => $rendered,
                    'sort_order' => $tplChapter->sort_order,
                    'word_count' => str_word_count(strip_tags($rendered)),
                    'last_edited_by' => $request->user()->id,
                    'last_autosaved_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            if (!empty($chapterRows)) {
                ProjectDocumentChapter::insert($chapterRows);
            }

            if ($project->status === 'draft') {
                $project->update(['status' => 'in_progress']);
            }

            return $doc;
        });

        ActivityLogger::log(
            $request->user()->id,
            'document.generated',
            "Generated 21-chapter documentation for '{$project->project_title}'.",
            'ProjectDocument',
            $document->id,
            [],
            $request
        );

        return response()->json(['data' => $document->load('chapters')], 201);
    }

    public function show(Request $request, ProjectDocument $document): JsonResponse
    {
        $document->load(['project', 'chapters']);
        $this->authorizeProjectAccess($request->user(), $document->project);

        return response()->json(['data' => $document]);
    }

    public function update(Request $request, ProjectDocument $document): JsonResponse
    {
        $document->load('project');
        $this->authorizeProjectAccess($request->user(), $document->project);

        $validated = $request->validate([
            'header_text' => ['nullable', 'string', 'max:255'],
            'footer_text' => ['nullable', 'string', 'max:255'],
            'show_page_numbers' => ['sometimes', 'boolean'],
        ]);

        $document->update($validated);

        return response()->json(['data' => $document->fresh()]);
    }

    public function updateChapter(Request $request, ProjectDocument $document, ProjectDocumentChapter $chapter): JsonResponse
    {
        $document->load('project');
        $this->authorizeProjectAccess($request->user(), $document->project);

        if ((int) $chapter->project_document_id !== (int) $document->id) {
            return response()->json(['message' => 'Chapter does not belong to this document.'], 404);
        }

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:200'],
            'content_html' => ['required', 'string'],
            'create_version' => ['sometimes', 'boolean'],
        ]);

        $wordCount = str_word_count(strip_tags($validated['content_html']));

        $chapter->update([
            'title' => $validated['title'] ?? $chapter->title,
            'content_html' => $validated['content_html'],
            'word_count' => $wordCount,
            'last_edited_by' => $request->user()->id,
            'last_autosaved_at' => now(),
        ]);

        $document->update([
            'status' => 'edited',
            'last_autosaved_at' => now(),
        ]);

        if (!empty($validated['create_version'])) {
            $nextVersion = ((int) $document->versions()->max('version_number')) + 1;
            $snapshot = $document->chapters()->get(['id', 'title', 'content_html', 'sort_order'])->toJson();
            DocumentVersion::create([
                'project_document_id' => $document->id,
                'version_number' => $nextVersion,
                'snapshot_json' => $snapshot,
                'change_summary' => 'Saved snapshot after editing ' . $chapter->title,
                'created_by' => $request->user()->id,
            ]);
            $document->update(['current_version' => $nextVersion]);
        }

        return response()->json(['data' => $chapter->fresh()]);
    }

    public function versions(Request $request, ProjectDocument $document): JsonResponse
    {
        $document->load('project');
        $this->authorizeProjectAccess($request->user(), $document->project);

        return response()->json(['data' => $document->versions()->with('creator:id,name')->get()]);
    }

    public function uploadImage(Request $request, ProjectDocument $document): JsonResponse
    {
        $document->load('project');
        $this->authorizeProjectAccess($request->user(), $document->project);

        $request->validate([
            'image' => ['required', 'image', 'mimes:png,jpg,jpeg,gif', 'max:5120'],
        ]);

        $file = $request->file('image');
        $filename = 'doc_' . $document->id . '_' . Str::random(16) . '.' . $file->getClientOriginalExtension();
        $dir = storage_path('app/private/document_images');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $file->move($dir, $filename);

        return response()->json([
            'data' => [
                'file_name' => $filename,
                'url' => '/api/documents/images/' . $filename,
            ],
        ], 201);
    }

    public function serveImage(string $filename): BinaryFileResponse
    {
        $safe = basename($filename);
        $path = storage_path('app/private/document_images/' . $safe);
        if (!file_exists($path)) {
            abort(404);
        }

        return response()->file($path);
    }

    public function export(Request $request, ProjectDocument $document): JsonResponse
    {
        $document->load('project');
        $this->authorizeProjectAccess($request->user(), $document->project);

        $validated = $request->validate([
            'format' => ['required', 'in:docx,pdf'],
        ]);

        $format = $validated['format'];
        $tempPath = $format === 'docx'
            ? $this->docxExporter->generate($document)
            : $this->pdfExporter->generate($document);

        $slugTitle = Str::slug($document->project->project_title) ?: 'project-report';
        $fileName = substr($slugTitle, 0, 60) . '-v' . $document->current_version . '.' . $format;
        $storageDisk = config('filesystems.default', 'local');
        $storagePath = 'generated_reports/' . $document->project_id . '/' . uniqid() . '_' . $fileName;

        $bytes = file_get_contents($tempPath);
        $size = strlen($bytes);
        $checksum = hash('sha256', $bytes);

        Storage::disk($storageDisk)->put($storagePath, $bytes, 'private');
        @unlink($tempPath);

        $mime = $format === 'docx'
            ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
            : 'application/pdf';

        $record = GeneratedFile::create([
            'project_id' => $document->project_id,
            'project_document_id' => $document->id,
            'file_type' => $format,
            'file_name' => $fileName,
            'storage_disk' => $storageDisk,
            'storage_path' => $storagePath,
            'file_size' => $size,
            'mime_type' => $mime,
            'checksum' => $checksum,
            'generated_by' => $request->user()->id,
        ]);

        ActivityLogger::log(
            $request->user()->id,
            "document.exported_{$format}",
            "Exported {$format} report '{$fileName}'.",
            'GeneratedFile',
            $record->id,
            [],
            $request
        );

        return response()->json(['data' => $record], 201);
    }

    public function downloadFile(Request $request, GeneratedFile $file): StreamedResponse|JsonResponse
    {
        $file->load('project');
        $this->authorizeProjectAccess($request->user(), $file->project);

        $disk = Storage::disk($file->storage_disk);
        if (!$disk->exists($file->storage_path)) {
            return response()->json(['message' => 'Generated file not found on storage.'], 404);
        }

        $file->increment('download_count');

        return $disk->download($file->storage_path, $file->file_name, [
            'Content-Type' => $file->mime_type ?: 'application/octet-stream',
        ]);
    }

    public function downloadsIndex(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = GeneratedFile::with(['project:id,project_title,student_name,roll_number', 'generator:id,name'])
            ->whereIn('file_type', ['docx', 'pdf']);

        if ($user->isStudent()) {
            $query->whereHas('project', fn ($q) => $q->where('user_id', $user->id));
        }

        if ($format = $request->query('file_type')) {
            $query->where('file_type', $format);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('file_name', 'like', "%{$search}%")
                    ->orWhereHas('project', fn ($pq) => $pq->where('project_title', 'like', "%{$search}%"));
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

    private function authorizeProjectAccess($user, Project $project): void
    {
        if ($user->isStudent() && (int) $project->user_id !== (int) $user->id) {
            abort(403, 'Students may only access their own project documents.');
        }
    }
}
