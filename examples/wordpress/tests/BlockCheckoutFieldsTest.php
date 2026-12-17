<?php

declare(strict_types=1);

namespace KenyaLocationsExample\Tests;

use KenyaLocationsExample\WooCommerce\BlockCheckoutFields;
use PHPUnit\Framework\TestCase;

final class BlockCheckoutFieldsTest extends TestCase
{
    public function testFieldsAreShownForKenyaOnly(): void
    {
        $address = BlockCheckoutFields::visibleInKenya()['properties']['customer']['properties']['address'];

        $this->assertSame('KE', $address['properties']['country']['const']);
        $this->assertSame(['country'], $address['required']);
    }
}
