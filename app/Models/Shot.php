<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Shot extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = ['series_id', 'ord', 'x_mm', 'y_mm', 'score', 'inner_ten', 'source', 'confidence', 't_s'];

    protected function casts(): array
    {
        return [
            'x_mm' => 'float',
            'y_mm' => 'float',
            'inner_ten' => 'boolean',
            'confidence' => 'float',
        ];
    }
}
