<?php

namespace App\Enums;

/**
 * Tingkat prioritas yang diturunkan dari priority_score (0–100).
 * ≥ 70 tinggi, 40–69 sedang, < 40 rendah.
 */
enum PriorityLevel: string
{
    case Tinggi = 'tinggi';
    case Sedang = 'sedang';
    case Rendah = 'rendah';

    public static function fromScore(?float $score): ?self
    {
        if ($score === null) {
            return null;
        }

        return match (true) {
            $score >= 70 => self::Tinggi,
            $score >= 40 => self::Sedang,
            default => self::Rendah,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Tinggi => 'Tinggi',
            self::Sedang => 'Sedang',
            self::Rendah => 'Rendah',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Tinggi => 'danger',
            self::Sedang => 'warning',
            self::Rendah => 'success',
        };
    }
}
