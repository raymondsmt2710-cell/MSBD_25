<?php

namespace App\Enums;

enum JenisRapat: string
{
    case Kelas = 'kelas';
    case Pengurus = 'pengurus';

    public function label(): string
    {
        return match ($this) {
            self::Kelas => 'Rapat Kelas',
            self::Pengurus => 'Rapat Pengurus',
        };
    }

    public function warna(): string
    {
        return match ($this) {
            self::Kelas => 'emerald',
            self::Pengurus => 'amber',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
