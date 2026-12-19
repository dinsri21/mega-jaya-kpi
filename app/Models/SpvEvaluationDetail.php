<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpvEvaluationDetail extends Model
{
    protected $fillable = [
        'spv_evaluation_id',
        'spv_indicator_id',
        'score',
        'converted_score',
        'weighted_score',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'converted_score' => 'integer',
            'weighted_score' => 'float',
        ];
    }

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(SpvEvaluation::class, 'spv_evaluation_id');
    }

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(SpvIndicator::class, 'spv_indicator_id');
    }
}
