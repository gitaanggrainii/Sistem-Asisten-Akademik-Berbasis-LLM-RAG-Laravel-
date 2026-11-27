<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'username',
        'nim',
        'email',
        'password',
        'role',
        'prodi',
        'semester',
        'is_active',
        'onboarded_at',
        'notify_h3',
        'notify_h1',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => UserRole::class,
            'semester' => 'integer',
            'is_active' => 'boolean',
            'onboarded_at' => 'datetime',
            'notify_h3' => 'boolean',
            'notify_h1' => 'boolean',
        ];
    }

    // ---------------------------------------------------------------- Helpers

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isMahasiswa(): bool
    {
        return $this->role === UserRole::Mahasiswa;
    }

    public function isOnboarded(): bool
    {
        return $this->onboarded_at !== null;
    }

    /** URL tujuan setelah login sesuai role & status onboarding. */
    public function homeUrl(): string
    {
        if ($this->isAdmin()) {
            return route('admin.dashboard');
        }

        return $this->isOnboarded()
            ? route('mahasiswa.dashboard')
            : route('mahasiswa.onboarding.index');
    }

    /** Inisial nama untuk avatar, mis. "Gita Anggraini" → "GA". */
    protected function initials(): Attribute
    {
        return Attribute::get(function (): string {
            $words = preg_split('/\s+/', trim($this->name)) ?: [];

            return mb_strtoupper(collect($words)->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode(''));
        });
    }

    // ----------------------------------------------------------------- Scopes

    public function scopeMahasiswa(Builder $query): void
    {
        $query->where('role', UserRole::Mahasiswa);
    }

    // -------------------------------------------------------------- Relations

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    public function studySlots(): HasMany
    {
        return $this->hasMany(StudySlot::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function studyPlans(): HasMany
    {
        return $this->hasMany(StudyPlan::class);
    }

    public function chatSessions(): HasMany
    {
        return $this->hasMany(ChatSession::class);
    }

    public function triggeredTrainingJobs(): HasMany
    {
        return $this->hasMany(TrainingJob::class, 'triggered_by');
    }
}
