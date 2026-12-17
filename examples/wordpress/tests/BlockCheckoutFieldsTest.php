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
}
