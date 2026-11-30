<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShootingSession extends Model
{
    use HasUuids;

    protected $fillable = ['user_id', 'discipline_id', 'kind', 'started_at', 'location', 'caliber_mm', 'notes'];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'caliber_mm' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function discipline(): BelongsTo
    {
        return $this->belongsTo(Discipline::class);
    }

    public function series(): HasMany
    {
        return $this->hasMany(Series::class)->orderBy('ord');
    }

    /** Totalpoäng utan provserier. */
    public function total(): int
    {
        $practice = collect($this->discipline->plan())->where('is_practice', true)->pluck('ord')->all();

        return (int) $this->series
            ->reject(fn (Series $s) => in_array($s->ord, $practice, true))
            ->sum(fn (Series $s) => $s->shots->sum('score'));
    }

    public function countedShots(): int
    {
        $practice = collect($this->discipline->plan())->where('is_practice', true)->pluck('ord')->all();

        return (int) $this->series
            ->reject(fn (Series $s) => in_array($s->ord, $practice, true))
            ->sum(fn (Series $s) => $s->shots->count());
    }

    public function kindLabel(): string
    {
        return $this->kind === 'competition' ? 'Tävling' : 'Träning';
    }
}
