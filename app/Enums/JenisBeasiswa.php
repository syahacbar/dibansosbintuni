<?php

namespace App\Enums;

enum JenisBeasiswa: string
{
    case Murni = 'murni';
    case Umum = 'umum';

    public function label(): string
    {
        return match ($this) {
            self::Umum => 'Umum',
            self::Murni => 'Murni',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Murni => 'Biaya semester, minimal semester 2 sampai semester 14.',
            self::Umum => 'Transport masuk kuliah, wisuda, dan transport penelitian.',
        };
    }
}
