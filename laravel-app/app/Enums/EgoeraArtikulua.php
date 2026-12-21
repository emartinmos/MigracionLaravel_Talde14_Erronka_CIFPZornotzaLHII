<?php

namespace App\Enums;

enum EgoeraArtikulua: string
{
    case AURKITUA = 'aurkitua';
    case BUELTATUA = 'bueltatua';
    case IRAUNGITA = 'iraungita';
    case ARTXIBATUA = 'artxibatua';

    public function label(): string
    {
        return match ($this) {
            self::AURKITUA => 'Biltegian',
            self::BUELTATUA => 'Itzulita',
            self::IRAUNGITA => 'Iraungita',
            self::ARTXIBATUA => 'Artxibatua',
        };
    }

    public function xmlValue(): string
    {
        return match ($this) {
            self::AURKITUA => 'BILTEGIAN',
            self::BUELTATUA => 'ITZULITA',
            self::IRAUNGITA => 'IRAUNGITA',
            self::ARTXIBATUA => 'ARTXIBATUA',
        };
    }

    public static function fromXml(?string $value): ?self
    {
        if ($value === null) {
            return null;
        }

        return match (strtoupper(trim($value))) {
            'BILTEGIAN', 'AURKITUA' => self::AURKITUA,
            'ITZULITA', 'BUELTATUA' => self::BUELTATUA,
            'IRAUNGITA' => self::IRAUNGITA,
            'ARTXIBATUA' => self::ARTXIBATUA,
            default => null,
        };
    }
}
