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

    /**
     * Seriernas ordning i en session: ett element per serie, ord = 1, 2, 3 …
     *
     * @return array<int, array{ord:int, stage_ord:int, stage_name:string, series_in_stage:int, series_count:int, shots:int, time_limit_s:?float, is_practice:bool}>
     */
    public function plan(): array
    {
        $plan = [];
        $ord = 1;
        foreach ($this->stages as $stage) {
            for ($i = 1; $i <= $stage->series_count; $i++) {
                $plan[] = [
                    'ord' => $ord++,
                    'stage_ord' => $stage->ord,
                    'stage_name' => $stage->name,
                    'series_in_stage' => $i,
                    'series_count' => $stage->series_count,
                    'shots' => $stage->shots_per_series,
                    'time_limit_s' => $stage->time_limit_s,
                    'is_practice' => $stage->is_practice,
                ];
            }
        }

        return $plan;
    }

    public function maxScore(): int
    {
        $top = (int) collect($this->target->rings)->max('score');

        return $this->totalShots() * $top;
    }

    public function totalShots(): int
    {
        return $this->stages
            ->reject(fn (DisciplineStage $s) => $s->is_practice)
            ->sum(fn (DisciplineStage $s) => $s->series_count * $s->shots_per_series);
    }
}
