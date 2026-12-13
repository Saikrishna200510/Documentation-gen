<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentationChapter extends Model
{
    protected $fillable = [
        'template_id',
        'chapter_number',
        'title',
        'slug',
        'chapter_type',
        'default_content_html',
        'instructions',
        'sort_order',
        'is_required',
        'is_active',
    ];

    protected $casts = [
        'is_required' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(DocumentationTemplate::class, 'template_id');
    }
}
