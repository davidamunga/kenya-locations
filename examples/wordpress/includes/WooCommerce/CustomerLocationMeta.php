<?php

declare(strict_types=1);

namespace KenyaLocationsExample\WooCommerce;

use KenyaLocationsExample\Selection;

/**
 * How a customer's saved Location and Area are stored.
 *
 * It is the same storage the Checkout block uses for its two additional fields
 * (`_wc_billing/kenya-locations/locality` and `.../area`), so an address saved from My Account,
 * the classic checkout or the block checkout works in all three. The county is not stored here:
 * it is the address's WooCommerce State.
 *
 * Both fields list every Location and Area, so each value starts with the State code that
 * narrows the list in the browser and tells counties apart (names repeat across counties):
 * `KE30|Karen` for a Location and `KE30|Karen|Hardy` for an Area.
 *
 * Before version 0.3 there was one pair of fields per county (`locality-047`, with the area as
 * `Karen|Hardy`). Saved addresses and orders in that shape are still read.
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
    public static function key(string $group, string $kind): string
    {
        return self::prefix($group) . $kind;
    }

    /**
     * Every key `read()` looks at for a county, so a caller can fetch them from a customer or order.
     *
     * @param 'billing'|'shipping' $group
     * @return list<string>
     */
    public static function keysFor(string $group, string $countyCode): array
    {
        return [
            self::key($group, 'locality'),
            self::key($group, 'area'),
            self::legacyKey($group, 'locality', $countyCode),
            self::legacyKey($group, 'area', $countyCode),
        ];
    }

    /** The pre-0.3 key, one per county. */
    private static function legacyKey(string $group, string $kind, string $countyCode): string
    {
        return self::prefix($group) . $kind . '-' . $countyCode;
    }

    /** @param 'billing'|'shipping' $group */
    public static function isOurs(string $group, string $key): bool
    {
        return str_starts_with($key, self::prefix($group));
    }

    public static function encodeLocality(string $stateCode, string $locality): string
    {
        return $stateCode . '|' . $locality;
    }

    public static function encodeArea(string $stateCode, string $locality, string $area): string
    {
        return $stateCode . '|' . $locality . '|' . $area;
    }

    /**
     * The Location in a field value, when it belongs to this State.
     */
    public static function decodeLocality(?string $value, string $stateCode): ?string
    {
        if ($value === null || !str_starts_with($value, $stateCode . '|')) {
            return null;
        }
        $locality = substr($value, strlen($stateCode) + 1);

        return $locality === '' ? null : $locality;
    }

    /**
     * The Area in a field value, when it belongs to this State and Location.
     */
    public static function decodeArea(?string $value, string $stateCode, ?string $locality): ?string
    {
        if ($value === null || $locality === null) {
            return null;
        }
        $prefix = $stateCode . '|' . $locality . '|';
        if (!str_starts_with($value, $prefix)) {
            return null;
        }
        $area = substr($value, strlen($prefix));

        return $area === '' ? null : $area;
    }

    /**
     * The saved Location and Area for a county, from a flat key => value map of customer or order meta.
     *
     * @param array<string, mixed> $meta
     * @param 'billing'|'shipping' $group
     * @return array{0: ?string, 1: ?string}
     */
    public static function read(array $meta, string $group, string $countyCode, string $stateCode): array
    {
        $locality = self::decodeLocality(self::string($meta[self::key($group, 'locality')] ?? null), $stateCode);
        if ($locality !== null) {
            return [$locality, self::decodeArea(self::string($meta[self::key($group, 'area')] ?? null), $stateCode, $locality)];
        }

        // Saved before the two-field layout.
        $locality = self::string($meta[self::legacyKey($group, 'locality', $countyCode)] ?? null);
        $area = self::string($meta[self::legacyKey($group, 'area', $countyCode)] ?? null);
        $area = $area !== null && str_contains($area, '|') ? explode('|', $area, 2)[1] : null;

        return [$locality, $area === '' ? null : $area];
    }

    /**
     * The meta to store for a selection (empty when nothing is chosen).
     *
     * @param 'billing'|'shipping' $group
     * @return array<string, string>
     */
    public static function toMeta(string $group, Selection $selection, string $stateCode): array
    {
        if ($selection->countyCode === null || $selection->localityName === null) {
            return [];
        }

        $meta = [self::key($group, 'locality') => self::encodeLocality($stateCode, $selection->localityName)];
        if ($selection->areaName !== null) {
            $meta[self::key($group, 'area')] = self::encodeArea($stateCode, $selection->localityName, $selection->areaName);
        }

        return $meta;
    }

    private static function string(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
