<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisciplineStage extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'time_limit_s' => 'float',
            'is_practice' => 'boolean',
            'time_per_shot' => 'boolean',
        ];
    }

    public function discipline(): BelongsTo
    {
        return $this->belongsTo(Discipline::class);
    }
}
