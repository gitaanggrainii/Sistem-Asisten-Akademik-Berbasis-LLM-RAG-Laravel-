<?php

namespace App\Models;

use App\Enums\CourseColor;
use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    /** @use HasFactory<CourseFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'code',
        'lecturer',
        'sks',
        'color',
    ];

    protected function casts(): array
    {
        return [
            'sks' => 'integer',
        ];
    }

    /** Palet warna Tailwind untuk MK ini: `$course->palette->soft()`. */
    protected function palette(): Attribute
    {
        return Attribute::get(fn (): CourseColor => CourseColor::fromValue($this->color));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function classSchedules(): HasMany
    {
        return $this->hasMany(ClassSchedule::class)->orderBy('day')->orderBy('start_time');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }
}
