<?php

namespace App\Enums;

enum DocumentType: string
{
    case Materi = 'materi';
    case Tugas = 'tugas';

    public function label(): string
    {
        return match ($this) {
            self::Materi => 'Materi',
            self::Tugas => 'Soal Tugas',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Materi => 'primary',
            self::Tugas => 'accent',
        };
    }
}
