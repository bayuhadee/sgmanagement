<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['position', 'item', 'qty', 'unit', 'estimated_cost', 'actual_cost'];

    protected function casts(): array
    {
        return ['qty' => 'float', 'estimated_cost' => 'integer', 'actual_cost' => 'integer'];
    }
}
