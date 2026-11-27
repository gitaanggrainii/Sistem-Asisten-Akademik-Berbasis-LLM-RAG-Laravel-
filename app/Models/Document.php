<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'course_id',
        'title',
        'type',
        'file_path',
        'original_name',
        'size',
        'pages',
        'status',
        'error_message',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => DocumentType::class,
            'status' => DocumentStatus::class,
            'size' => 'integer',
            'pages' => 'integer',
            'processed_at' => 'datetime',
        ];
    }

    /** Ukuran file terformat, mis. "2,4 MB" (tanpa ketergantungan ekstensi intl). */
    protected function formattedSize(): Attribute
    {
        return Attribute::get(function (): string {
            $units = ['B', 'KB', 'MB', 'GB'];
            $size = (float) $this->size;
            $i = 0;

            while ($size >= 1024 && $i < count($units) - 1) {
                $size /= 1024;
                $i++;
            }

            return number_format($size, $i === 0 ? 0 : 1, ',', '.').' '.$units[$i];
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** Tugas yang dibuat dari dokumen soal ini. */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'source_document_id');
    }
}
