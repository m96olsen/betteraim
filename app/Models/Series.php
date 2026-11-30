<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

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

    public function images(): HasMany
    {
        return $this->hasMany(SeriesImage::class);
    }

    /** Gällande foto (inte utgånget), om det finns */
    public function image(): HasOne
    {
        return $this->hasOne(SeriesImage::class)->where('expires_at', '>', now())->latest();
    }

    public function shots(): HasMany
    {
        return $this->hasMany(Shot::class)->orderBy('ord');
    }
}
