<?php

declare(strict_types=1);

namespace KenyaLocationsExample\WooCommerce;

use KenyaLocationsExample\Plugin;
use KenyaLocationsExample\Selection;
use WC_Order;

/**
 * Kenya location fields for the Checkout *block*, using only WooCommerce's
 * additional-checkout-fields API (no JavaScript build).
 *
 * Select options are static, so the cascade is built from WooCommerce's own
 * conditional visibility: State is the county, and one Location select (and one
 * Area select) is registered per county, each shown only for that county's state.
 */
final class BlockCheckoutFields
{
    public const NS = 'kenya-locations';

    public static function boot(): void
    {
        add_action('woocommerce_init', [self::class, 'register']);
        add_action('woocommerce_store_api_checkout_update_order_meta', [self::class, 'mirrorToOrder']);
        add_action('wp_enqueue_scripts', [self::class, 'enqueueAreaFilter']);
    }

    /** Narrows the Area options to the chosen Location (the block's select options are static). */
    public static function enqueueAreaFilter(): void
    {
        if (!function_exists('is_checkout') || !is_checkout()) {
            return;
        }

        wp_enqueue_script(
            'kenya-locations-block-area-filter',
            Plugin::url('assets') . '/js/block-area-filter.js',
            [],
            Plugin::VERSION,
            true,
        );
    }

    public static function register(): void
    {
        if (!function_exists('woocommerce_register_additional_checkout_field')) {
            return;
        }

        $query = Plugin::query();

        foreach ($query->counties() as $county) {
            $state = self::stateCode($county->code);
            if ($state === null) {
                continue;
            }

            $localities = $query->localitiesInCounty($county->code);
            if ($localities === []) {
                continue;
            }

            $inCounty = self::visibleWhenState($state);

            woocommerce_register_additional_checkout_field([
                'id' => self::fieldId('locality', $county->code),
                'label' => __('Location', 'kenya-locations'),
                'location' => 'address',
                'type' => 'select',
                'options' => array_map(
                    static fn ($l) => ['value' => $l->name, 'label' => $l->name],
                    $localities,
                ),
                'required' => $inCounty,
                'hidden' => ['not' => $inCounty] + ['type' => 'object'],
            ]);

            $areas = [];
            foreach ($localities as $locality) {
                foreach ($query->areasInLocality($locality->name, $county->code) as $area) {
                    $areas[] = [
                        'value' => $locality->name . '|' . $area->name,
                        'label' => $area->name . ' (' . $locality->name . ')',
                    ];
                }
            }

            if ($areas !== []) {
                woocommerce_register_additional_checkout_field([
                    'id' => self::fieldId('area', $county->code),
                    'label' => __('Area', 'kenya-locations'),
                    'location' => 'address',
                    'type' => 'select',
                    'options' => $areas,
                    'required' => false,
                    'hidden' => ['not' => $inCounty] + ['type' => 'object'],
                ]);
            }
        }
    }

    public static function mirrorToOrder(WC_Order $order): void
    {
        foreach (['billing', 'shipping'] as $group) {
            $state = $group === 'billing' ? $order->get_billing_state() : $order->get_shipping_state();
            $county = self::countyFromState((string) $state);
            if ($county === null) {
                continue;
            }

            $prefix = '_wc_' . $group . '/';
            $locality = $order->get_meta($prefix . self::fieldId('locality', $county));
            $areaRaw = $order->get_meta($prefix . self::fieldId('area', $county));
            $area = is_string($areaRaw) && str_contains($areaRaw, '|') ? explode('|', $areaRaw, 2)[1] : null;

            $selection = Selection::fromNames(
                $county,
                is_string($locality) && $locality !== '' ? $locality : null,
                $area,
            );

            $metaPrefix = $group === 'shipping' ? '_kenya_shipping' : '_kenya';
            foreach ([
                '_county' => $selection->countyCode,
                '_county_name' => $selection->countyName,
                '_locality' => $selection->localityName,
                '_area' => $selection->areaName,
            ] as $suffix => $value) {
                if ($value !== null && $value !== '') {
                    $order->update_meta_data($metaPrefix . $suffix, $value);
                }
            }
        }

        // One field per county is registered, so WooCommerce stores an (empty) row for
        // each. Keep only the values that were actually chosen.
        foreach ($order->get_meta_data() as $meta) {
            if (
                str_contains((string) $meta->key, '/' . self::NS . '/')
                && ($meta->value === '' || $meta->value === null)
            ) {
                $order->delete_meta_data((string) $meta->key);
            }
        }

        $order->save();
    }

    public static function fieldId(string $kind, string $countyCode): string
    {
        return self::NS . '/' . $kind . '-' . $countyCode;
    }

    /** @return array<string, mixed> JSON-schema: country is KE and state is $state. */
    public static function visibleWhenState(string $state): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'customer' => [
                    'type' => 'object',
                    'properties' => [
                        'address' => [
                            'type' => 'object',
                            'properties' => [
                                'country' => ['const' => 'KE'],
                                'state' => ['const' => $state],
                            ],
                            'required' => ['country', 'state'],
                        ],
                    ],
                ],
            ],
        ];
    }

    public static function stateCode(string $countyCode): ?string
    {
        static $map;
        if ($map === null) {
            $map = [];
            foreach (WC()->countries->get_states('KE') ?: [] as $code => $label) {
                $county = Plugin::query()->countyFromWooCommerceLabel((string) $label);
                if ($county !== null) {
                    $map[$county->code] = (string) $code;
                }
            }
        }

        return $map[$countyCode] ?? null;
    }

    public static function countyFromState(string $state): ?string
    {
        $label = WC()->countries->get_states('KE')[$state] ?? null;

        return is_string($label) ? Plugin::query()->countyFromWooCommerceLabel($label)?->code : null;
    }
}
