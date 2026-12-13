<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectDocumentChapter extends Model
{
    protected $fillable = [
        'project_document_id',
        'template_chapter_id',
        'chapter_number',
        'title',
        'chapter_type',
        'content_html',
        'sort_order',
        'word_count',
        'last_edited_by',
        'last_autosaved_at',
    ];

    protected $casts = [
        'last_autosaved_at' => 'datetime',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(ProjectDocument::class, 'project_document_id');
    }
}
