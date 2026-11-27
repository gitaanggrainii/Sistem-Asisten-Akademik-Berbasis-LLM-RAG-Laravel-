<?php

namespace App\Models;

use App\Enums\PriorityLevel;
use App\Enums\TaskStatus;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'course_id',
        'source_document_id',
        'title',
        'description',
        'deliverables',
        'criteria',
        'deadline',
        'weight',
        'estimated_hours',
        'status',
        'priority_score',
        'priority_reason',
        'priority_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'deliverables' => 'array',
            'criteria' => 'array',
            'deadline' => 'datetime',
            'weight' => 'integer',
            'estimated_hours' => 'decimal:1',
            'status' => TaskStatus::class,
            'priority_score' => 'decimal:2',
            'priority_updated_at' => 'datetime',
        ];
    }

    // -------------------------------------------------------------- Accessors

    /** Persentase subtugas selesai (0–100). Tugas berstatus selesai selalu 100. */
    protected function progressPercent(): Attribute
    {
        return Attribute::get(function (): int {
            if ($this->status === TaskStatus::Selesai) {
                return 100;
            }

            $subtasks = $this->relationLoaded('subtasks') ? $this->subtasks : $this->subtasks()->get();

            if ($subtasks->isEmpty()) {
                return 0;
            }

            return (int) round($subtasks->where('is_done', true)->count() / $subtasks->count() * 100);
        });
    }

    /** Sisa hari kalender sampai deadline (negatif jika sudah lewat). */
    protected function daysLeft(): Attribute
    {
        return Attribute::get(
            fn (): int => (int) now()->startOfDay()->diffInDays($this->deadline->copy()->startOfDay(), false)
        );
    }

    /** Lewat deadline dan belum selesai. */
    protected function isOverdue(): Attribute
    {
        return Attribute::get(
            fn (): bool => $this->status !== TaskStatus::Selesai && $this->deadline->isPast()
        );
    }

    /** Deadline ≤ 2 hari lagi (ditampilkan merah). */
    protected function isUrgent(): Attribute
    {
        return Attribute::get(
            fn (): bool => $this->status !== TaskStatus::Selesai && $this->days_left <= 2
        );
    }

    /** Teks sisa waktu yang ramah dibaca. */
    protected function daysLeftLabel(): Attribute
    {
        return Attribute::get(function (): string {
            if ($this->status === TaskStatus::Selesai) {
                return 'Selesai';
            }

            return match (true) {
                $this->is_overdue => 'Lewat '.abs($this->days_left).' hari',
                $this->days_left === 0 => 'Hari ini',
                $this->days_left === 1 => 'Besok',
                default => $this->days_left.' hari lagi',
            };
        });
    }

    protected function priorityLevel(): Attribute
    {
        return Attribute::get(
            fn (): ?PriorityLevel => PriorityLevel::fromScore($this->priority_score !== null ? (float) $this->priority_score : null)
        );
    }

    // ----------------------------------------------------------------- Scopes

    /** Tugas belum selesai dengan deadline yang belum lewat, urut terdekat. */
    public function scopeUpcoming(Builder $query): void
    {
        $query->where('status', '!=', TaskStatus::Selesai)
            ->where('deadline', '>=', now())
            ->orderBy('deadline');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status', '!=', TaskStatus::Selesai);
    }

    // -------------------------------------------------------------- Relations

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function sourceDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'source_document_id');
    }

    public function subtasks(): HasMany
    {
        return $this->hasMany(Subtask::class)->orderBy('sort_order');
    }

    public function chatSessions(): HasMany
    {
        return $this->hasMany(ChatSession::class);
    }
}
