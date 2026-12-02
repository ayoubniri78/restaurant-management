<?php

namespace App\Tests\Unit;

use App\Enum\UnitOfMeasure;
use App\Service\UnitConverter;
use PHPUnit\Framework\TestCase;

class UnitConverterTest extends TestCase
{
    private UnitConverter $converter;

    protected function setUp(): void
    {
        $this->converter = new UnitConverter();
    }

    public function testConvertsMassUnits(): void
    {
        self::assertSame('1000.0000', $this->converter->convert('1', UnitOfMeasure::KG, UnitOfMeasure::G));
        self::assertSame('0.5000', $this->converter->convert('500', UnitOfMeasure::G, UnitOfMeasure::KG));
    }

    public function testConvertsVolumeUnits(): void
    {
        self::assertSame('1500.0000', $this->converter->convert('1.5', UnitOfMeasure::L, UnitOfMeasure::ML));
        self::assertSame('0.2500', $this->converter->convert('250', UnitOfMeasure::ML, UnitOfMeasure::L));
    }

    public function testConvertsPieceIdentity(): void
    {
        self::assertSame('3.0000', $this->converter->convert('3', UnitOfMeasure::PIECE, UnitOfMeasure::PIECE));
    }

    public function testRejectsCrossDimensionConversion(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->converter->convert('1', UnitOfMeasure::KG, UnitOfMeasure::ML);
    }
}
