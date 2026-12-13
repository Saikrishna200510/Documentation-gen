<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    protected $fillable = ['college_id', 'name', 'code', 'hod_name', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function college(): BelongsTo
    {
        return $this->belongsTo(College::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function staffMembers(): HasMany
    {
        return $this->hasMany(Staff::class);
    }
}
