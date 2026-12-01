<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Competition extends Model
{
    use HasUuids;

    protected $fillable = ['organizer_id', 'name', 'discipline_id', 'date', 'location', 'lanes', 'use_classes', 'join_code', 'status'];

    protected function casts(): array
    {
        return ['date' => 'date', 'use_classes' => 'boolean', 'lanes' => 'integer'];
    }

    public static function newJoinCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // inga lättförväxlade tecken
        do {
            $code = '';
            for ($i = 0; $i < 6; $i++) $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        } while (static::where('join_code', $code)->exists());

        return $code;
    }

    public function organizer(): BelongsTo { return $this->belongsTo(User::class, 'organizer_id'); }
    public function discipline(): BelongsTo { return $this->belongsTo(Discipline::class); }
    public function entries(): HasMany { return $this->hasMany(CompetitionEntry::class)->orderBy('lane')->orderBy('name'); }
    public function markers(): HasMany { return $this->hasMany(CompetitionMarker::class); }

    public function isOrganizer(?User $user): bool
    {
        return $user && $user->id === $this->organizer_id;
    }

    /** Lediga banor i nummerordning. */
    public function freeLanes(): array
    {
        $taken = $this->entries()->whereNotNull('lane')->pluck('lane')->all();

        return array_values(array_diff(range(1, $this->lanes), $taken));
    }

    public function statusLabel(): string
    {
        return ['setup' => 'Förberedelse', 'running' => 'Pågår', 'finished' => 'Avslutad'][$this->status] ?? $this->status;
    }

    /** "C3", "B VÄ", "A" */
    public static function classLabel(string $group, ?string $class): string
    {
        if (! $class) return $group;

        return ctype_digit($class) ? $group.$class : "$group $class";
    }

    public function joinUrl(): string
    {
        return url('/anslut/'.Str::upper($this->join_code));
    }
}
