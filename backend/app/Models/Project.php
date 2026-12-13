<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Project extends Model
{
    protected $fillable = [
        'student_id',
        'user_id',
        'assigned_staff_id',
        'category_id',
        'template_id',
        'student_name',
        'roll_number',
        'college_name',
        'department',
        'university_name',
        'academic_year',
        'project_title',
        'project_domain',
        'guide_name',
        'guide_designation',
        'project_abstract',
        'project_objectives',
        'technologies_used',
        'software_requirements',
        'hardware_requirements',
        'project_description',
        'status',
        'submitted_at',
        'approved_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function assignedStaff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'assigned_staff_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProjectCategory::class, 'category_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(DocumentationTemplate::class, 'template_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(ProjectMember::class)->orderBy('sort_order');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ProjectDocument::class);
    }

    public function latestDocument(): HasOne
    {
        return $this->hasOne(ProjectDocument::class)->latestOfMany();
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(Approval::class)->latest();
    }

    public function generatedFiles(): HasMany
    {
        return $this->hasMany(GeneratedFile::class)->latest();
    }
}
