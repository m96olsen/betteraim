<?php

namespace App\Support;

use App\Models\Target;

/**
 * Poäng från koordinater (docs/beslut.md #2): högsta ring som hålkanten når.
 * Ett hål som tangerar ringlinjen räknas till den högre ringen.
 */
class Scoring
{
    /** @return array{score:int, inner_ten:bool} */
    public static function score(Target $target, float $caliberMm, ?float $x, ?float $y): array
    {
        if ($x === null || $y === null) {
            return ['score' => 0, 'inner_ten' => false];
        }

        $edge = hypot($x, $y) - $caliberMm / 2; // hålkantens avstånd till centrum
        $rings = collect($target->rings)->sortBy('diameter_mm');

        $score = 0;
        foreach ($rings as $ring) {
            if ($edge <= $ring['diameter_mm'] / 2) {
                $score = (int) $ring['score'];
                break;
            }
        }

        $inner = $target->inner_ten_diameter_mm !== null && $edge <= $target->inner_ten_diameter_mm / 2;

        return ['score' => $score, 'inner_ten' => $inner];
    }
}
