<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompetitionMarker extends Model
{
    protected $fillable = ['competition_id', 'user_id', 'lanes'];

    protected function casts(): array
    {
        return ['lanes' => 'array'];
    }

    public function competition(): BelongsTo { return $this->belongsTo(Competition::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    /** [1,2,3,5,7,8] -> "1–3, 5, 7–8" */
    public static function formatLanes(array $lanes): string
    {
        sort($lanes);
        $parts = []; $start = $prev = null;
        foreach ($lanes as $l) {
            if ($start === null) { $start = $prev = $l; continue; }
            if ($l === $prev + 1) { $prev = $l; continue; }
            $parts[] = $start === $prev ? "$start" : "{$start}–{$prev}";
            $start = $prev = $l;
        }
        if ($start !== null) $parts[] = $start === $prev ? "$start" : "{$start}–{$prev}";

        return implode(', ', $parts);
    }

    /** "1-10, 12, 15–18" -> [1..10, 12, 15..18] inom 1..$max, eller null om ogiltigt */
    public static function parseLanes(string $text, int $max): ?array
    {
        $out = [];
        foreach (preg_split('/[,\s;]+/', trim($text), -1, PREG_SPLIT_NO_EMPTY) as $part) {
            if (preg_match('/^(\d+)\s*[-–]\s*(\d+)$/u', $part, $m)) {
                [$a, $b] = [(int) $m[1], (int) $m[2]];
                if ($a > $b) [$a, $b] = [$b, $a];
                for ($i = $a; $i <= $b; $i++) $out[] = $i;
            } elseif (ctype_digit($part)) {
                $out[] = (int) $part;
            } else {
                return null;
            }
        }
        $out = array_values(array_unique($out));
        sort($out);
        foreach ($out as $l) if ($l < 1 || $l > $max) return null;

        return $out ?: null;
    }
}
