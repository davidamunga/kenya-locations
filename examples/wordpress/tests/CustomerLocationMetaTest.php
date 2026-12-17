<?php

declare(strict_types=1);

namespace KenyaLocationsExample\Tests;

use KenyaLocationsExample\Selection;
use KenyaLocationsExample\WooCommerce\CustomerLocationMeta;
use PHPUnit\Framework\TestCase;

final class CustomerLocationMetaTest extends TestCase
{
    public function testUsesTheKeysTheCheckoutBlockStores(): void
    {
        $this->assertSame('_wc_billing/kenya-locations/locality-047', CustomerLocationMeta::key('billing', 'locality', '047'));
        $this->assertSame('_wc_shipping/kenya-locations/area-001', CustomerLocationMeta::key('shipping', 'area', '001'));
    }

    public function testStoresLocalityAndAreaAsLocalityPipeArea(): void
    {
        $meta = CustomerLocationMeta::toMeta('billing', Selection::fromNames('Nairobi', 'Karen', 'Hardy'));

        $this->assertSame([
            '_wc_billing/kenya-locations/locality-047' => 'Karen',
            '_wc_billing/kenya-locations/area-047' => 'Karen|Hardy',
        ], $meta);
    }

    public function testStoresOnlyTheLocalityWhenThereIsNoArea(): void
    {
        $meta = CustomerLocationMeta::toMeta('shipping', Selection::fromNames('Nairobi', 'Karen', null));

        $this->assertSame(['_wc_shipping/kenya-locations/locality-047' => 'Karen'], $meta);
    }

    public function testStoresNothingWithoutALocality(): void
    {
        $this->assertSame([], CustomerLocationMeta::toMeta('billing', Selection::fromNames('Nairobi', null, null)));
        $this->assertSame([], CustomerLocationMeta::toMeta('billing', Selection::empty()));
    }

    public function testReadsWhatItStored(): void
    {
        $meta = CustomerLocationMeta::toMeta('billing', Selection::fromNames('Nairobi', 'Karen', 'Hardy'));

        $this->assertSame(['Karen', 'Hardy'], CustomerLocationMeta::read($meta, 'billing', '047'));
    }

    public function testReadsOnlyTheRequestedCountyAndGroup(): void
    {
        $meta = CustomerLocationMeta::toMeta('billing', Selection::fromNames('Nairobi', 'Karen', 'Hardy'));

        $this->assertSame([null, null], CustomerLocationMeta::read($meta, 'billing', '001'));
        $this->assertSame([null, null], CustomerLocationMeta::read($meta, 'shipping', '047'));
    }

    public function testIgnoresAnAreaWithoutTheLocalityPrefix(): void
    {
        $meta = [
            '_wc_billing/kenya-locations/locality-047' => 'Karen',
            '_wc_billing/kenya-locations/area-047' => 'Hardy',
        ];

        $this->assertSame(['Karen', null], CustomerLocationMeta::read($meta, 'billing', '047'));
    }

    public function testRecognisesOnlyItsOwnGroupsKeys(): void
    {
        $this->assertTrue(CustomerLocationMeta::isOurs('billing', '_wc_billing/kenya-locations/locality-047'));
        $this->assertFalse(CustomerLocationMeta::isOurs('billing', '_wc_shipping/kenya-locations/locality-047'));
        $this->assertFalse(CustomerLocationMeta::isOurs('billing', '_wc_billing/other-plugin/field'));
        $this->assertFalse(CustomerLocationMeta::isOurs('billing', 'billing_phone'));
    }
}
