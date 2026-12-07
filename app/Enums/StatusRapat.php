<?php

namespace App\Enums;

enum StatusRapat: string
{
    case Draft = 'draft';
    case Terbuka = 'terbuka';
    case Ditutup = 'ditutup';
    case Disahkan = 'disahkan';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Terbuka => 'Terbuka',
            self::Ditutup => 'Ditutup',
            self::Disahkan => 'Disahkan',
        };
    }

    public function warna(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Terbuka => 'amber',
            self::Ditutup => 'blue',
            self::Disahkan => 'emerald',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
