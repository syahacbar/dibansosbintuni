<?php

namespace App\Enums;

enum JenisPenerima: string
{
    case TujuhSuku = '7 Suku Bintuni';
    case Oap = 'Orang Asli Papua (OAP)';
    case Nusantara = 'Nusantara';

    public function label(): string
    {
        return match ($this) {
            self::TujuhSuku => '7 Suku Bintuni',
            self::Oap => 'Orang Asli Papua (OAP)',
            self::Nusantara => 'Nusantara',
        };
    }
}
