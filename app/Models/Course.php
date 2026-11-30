<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'session_count'])]
class Course extends Model
{
    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'course_teacher',
            'course_id',
            'teacher_id'
        );
    }

    public function dispenseRequests(): HasMany
    {
        return $this->hasMany(DispenseRequest::class);
    }

    public function sections(): BelongsToMany
    {
        return $this->belongsToMany(
            Section::class,
            'course_sections',
            'course_id',
            'section_id'
        )->withTimestamps();
    }
}


