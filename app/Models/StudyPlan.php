<?php

namespace App\Models;

use App\Enums\StudyPlanStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudyPlan extends Model
{
    protected $fillable = [
        'user_id',
        'subtask_id',
        'date',
        'start_time',
        'end_time',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'status' => StudyPlanStatus::class,
        ];
    }

    /** Contoh: "19.00–21.00". */
    protected function timeRange(): Attribute
    {
        return Attribute::get(fn (): string => sprintf(
            '%s–%s',
            str_replace(':', '.', substr($this->start_time, 0, 5)),
            str_replace(':', '.', substr($this->end_time, 0, 5)),
        ));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subtask(): BelongsTo
    {
        return $this->belongsTo(Subtask::class);
    }
}
