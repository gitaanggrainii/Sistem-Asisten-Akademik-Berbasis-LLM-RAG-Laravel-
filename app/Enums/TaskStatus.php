<?php

namespace App\Enums;

enum TaskStatus: string
{
    case BelumMulai = 'belum_mulai';
    case Dikerjakan = 'dikerjakan';
    case Selesai = 'selesai';

    public function label(): string
    {
        return match ($this) {
            self::BelumMulai => 'Belum Mulai',
            self::Dikerjakan => 'Dikerjakan',
            self::Selesai => 'Selesai',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::BelumMulai => 'neutral',
            self::Dikerjakan => 'info',
            self::Selesai => 'success',
        };
    }
}
