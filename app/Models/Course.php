<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['section_id', 'name', 'session_count'])]
class Course extends Model
{


    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    public function dispenseRequests(): HasMany
    {
        return $this->hasMany(DispenseRequest::class);
    }

    public function sections()
    {
        return $this->belongsToMany(Section::class)
            ->withTimestamps();
    }
}
