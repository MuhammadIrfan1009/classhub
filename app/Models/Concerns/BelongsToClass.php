<?php

namespace App\Models\Concerns;

use App\Models\Classroom;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToClass
{
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'class_id');
    }

    public function scopeForClass(Builder $query, Classroom|int $classroom): Builder
    {
        $classId = $classroom instanceof Classroom ? $classroom->getKey() : $classroom;

        return $query->where($this->qualifyColumn('class_id'), $classId);
    }
}
