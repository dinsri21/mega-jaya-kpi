<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarningLetter extends Model
{
    use HasFactory;

    public const LEVELS = [
        1 => 'SP 1',
        2 => 'SP 2',
        3 => 'SP 3',
    ];

    protected $fillable = [
        'employee_id',
        'supervisor_id',
        'department_id',
        'level',
        'issued_date',
        'validity_months',
        'expired_date',
        'notes',
        'attachment',
    ];

    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'issued_date' => 'date',
            'validity_months' => 'integer',
            'expired_date' => 'date',
        ];
    }

    /**
     * Hapus otomatis SP yang masa berlakunya sudah berakhir.
     */
    public static function purgeExpired(): void
    {
        static::whereDate('expired_date', '<', now()->toDateString())->delete();
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function getLevelLabelAttribute(): string
    {
        return self::LEVELS[$this->level] ?? 'SP ' . $this->level;
    }

    public function getFormattedAttachmentAttribute(): string
    {
        $base = trim((string) $this->attachment);
        if ($base !== '') {
            return $base;
        }

        return "LAMPIRAN - {$this->level_label} (Berlaku {$this->validity_months} bulan, s/d {$this->expired_date->format('d/m/Y')})";
    }
}
