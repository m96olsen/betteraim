<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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

    /** Standardgrenar + användarens egna tävlingsformer. */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        return $q->where('active', true)
            ->where(fn ($w) => $w->whereNull('owner_id')->orWhere('owner_id', $user->id));
    }

    public function isCustom(): bool
    {
        return $this->owner_id !== null;
    }

    public function categoryLabel(): string
    {
        return ['nationell' => 'Nationellt', 'sport' => 'Sportskytte', 'custom' => 'Egen'][$this->category] ?? $this->category;
    }

    /**
     * Skapar en egen tävlingsform av moment från standardgrenarna.
     *
     * @param  array<int, array{template:string, count:int, practice?:bool}>  $rows  template = "<gren-id>:<moment-ord>"
     */
    public static function createCustom(User $owner, string $name, array $rows): self
    {
        $stages = [];
        foreach ($rows as $row) {
            [$did, $ord] = array_pad(explode(':', $row['template'], 2), 2, null);
            $src = DisciplineStage::where('discipline_id', $did)->where('ord', (int) $ord)
                ->whereHas('discipline', fn ($q) => $q->whereNull('owner_id'))->with('discipline')->first();
            if (! $src) {
                continue;
            }
            $stages[] = [
                'name' => $src->discipline->name.' · '.$src->name,
                'series_count' => max(1, min(20, (int) $row['count'])),
                'shots_per_series' => $src->shots_per_series,
                'time_limit_s' => $src->time_limit_s,
                'time_per_shot' => $src->time_per_shot,
                'is_practice' => (bool) ($row['practice'] ?? false),
                'target_id' => $src->target_id ?? $src->discipline->target_id,
                'distance_m' => $src->discipline->distance_m,
            ];
        }
        abort_if(! $stages, 422, 'Minst ett moment krävs.');

        return DB::transaction(function () use ($owner, $name, $stages) {
            $d = new self;
            $d->forceFill([
                'id' => 'c_'.Str::lower((string) Str::ulid()),
                'owner_id' => $owner->id,
                'name' => $name,
                'category' => 'custom',
                'target_id' => $stages[0]['target_id'],
                'distance_m' => $stages[0]['distance_m'],
                'description' => collect($stages)->map(fn ($s) => $s['series_count'].'× '.$s['name'])->join(', '),
                'active' => true,
                'sort' => 0,
            ])->save();
            foreach ($stages as $i => $s) {
                unset($s['distance_m']);
                $stage = new DisciplineStage;
                $stage->forceFill($s + ['discipline_id' => $d->id, 'ord' => $i + 1])->save();
            }

            return $d;
        });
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
                    'time_per_shot' => (bool) $stage->time_per_shot,
                    'target_id' => $stage->target_id ?? $this->target_id,
                    'is_practice' => $stage->is_practice,
                ];
            }
        }

        return $plan;
    }

    /** Tavlor som används i grenen, per id. */
    public function targets(): \Illuminate\Support\Collection
    {
        $ids = $this->stages->pluck('target_id')->push($this->target_id)->filter()->unique();

        return Target::whereIn('id', $ids)->get()->keyBy('id');
    }

    public function maxScore(): int
    {
        $targets = $this->targets();

        return (int) $this->stages->reject(fn (DisciplineStage $s) => $s->is_practice)->sum(function (DisciplineStage $s) use ($targets) {
            $top = (int) collect($targets[$s->target_id ?? $this->target_id]->rings)->max('score');

            return $s->series_count * $s->shots_per_series * $top;
        });
    }

    public function totalShots(): int
    {
        return $this->stages
            ->reject(fn (DisciplineStage $s) => $s->is_practice)
            ->sum(fn (DisciplineStage $s) => $s->series_count * $s->shots_per_series);
    }
}
