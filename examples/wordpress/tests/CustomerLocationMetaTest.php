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
        $this->assertSame('_wc_billing/kenya-locations/locality', CustomerLocationMeta::key('billing', 'locality'));
        $this->assertSame('_wc_shipping/kenya-locations/area', CustomerLocationMeta::key('shipping', 'area'));
    }

    public function testValuesCarryTheStateCode(): void
    {
        $this->assertSame('KE30|Karen', CustomerLocationMeta::encodeLocality('KE30', 'Karen'));
        $this->assertSame('KE30|Karen|Hardy', CustomerLocationMeta::encodeArea('KE30', 'Karen', 'Hardy'));
    }

    public function testStoresLocalityAndAreaWithTheStateCode(): void
    {
        $meta = CustomerLocationMeta::toMeta('billing', Selection::fromNames('Nairobi', 'Karen', 'Hardy'), 'KE30');

        $this->assertSame([
            '_wc_billing/kenya-locations/locality' => 'KE30|Karen',
            '_wc_billing/kenya-locations/area' => 'KE30|Karen|Hardy',
        ], $meta);
    }

    public function testStoresOnlyTheLocalityWhenThereIsNoArea(): void
    {
        $meta = CustomerLocationMeta::toMeta('shipping', Selection::fromNames('Nairobi', 'Karen', null), 'KE30');

        $this->assertSame(['_wc_shipping/kenya-locations/locality' => 'KE30|Karen'], $meta);
    }

    public function testStoresNothingWithoutALocality(): void
    {
        $this->assertSame([], CustomerLocationMeta::toMeta('billing', Selection::fromNames('Nairobi', null, null), 'KE30'));
        $this->assertSame([], CustomerLocationMeta::toMeta('billing', Selection::empty(), 'KE30'));
    }

    public function testReadsWhatItStored(): void
    {
        $meta = CustomerLocationMeta::toMeta('billing', Selection::fromNames('Nairobi', 'Karen', 'Hardy'), 'KE30');

        $this->assertSame(['Karen', 'Hardy'], CustomerLocationMeta::read($meta, 'billing', '047', 'KE30'));
    }

    public function testIgnoresAChoiceFromAnotherCounty(): void
    {
        // A Location picked for Nairobi is not valid once the address is in Mombasa.
        $meta = CustomerLocationMeta::toMeta('billing', Selection::fromNames('Nairobi', 'Karen', 'Hardy'), 'KE30');

        $this->assertSame([null, null], CustomerLocationMeta::read($meta, 'billing', '001', 'KE20'));
    }

    public function testReadsOnlyTheRequestedGroup(): void
    {
        $meta = CustomerLocationMeta::toMeta('billing', Selection::fromNames('Nairobi', 'Karen', 'Hardy'), 'KE30');

        $this->assertSame([null, null], CustomerLocationMeta::read($meta, 'shipping', '047', 'KE30'));
    }

    public function testIgnoresAnAreaOfAnotherLocation(): void
    {
        $meta = [
            '_wc_billing/kenya-locations/locality' => 'KE30|Karen',
            '_wc_billing/kenya-locations/area' => 'KE30|Westlands|Parklands',
        ];

        $this->assertSame(['Karen', null], CustomerLocationMeta::read($meta, 'billing', '047', 'KE30'));
    }

    public function testStateCodePrefixIsNotConfusedByALongerCode(): void
    {
        $this->assertNull(CustomerLocationMeta::decodeLocality('KE300|Karen', 'KE30'));
    }

    public function testReadsAddressesSavedBeforeTheTwoFieldLayout(): void
    {
        $meta = [
            '_wc_billing/kenya-locations/locality-047' => 'Karen',
            '_wc_billing/kenya-locations/area-047' => 'Karen|Hardy',
        ];

        $this->assertSame(['Karen', 'Hardy'], CustomerLocationMeta::read($meta, 'billing', '047', 'KE30'));
    }

    public function testListsEveryKeyItReads(): void
    {
        $this->assertSame([
            '_wc_shipping/kenya-locations/locality',
            '_wc_shipping/kenya-locations/area',
            '_wc_shipping/kenya-locations/locality-047',
            '_wc_shipping/kenya-locations/area-047',
        ], CustomerLocationMeta::keysFor('shipping', '047'));
    }

    public function testRecognisesOnlyItsOwnGroupsKeys(): void
    {
        $this->assertTrue(CustomerLocationMeta::isOurs('billing', '_wc_billing/kenya-locations/locality'));
        $this->assertTrue(CustomerLocationMeta::isOurs('billing', '_wc_billing/kenya-locations/locality-047'));
        $this->assertFalse(CustomerLocationMeta::isOurs('billing', '_wc_shipping/kenya-locations/locality'));
        $this->assertFalse(CustomerLocationMeta::isOurs('billing', '_wc_billing/other-plugin/field'));
        $this->assertFalse(CustomerLocationMeta::isOurs('billing', 'billing_phone'));
    }
}
