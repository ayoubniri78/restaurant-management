<?php

namespace App\Enum;

enum UnitOfMeasure: string
{
    case KG = 'KG';
    case G = 'G';
    case L = 'L';
    case ML = 'ML';
    case PIECE = 'PIECE';

    public function dimension(): string
    {
        return match ($this) {
            self::KG, self::G => 'MASS',
            self::L, self::ML => 'VOLUME',
            self::PIECE => 'COUNT',
        };
    }

    public function baseUnit(): self
    {
        return match ($this) {
            self::KG, self::G => self::G,
            self::L, self::ML => self::ML,
            self::PIECE => self::PIECE,
        };
    }

    public function factorToBase(): string
    {
        return match ($this) {
            self::KG => '1000',
            self::G => '1',
            self::L => '1000',
            self::ML => '1',
            self::PIECE => '1',
        };
    }

    public function isCompatibleWith(self $other): bool
    {
        return $this->dimension() === $other->dimension();
    }
}
