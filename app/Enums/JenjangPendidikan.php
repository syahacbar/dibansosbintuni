<?php

namespace App\Enums;

enum JenjangPendidikan: string
{
    case DiplomaI = 'D1';
    case DiplomaII = 'D2';
    case DiplomaIII = 'D3';
    case DiplomaIV = 'D4';
    case StrataI = 'S1';
    case StrataII = 'S2';
    case StrataIII = 'S3';

    public function label(): string
    {
        return match ($this) {
            self::DiplomaI => 'Diploma I',
            self::DiplomaII => 'Diploma II',
            self::DiplomaIII => 'Diploma III',
            self::DiplomaIV => 'Diploma IV',
            self::StrataI => 'Strata I',
            self::StrataII => 'Strata II',
            self::StrataIII => 'Strata III',
        };
    }
}
