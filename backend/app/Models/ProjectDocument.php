<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectDocument extends Model
{
    protected $fillable = [
        'project_id',
        'template_id',
        'title',
        'header_text',
        'footer_text',
        'show_page_numbers',
        'page_size',
        'status',
        'current_version',
        'last_autosaved_at',
        'generated_at',
        'created_by',
    ];

    protected $casts = [
        'show_page_numbers' => 'boolean',
        'last_autosaved_at' => 'datetime',
        'generated_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(DocumentationTemplate::class, 'template_id');
    }

    public function chapters(): HasMany
    {
        return $this->hasMany(ProjectDocumentChapter::class)->orderBy('sort_order');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class)->orderByDesc('version_number');
    }

    public function generatedFiles(): HasMany
    {
        return $this->hasMany(GeneratedFile::class)->latest();
    }
}
