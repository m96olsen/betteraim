<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Discipline extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'distance_m' => 'float',
        ];
    }

    public function stages(): HasMany
    {
        return $this->hasMany(DisciplineStage::class)->orderBy('ord');
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(Target::class);
    }

    public function totalShots(): int
    {
        return $this->stages
            ->reject(fn (DisciplineStage $s) => $s->is_practice)
            ->sum(fn (DisciplineStage $s) => $s->series_count * $s->shots_per_series);
    }
}
