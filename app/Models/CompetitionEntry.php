<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompetitionEntry extends Model
{
    use HasUuids;

    protected $fillable = ['competition_id', 'user_id', 'name', 'club', 'weapon_group', 'class', 'lane'];

    public function competition(): BelongsTo { return $this->belongsTo(Competition::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function classLabel(): string
    {
        return Competition::classLabel($this->weapon_group, $this->class);
    }
}
