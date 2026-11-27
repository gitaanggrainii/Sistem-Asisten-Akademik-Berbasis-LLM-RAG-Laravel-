<?php

namespace App\Enums;

enum DocumentStatus: string
{
    case Menunggu = 'menunggu';
    case Diproses = 'diproses';
    case Siap = 'siap';
    case Gagal = 'gagal';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu',
            self::Diproses => 'Diproses',
            self::Siap => 'Siap',
            self::Gagal => 'Gagal',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Menunggu => 'neutral',
            self::Diproses => 'info',
            self::Siap => 'success',
            self::Gagal => 'danger',
        };
    }
}
