<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Table "users" of the C# schema. Role values are the C# enum names stored as text:
 * Student, Alumni, Employer, Admin, PlacementOfficer.
 */
class User extends Authenticatable
{
    use HasUuids, Notifiable;

    public const STUDENT = 'Student';
    public const ALUMNI = 'Alumni';
    public const EMPLOYER = 'Employer';
    public const ADMIN = 'Admin';
    public const PLACEMENT_OFFICER = 'PlacementOfficer';
    public const ROLES = [self::STUDENT, self::ALUMNI, self::EMPLOYER, self::ADMIN, self::PLACEMENT_OFFICER];
    public const SELF_SERVICE_ROLES = [self::STUDENT, self::ALUMNI, self::EMPLOYER];

    protected $table = 'users';
    public $timestamps = false;
    protected $guarded = [];
    protected $hidden = ['password_hash'];
    protected $casts = ['is_active' => 'boolean', 'created_at' => 'datetime', 'updated_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            $user->email = strtolower(trim($user->email));
            $user->created_at ??= now();
            $user->is_active ??= true;
        });
    }

    public function getAuthPasswordName(): string { return 'password_hash'; }
    public function getAuthPassword(): string { return (string) $this->password_hash; }
    /** The C# schema has no remember-me column; sessions end when the browser closes, as in the C# web app. */
    public function getRememberTokenName(): string { return ''; }

    public function getFullNameAttribute(): string
    {
        return trim(preg_replace('/\s+/', ' ', "{$this->first_name} {$this->middle_name} {$this->last_name}"));
    }
    public function getNameAttribute(): string { return $this->full_name; }

    public function hasRole(string ...$roles): bool { return in_array($this->role, $roles, true); }
    public function isStaff(): bool { return $this->hasRole(self::ADMIN, self::PLACEMENT_OFFICER); }
    public function isCandidate(): bool { return $this->hasRole(self::STUDENT, self::ALUMNI); }
    public function roleLabel(): string
    {
        return match ($this->role) { self::PLACEMENT_OFFICER => 'Placement Officer', self::ADMIN => 'Administrator', default => $this->role };
    }

    public function student(): HasOne { return $this->hasOne(Student::class, 'user_id'); }
    public function alumnus(): HasOne { return $this->hasOne(Alumnus::class, 'user_id'); }
    public function employer(): HasOne { return $this->hasOne(Employer::class, 'user_id'); }
    public function portfolio(): HasMany { return $this->hasMany(PortfolioItem::class, 'user_id')->orderByDesc('created_at'); }
}
