<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Series extends Model
{
    use HasUuids;

    protected $table = 'series';

    protected $fillable = ['shooting_session_id', 'ord', 'stage_ord', 'time_limit_s', 'notes', 'confirmed_at'];

    protected function casts(): array
    {
        return [
            'confirmed_at' => 'datetime',
            'time_limit_s' => 'float',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ShootingSession::class, 'shooting_session_id');
    }

    public function shots(): HasMany
    {
        return $this->hasMany(Shot::class)->orderBy('ord');
    }
}
