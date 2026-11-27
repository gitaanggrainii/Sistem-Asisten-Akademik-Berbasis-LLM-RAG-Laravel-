<?php

namespace App\Enums;

enum TrainingStatus: string
{
    case Antre = 'antre';
    case Berjalan = 'berjalan';
    case Berhasil = 'berhasil';
    case Gagal = 'gagal';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Antre => 'Antre',
            self::Berjalan => 'Berjalan',
            self::Berhasil => 'Berhasil',
            self::Gagal => 'Gagal',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Antre => 'neutral',
            self::Berjalan => 'info',
            self::Berhasil => 'success',
            self::Gagal => 'danger',
            self::Dibatalkan => 'warning',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::Antre, self::Berjalan], true);
    }

    public function isFinished(): bool
    {
        return ! $this->isActive();
    }

    /** @return list<self> */
    public static function activeCases(): array
    {
        return [self::Antre, self::Berjalan];
    }
}
