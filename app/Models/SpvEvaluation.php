<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpvEvaluation extends Model
{
    protected $fillable = [
        'period_id',
        'supervisor_id',
        'department_id',
        'evaluator_hash',
        'final_score',
        'category',
        'notes',
        'evaluated_at',
    ];

    protected function casts(): array
    {
        return [
            'final_score' => 'float',
            'evaluated_at' => 'datetime',
        ];
    }

    public static function makeEvaluatorHash(int $periodId, int $employeeId): string
    {
        return hash_hmac('sha256', "spv-eval:{$periodId}:{$employeeId}", (string) config('app.key'));
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(AssessmentPeriod::class, 'period_id');
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(SpvEvaluationDetail::class, 'spv_evaluation_id');
    }
}
