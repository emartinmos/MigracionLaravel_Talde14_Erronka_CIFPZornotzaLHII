<?php

namespace App\Enums;

enum EgoeraErreklamazioa: string
{
    case IREKITA = 'irekita';
    case EBATZITA = 'ebatzita';
    case BAZTERTUTA = 'baztertuta';

    public function label(): string
    {
        return match ($this) {
            self::IREKITA => 'Irekita',
            self::EBATZITA => 'Ebatzita',
            self::BAZTERTUTA => 'Baztertuta',
        };
    }
}
