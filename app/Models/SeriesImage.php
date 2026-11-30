<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Urklippt, uppriktat foto av tavlan. Tillfälligt (docs/beslut.md #2): raderas efter 30 dagar.
 */
class SeriesImage extends Model
{
    use HasUuids;

    public const DAYS = 30;

    protected $fillable = ['series_id', 'storage_path', 'transform', 'expires_at', 'share_for_training'];

    protected function casts(): array
    {
        return [
            'transform' => 'array',
            'expires_at' => 'datetime',
            'share_for_training' => 'boolean',
        ];
    }

    public function series(): BelongsTo
    {
        return $this->belongsTo(Series::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('expires_at', '>', now());
    }
}
