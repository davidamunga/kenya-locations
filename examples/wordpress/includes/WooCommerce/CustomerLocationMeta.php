<?php

declare(strict_types=1);

namespace KenyaLocationsExample\WooCommerce;

use KenyaLocationsExample\Selection;

/**
 * How a customer's saved Location and Area are stored.
 *
 * It is the same storage the Checkout block uses for its additional fields
 * (`_wc_billing/kenya-locations/locality-047`, with the area as `Locality|Area`), so an address
 * saved from My Account, the classic checkout or the block checkout works in all three.
 * The county is not stored here: it is the address's WooCommerce State.
 */
final class CustomerLocationMeta
{
    private const NS = 'kenya-locations';

    /** @param 'billing'|'shipping' $group */
    public static function prefix(string $group): string
    {
        return '_wc_' . $group . '/' . self::NS . '/';
    }

    /**
     * @param 'billing'|'shipping' $group
     * @param 'locality'|'area' $kind
     */
    public static function key(string $group, string $kind, string $countyCode): string
    {
        return self::prefix($group) . $kind . '-' . $countyCode;
    }

    /** @param 'billing'|'shipping' $group */
    public static function isOurs(string $group, string $key): bool
    {
        return str_starts_with($key, self::prefix($group));
    }

    /**
     * The saved Location and Area for a county, from a flat key => value map of customer meta.
     *
     * @param array<string, mixed> $meta
     * @param 'billing'|'shipping' $group
     * @return array{0: ?string, 1: ?string}
     */
    public static function read(array $meta, string $group, string $countyCode): array
    {
        $locality = $meta[self::key($group, 'locality', $countyCode)] ?? null;
        $area = $meta[self::key($group, 'area', $countyCode)] ?? null;

        $locality = is_string($locality) && $locality !== '' ? $locality : null;
        $area = is_string($area) && str_contains($area, '|') ? explode('|', $area, 2)[1] : null;

        return [$locality, $area === '' ? null : $area];
    }

    /**
     * The meta to store for a selection (empty when nothing is chosen).
     *
     * @param 'billing'|'shipping' $group
     * @return array<string, string>
     */
    public static function toMeta(string $group, Selection $selection): array
    {
        if ($selection->countyCode === null || $selection->localityName === null) {
            return [];
        }

        $meta = [self::key($group, 'locality', $selection->countyCode) => $selection->localityName];
        if ($selection->areaName !== null) {
            $meta[self::key($group, 'area', $selection->countyCode)] = $selection->localityName . '|' . $selection->areaName;
        }

        return $meta;
    }
}
