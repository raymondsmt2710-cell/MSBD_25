<?php

namespace App\Enums;

enum StatusPresensiRapat: string
{
    case Hadir = 'hadir';
    case Izin = 'izin';
    case Sakit = 'sakit';
    case Alpa = 'alpa';

    public function label(): string
    {
        return match ($this) {
            self::Hadir => 'Hadir',
            self::Izin => 'Izin',
            self::Sakit => 'Sakit',
            self::Alpa => 'Alpa',
        };
    }

    public function warna(): string
    {
        return match ($this) {
            self::Hadir => 'emerald',
            self::Izin, self::Sakit => 'amber',
            self::Alpa => 'rose',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
