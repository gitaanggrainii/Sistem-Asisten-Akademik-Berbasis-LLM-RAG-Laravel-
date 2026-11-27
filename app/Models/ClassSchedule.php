<?php

namespace App\Models;

use App\Enums\Weekday;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassSchedule extends Model
{
    protected $fillable = [
        'course_id',
        'day',
        'start_time',
        'end_time',
        'room',
    ];

    protected function casts(): array
    {
        return [
            'day' => Weekday::class,
        ];
    }

    /** Contoh: "Senin, 08.00–09.40". */
    protected function label(): Attribute
    {
        return Attribute::get(fn (): string => sprintf(
            '%s, %s–%s',
            $this->day->label(),
            str_replace(':', '.', substr($this->start_time, 0, 5)),
            str_replace(':', '.', substr($this->end_time, 0, 5)),
        ));
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
