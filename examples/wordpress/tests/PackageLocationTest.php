<?php

declare(strict_types=1);

namespace KenyaLocationsExample\Tests;

use KenyaLocationsExample\Selection;
use KenyaLocationsExample\Shipping\PackageLocation;
use PHPUnit\Framework\TestCase;

final class PackageLocationTest extends TestCase
{
    public function testStoresThePlaceAtPackageLevelNotInsideDestination(): void
    {
        $packages = PackageLocation::inject([
            ['destination' => ['country' => 'US', 'state' => 'CA'], 'contents' => []],
        ]);

        // WooCommerce formats `destination` as an address; a nested array there fatals.
        $this->assertSame(['country' => 'US', 'state' => 'CA'], $packages[0]['destination']);
        $this->assertArrayHasKey(PackageLocation::KEY, $packages[0]);
    }

    public function testNonKenyanDestinationHasNoPlace(): void
    {
        $packages = PackageLocation::inject([['destination' => ['country' => 'UG', 'state' => '']]]);

        $this->assertTrue(PackageLocation::selection($packages[0])->isEmpty());
    }

    public function testReadsTheInjectedPlaceBack(): void
    {
        $package = [PackageLocation::KEY => Selection::fromNames('Nairobi', 'Karen', 'Hardy')->toMeta()];

        $selection = PackageLocation::selection($package);
        $this->assertSame('Nairobi / Karen / Hardy', $selection->formatted());
    }
}
