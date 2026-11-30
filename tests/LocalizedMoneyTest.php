<?php

use App\Libraries\LocalizedMoney;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../app/Libraries/LocalizedMoney.php';

class LocalizedMoneyTest extends TestCase
{
    public function testNormalizesIndonesianThousandsSeparators(): void
    {
        self::assertSame('445000', LocalizedMoney::normalize('445.000'));
        self::assertSame('1234567', LocalizedMoney::normalize('1.234.567'));
        self::assertSame('1234567.50', LocalizedMoney::normalize('1.234.567,50'));
    }

    public function testAcceptsPlainIntegersAndDecimalAmounts(): void
    {
        self::assertSame('445000', LocalizedMoney::normalize('445000'));
        self::assertSame('445.50', LocalizedMoney::normalize('445.50'));
        self::assertSame('445.50', LocalizedMoney::normalize('445,50'));
    }

    public function testRejectsMalformedAmounts(): void
    {
        self::assertNull(LocalizedMoney::normalize('44.50.000'));
        self::assertNull(LocalizedMoney::normalize('445,000'));
        self::assertNull(LocalizedMoney::normalize(''));
    }
}
