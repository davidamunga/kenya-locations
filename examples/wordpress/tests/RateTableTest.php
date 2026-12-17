<?php

declare(strict_types=1);

namespace KenyaLocationsExample\Tests;

use KenyaLocationsExample\Selection;
use KenyaLocationsExample\Shipping\RateTable;
use PHPUnit\Framework\TestCase;

final class RateTableTest extends TestCase
{
    private const RULES = <<<'TXT'
        # Nairobi delivery
        county: Nairobi = 300
        locality: Karen = 250
        area: Karen/Hardy = free
        Mombasa = 800
        county: Lamu = unavailable
        TXT;

    public function testMostSpecificRuleWins(): void
    {
        $table = RateTable::fromText(self::RULES);
        $this->assertSame([], $table->errors());

        $area = $table->lookup(Selection::fromNames('Nairobi', 'Karen', 'Hardy'));
        $this->assertSame(0.0, $area?->cost);
        $this->assertSame('area', $area?->matchedBy);

        $locality = $table->lookup(Selection::fromNames('Nairobi', 'Karen', 'Karen C'));
        $this->assertSame(250.0, $locality?->cost);
        $this->assertSame('locality', $locality?->matchedBy);

        $county = $table->lookup(Selection::fromNames('Nairobi', 'Westlands', null));
        $this->assertSame(300.0, $county?->cost);
        $this->assertSame('county', $county?->matchedBy);
    }

    public function testBareNameIsACounty(): void
    {
        $rate = RateTable::fromText(self::RULES)->lookup(Selection::fromNames('047', null, null));
        $this->assertSame(300.0, $rate?->cost);

        $mombasa = RateTable::fromText(self::RULES)->lookup(Selection::fromNames('Mombasa', null, null));
        $this->assertSame(800.0, $mombasa?->cost);
    }

    public function testUnavailableIsDistinctFromNoRule(): void
    {
        $table = RateTable::fromText(self::RULES);

        $lamu = $table->lookup(Selection::fromNames('Lamu', null, null));
        $this->assertNotNull($lamu);
        $this->assertFalse($lamu->isAvailable());

        $this->assertNull($table->lookup(Selection::fromNames('Kisumu', null, null)));
    }

    public function testEmptySelectionHasNoRate(): void
    {
        $this->assertNull(RateTable::fromText(self::RULES)->lookup(Selection::empty()));
    }

    public function testCountyQualifiedLocalityOnlyMatchesThatCounty(): void
    {
        $table = RateTable::fromText("locality: Nairobi/Karen = 100\n");
        $this->assertSame([], $table->errors());
        $this->assertSame(100.0, $table->lookup(Selection::fromNames('Nairobi', 'Karen', null))?->cost);
        $this->assertNull($table->lookup(Selection::fromNames('Mombasa', 'Bamburi', null)));
    }

    public function testNamesAreCaseInsensitive(): void
    {
        $table = RateTable::fromText("locality: karen = 99\n");
        $this->assertSame(99.0, $table->lookup(Selection::fromNames('Nairobi', 'Karen', null))?->cost);
    }

    public function testReportsErrorsWithLineNumbersAndKeepsValidRules(): void
    {
        $table = RateTable::fromText(
            "county: Nowhere = 100\n"
            . "county: Nairobi = cheap\n"
            . "locality: Atlantis = 5\n"
            . "ward: Karen = 5\n"
            . "no equals sign\n"
            . "county: Nairobi = 300\n",
        );

        $this->assertSame(1, $table->count());
        $errors = $table->errors();
        $this->assertCount(5, $errors);
        $this->assertStringContainsString('Line 1', $errors[0]);
        $this->assertStringContainsString('Nowhere', $errors[0]);
        $this->assertStringContainsString('Line 2', $errors[1]);
        $this->assertStringContainsString('Atlantis', $errors[2]);
        $this->assertStringContainsString('unknown scope', $errors[3]);
        $this->assertStringContainsString('Line 5', $errors[4]);
        $this->assertSame(300.0, $table->lookup(Selection::fromNames('Nairobi', null, null))?->cost);
    }
}
