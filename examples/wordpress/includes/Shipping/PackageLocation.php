<?php

declare(strict_types=1);

namespace KenyaLocationsExample\Shipping;

use KenyaLocationsExample\Selection;
use KenyaLocationsExample\WooCommerce\BlockCheckoutFields;

/**
 * Reads the customer's County → Location → Area for a shipping package.
 *
 * The county comes from the package destination's State. Location and Area come from:
 *  - the classic checkout form (`shipping_kenya[...]` / `billing_kenya[...]`, which
 *    WooCommerce posts on every checkout refresh as `post_data`), or
 *  - the Checkout block's additional fields stored on the customer.
 */
final class PackageLocation
{
    public const KEY = 'kenya_locations';

    /**
     * Put the chosen place on each package so rates recalculate when it changes
     * (WooCommerce caches rates by a hash of the whole package).
     *
     * @param array<int|string, array<string, mixed>> $packages
     * @return array<int|string, array<string, mixed>>
     */
    public static function inject(array $packages): array
    {
        foreach ($packages as $i => $package) {
            $selection = self::fromDestination($package['destination'] ?? []);
            // Package level, not inside `destination`: WooCommerce formats the destination
            // as an address and chokes on a nested array.
            $packages[$i][self::KEY] = $selection->toMeta();
        }

        return $packages;
    }

    /** @param array<string, mixed> $package */
    public static function selection(array $package): Selection
    {
        $stored = $package[self::KEY] ?? null;

        return is_array($stored)
            ? Selection::fromMeta($stored)
            : self::fromDestination($package['destination'] ?? []);
    }

    /** @param array<string, mixed> $destination */
    private static function fromDestination(array $destination): Selection
    {
        if (($destination['country'] ?? '') !== 'KE') {
            return Selection::empty();
        }

        $county = BlockCheckoutFields::countyFromState((string) ($destination['state'] ?? ''));
        if ($county === null) {
            return Selection::empty();
        }

        [$locality, $area] = self::classicPost() ?? self::blockCustomer($county);

        return Selection::fromNames($county, $locality, $area);
    }

    /** @return array{0: ?string, 1: ?string}|null */
    private static function classicPost(): ?array
    {
        $post = [];
        if (isset($_POST['post_data']) && is_string($_POST['post_data'])) { // phpcs:ignore WordPress.Security.NonceVerification
            parse_str(wp_unslash($_POST['post_data']), $post); // phpcs:ignore WordPress.Security.NonceVerification
        } else {
            $post = wp_unslash($_POST); // phpcs:ignore WordPress.Security.NonceVerification
        }

        // Ship-to-different-address ticked => the shipping group, otherwise billing.
        $group = !empty($post['ship_to_different_address']) ? 'shipping_kenya' : 'billing_kenya';
        $raw = $post[$group] ?? null;
        if (!is_array($raw)) {
            return null;
        }

        $locality = isset($raw['locality']) && is_string($raw['locality']) ? sanitize_text_field($raw['locality']) : null;
        $area = isset($raw['area']) && is_string($raw['area']) ? sanitize_text_field($raw['area']) : null;

        return [$locality, $area];
    }

    /** @return array{0: ?string, 1: ?string} */
    private static function blockCustomer(string $countyCode): array
    {
        if (!function_exists('WC') || WC()->customer === null) {
            return [null, null];
        }

        $locality = WC()->customer->get_meta('_wc_shipping/' . BlockCheckoutFields::fieldId('locality', $countyCode));
        $area = WC()->customer->get_meta('_wc_shipping/' . BlockCheckoutFields::fieldId('area', $countyCode));

        $area = is_string($area) && str_contains($area, '|') ? explode('|', $area, 2)[1] : null;

        return [is_string($locality) && $locality !== '' ? $locality : null, $area];
    }
}
