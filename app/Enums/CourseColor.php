<?php

namespace App\Enums;

/**
 * Mapping warna mata kuliah ke class Tailwind.
 * Semua class ditulis utuh supaya terdeteksi oleh scanner Tailwind
 * (folder app/Enums masuk ke `content` di tailwind.config.js).
 */
enum CourseColor: string
{
    case Indigo = 'indigo';
    case Teal = 'teal';
    case Rose = 'rose';
    case Amber = 'amber';
    case Sky = 'sky';
    case Violet = 'violet';
    case Emerald = 'emerald';
    case Orange = 'orange';

    public static function fromValue(?string $value): self
    {
        return self::tryFrom((string) $value) ?? self::Indigo;
    }

    public function label(): string
    {
        return match ($this) {
            self::Indigo => 'Indigo',
            self::Teal => 'Teal',
            self::Rose => 'Mawar',
            self::Amber => 'Kuning',
            self::Sky => 'Biru Langit',
            self::Violet => 'Ungu',
            self::Emerald => 'Hijau',
            self::Orange => 'Oranye',
        };
    }

    /** Warna solid: titik, strip kartu, progress bar. */
    public function solid(): string
    {
        return match ($this) {
            self::Indigo => 'bg-indigo-500',
            self::Teal => 'bg-teal-500',
            self::Rose => 'bg-rose-500',
            self::Amber => 'bg-amber-500',
            self::Sky => 'bg-sky-500',
            self::Violet => 'bg-violet-500',
            self::Emerald => 'bg-emerald-500',
            self::Orange => 'bg-orange-500',
        };
    }

    /** Label/chip MK: latar tipis + teks gelap. */
    public function soft(): string
    {
        return match ($this) {
            self::Indigo => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
            self::Teal => 'bg-teal-50 text-teal-700 ring-teal-200',
            self::Rose => 'bg-rose-50 text-rose-700 ring-rose-200',
            self::Amber => 'bg-amber-50 text-amber-800 ring-amber-200',
            self::Sky => 'bg-sky-50 text-sky-700 ring-sky-200',
            self::Violet => 'bg-violet-50 text-violet-700 ring-violet-200',
            self::Emerald => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            self::Orange => 'bg-orange-50 text-orange-700 ring-orange-200',
        };
    }

    /** Blok sesi belajar di kalender mingguan. */
    public function block(): string
    {
        return match ($this) {
            self::Indigo => 'bg-indigo-100 border-indigo-500 text-indigo-900 hover:bg-indigo-200',
            self::Teal => 'bg-teal-100 border-teal-500 text-teal-900 hover:bg-teal-200',
            self::Rose => 'bg-rose-100 border-rose-500 text-rose-900 hover:bg-rose-200',
            self::Amber => 'bg-amber-100 border-amber-500 text-amber-900 hover:bg-amber-200',
            self::Sky => 'bg-sky-100 border-sky-500 text-sky-900 hover:bg-sky-200',
            self::Violet => 'bg-violet-100 border-violet-500 text-violet-900 hover:bg-violet-200',
            self::Emerald => 'bg-emerald-100 border-emerald-500 text-emerald-900 hover:bg-emerald-200',
            self::Orange => 'bg-orange-100 border-orange-500 text-orange-900 hover:bg-orange-200',
        };
    }

    /** Ring saat warna dipilih di form. */
    public function ring(): string
    {
        return match ($this) {
            self::Indigo => 'ring-indigo-500',
            self::Teal => 'ring-teal-500',
            self::Rose => 'ring-rose-500',
            self::Amber => 'ring-amber-500',
            self::Sky => 'ring-sky-500',
            self::Violet => 'ring-violet-500',
            self::Emerald => 'ring-emerald-500',
            self::Orange => 'ring-orange-500',
        };
    }
}
