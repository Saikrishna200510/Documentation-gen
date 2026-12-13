<?php

namespace App\Jobs;

use App\Models\GeneratedFile;
use App\Models\ProjectDocument;
use App\Services\DocxExporterService;
use App\Services\PdfExporterService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class ExportDocumentJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 120;

    public function __construct(
        public readonly int $generatedFileId,
        public readonly int $documentId,
        public readonly string $format
    ) {
    }

    public function handle(DocxExporterService $docxExporter, PdfExporterService $pdfExporter): void
    {
        $record = GeneratedFile::find($this->generatedFileId);
        $document = ProjectDocument::with(['project', 'chapters'])->find($this->documentId);
        if (!$record || !$document) {
            return;
        }

        $tempPath = $this->format === 'docx'
            ? $docxExporter->generate($document)
            : $pdfExporter->generate($document);

        $bytes = file_get_contents($tempPath);
        Storage::disk($record->storage_disk)->put($record->storage_path, $bytes, 'private');
        @unlink($tempPath);

        $record->update([
            'file_size' => strlen($bytes),
            'checksum' => hash('sha256', $bytes),
        ]);
    }
}
