<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_MANAGER_HRD = 'manager_hrd';
    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_ADMIN_HRD = 'admin_hrd';
    public const ROLE_SUPERVISOR = 'supervisor';
    public const ROLE_KARYAWAN = 'karyawan';

    public const HIGH_LEVEL_ROLES = [
        self::ROLE_MANAGER_HRD,
        self::ROLE_SUPER_ADMIN,
        self::ROLE_ADMIN_HRD,
    ];

    public const ROLE_LABELS = [
        self::ROLE_MANAGER_HRD => 'Manager HRD',
        self::ROLE_SUPER_ADMIN => 'Super Admin',
        self::ROLE_ADMIN_HRD => 'Admin HRD',
        self::ROLE_SUPERVISOR => 'SPV',
        self::ROLE_KARYAWAN => 'Karyawan',
    ];

    public static function isHighLevelRole(?string $role): bool
    {
        return in_array($role, self::HIGH_LEVEL_ROLES, true);
    }

    public function isHighLevel(): bool
    {
        return self::isHighLevelRole($this->role);
    }

    public static function defaultJobTitleForRole(string $role): string
    {
        return self::ROLE_LABELS[$role] ?? 'Karyawan';
    }

    public static function generateEmployeeId(?Department $department, string $role): string
    {
        if ($department) {
            $cleanCode = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $department->code));
            $prefix = str_pad(substr($cleanCode, 0, 3), 3, 'X');
        } else {
            $prefix = match ($role) {
                self::ROLE_SUPER_ADMIN => 'SAD',
                self::ROLE_ADMIN_HRD => 'ADM',
                self::ROLE_MANAGER_HRD => 'MGR',
                self::ROLE_SUPERVISOR => 'SPV',
                default => 'KRY',
            };
        }

        do {
            $number = random_int(100000, 999999);
            $candidate = sprintf('%s%06d', $prefix, $number);
        } while (self::where('nik', $candidate)->exists());

        return $candidate;
    }

    protected $fillable = [
        'name',
        'nik',
        'email',
        'password',
        'must_change_password',
        'role',
        'job_title',
        'department_id',
        'is_active',
        'resigned_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'is_active' => 'boolean',
            'resigned_at' => 'date',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function supervisedDepartment(): HasOne
    {
        return $this->hasOne(Department::class, 'supervisor_id');
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class, 'employee_id');
    }

    public function givenAssessments(): HasMany
    {
        return $this->hasMany(Assessment::class, 'supervisor_id');
    }

    public function warningLetters(): HasMany
    {
        return $this->hasMany(WarningLetter::class, 'employee_id');
    }

    public function issuedWarningLetters(): HasMany
    {
        return $this->hasMany(WarningLetter::class, 'supervisor_id');
    }

    public function getRoleLabelAttribute(): string
    {
        return self::ROLE_LABELS[$this->role] ?? $this->role;
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }
}
