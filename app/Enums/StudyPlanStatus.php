<?php

namespace App\Enums;

enum StudyPlanStatus: string
{
    case Terjadwal = 'terjadwal';
    case Selesai = 'selesai';
    case Terlewat = 'terlewat';

    public function label(): string
    {
        return match ($this) {
            self::Terjadwal => 'Terjadwal',
            self::Selesai => 'Selesai',
            self::Terlewat => 'Terlewat',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Terjadwal => 'info',
            self::Selesai => 'success',
            self::Terlewat => 'danger',
        };
    }
}
