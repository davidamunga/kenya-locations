<?php

declare(strict_types=1);

namespace KenyaLocationsExample\Tests;

use KenyaLocationsExample\WooCommerce\BlockCheckoutFields;
use PHPUnit\Framework\TestCase;

final class BlockCheckoutFieldsTest extends TestCase
{
    public function testFieldIdsAreNamespacedPerCounty(): void
    {
        $this->assertSame('kenya-locations/locality-047', BlockCheckoutFields::fieldId('locality', '047'));
        $this->assertSame('kenya-locations/area-001', BlockCheckoutFields::fieldId('area', '001'));
    }

    public function testVisibilityRuleMatchesKenyaAndTheCountyState(): void
    {
        $address = BlockCheckoutFields::visibleWhenState('KE30')['properties']['customer']['properties']['address'];

        $this->assertSame('KE', $address['properties']['country']['const']);
        $this->assertSame('KE30', $address['properties']['state']['const']);
        $this->assertSame(['country', 'state'], $address['required']);
    }

    public function testOnlyRegistersTheFieldsOnWooCommerceThatCanTakeAnOrderWithThem(): void
    {
        // 11.1.3 and older time out placing an order with the 94 fields; 11.2.0 does not.
        $this->assertFalse(BlockCheckoutFields::isSupported('9.9.8'));
        $this->assertFalse(BlockCheckoutFields::isSupported('11.1.3'));
        $this->assertTrue(BlockCheckoutFields::isSupported('11.2.0'));
        $this->assertTrue(BlockCheckoutFields::isSupported('11.4.0'));
        $this->assertTrue(BlockCheckoutFields::isSupported('12.0.0'));
    }

    public function testPrereleasesOfTheMinimumAreNotSupported(): void
    {
        $this->assertFalse(BlockCheckoutFields::isSupported('11.2.0-rc.1'));
    }

    public function testUnknownVersionIsNotSupported(): void
    {
        $this->assertFalse(BlockCheckoutFields::isSupported(null));
    }
}
