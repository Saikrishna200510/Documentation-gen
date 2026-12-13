<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentationTemplate extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'university_format',
        'font_family',
        'body_font_size',
        'heading_font_size',
        'line_spacing',
        'page_size',
        'margin_top_mm',
        'margin_bottom_mm',
        'margin_left_mm',
        'margin_right_mm',
        'header_text',
        'footer_text',
        'is_default',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'is_active' => 'boolean',
        'line_spacing' => 'float',
    ];

    public function chapters(): HasMany
    {
        return $this->hasMany(DocumentationChapter::class, 'template_id')->orderBy('sort_order');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
