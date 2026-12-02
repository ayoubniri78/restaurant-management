<?php

namespace App\Service;

use App\Enum\UnitOfMeasure;

class UnitConverter
{
    /**
     * Convert quantity from one unit to another within same dimension.
     * Returns string decimal with 4 decimals.
     */
    public function convert(string $quantity, UnitOfMeasure $from, UnitOfMeasure $to): string
    {
        if (!$from->isCompatibleWith($to)) {
            throw new \InvalidArgumentException(sprintf(
                'Incompatible units: %s (%s) cannot be converted to %s (%s).',
                $from->value,
                $from->dimension(),
                $to->value,
                $to->dimension()
            ));
        }

        $qty = $this->normalizeDecimal($quantity);
        // quantity in base = qty * from.factorToBase
        $inBase = bcmul($qty, $from->factorToBase(), 8);
        // to target = inBase / to.factorToBase
        $result = bcdiv($inBase, $to->factorToBase(), 8);

        return $this->formatDecimal($result);
    }

    public function toBase(string $quantity, UnitOfMeasure $unit): string
    {
        return $this->convert($quantity, $unit, $unit->baseUnit());
    }

    public function normalizeDecimal(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            throw new \InvalidArgumentException('Quantity cannot be empty.');
        }
        if (!preg_match('/^-?\d+(?:\.\d+)?$/', $value)) {
            throw new \InvalidArgumentException(sprintf('Invalid decimal quantity: "%s".', $value));
        }
        // normalize leading zeros, keep sign
        $sign = '';
        if (str_starts_with($value, '-')) {
            $sign = '-';
            $value = substr($value, 1);
        }
        if (!str_contains($value, '.')) {
            $value .= '.0';
        }
        [$int, $frac] = explode('.', $value, 2);
        $int = ltrim($int, '0');
        if ($int === '') {
            $int = '0';
        }
        $frac = rtrim($frac, '0');
        if ($frac === '') {
            $frac = '0';
        }
        return $sign . $int . '.' . $frac;
    }

    public function formatDecimal(string $value, int $scale = 4): string
    {
        $value = $this->normalizeDecimal($value);
        $rounded = bcadd($value, $value[0] === '-' ? '-0.' . str_repeat('0', $scale) . '5' : '0.' . str_repeat('0', $scale) . '5', $scale + 1);
        return bcadd($rounded, '0', $scale);
    }

    public function isPositive(string $quantity): bool
    {
        return bccomp($this->normalizeDecimal($quantity), '0', 8) === 1;
    }

    public function isNegative(string $quantity): bool
    {
        return bccomp($this->normalizeDecimal($quantity), '0', 8) === -1;
    }
}
