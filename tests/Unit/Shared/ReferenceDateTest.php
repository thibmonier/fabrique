<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared;

use App\Shared\ReferenceDate;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ReferenceDateTest extends TestCase
{
    public function testParsesAnIsoDateAtMidnight(): void
    {
        $date = new ReferenceDate('2027-01-18');

        self::assertSame('2027-01-18 00:00:00', $date->value->format('Y-m-d H:i:s'));
    }

    #[DataProvider('invalidDates')]
    public function testRejectsAnInvalidDate(string $input): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Date de référence invalide');

        new ReferenceDate($input);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidDates(): iterable
    {
        yield 'not a date' => ['demain'];
        yield 'wrong format' => ['18/01/2027'];
        yield 'overflowing day' => ['2027-02-30'];
        yield 'empty' => [''];
    }
}
