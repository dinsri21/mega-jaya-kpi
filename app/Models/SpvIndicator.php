<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpvIndicator extends Model
{
    protected $fillable = [
        'name',
        'description',
        'weight',
        'sort_order',
    ];
}
