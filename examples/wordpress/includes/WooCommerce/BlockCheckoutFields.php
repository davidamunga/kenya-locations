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
        add_action('wp_enqueue_scripts', [self::class, 'enqueueFilter']);
    }

    /**
     * Two fields, one Location and one Area, each listing every county's options. A pair per
     * county (94 fields) made placing an order time out on WooCommerce older than 11.2. The
     * browser narrows the lists to the chosen State (block-location-filter.js); the server only
     * keeps a Location or Area that belongs to the State, so a wrong pair is dropped.
     */
    public static function register(): void
    {
        if (!function_exists('woocommerce_register_additional_checkout_field')) {
            return;
        }

        $query = Plugin::query();
        $localities = [];
        $areas = [];
        foreach ($query->counties() as $county) {
            $state = self::stateCode($county->code);
            if ($state === null) {
                continue;
            }
            foreach ($query->localitiesInCounty($county->code) as $locality) {
                $localities[] = [
                    'value' => CustomerLocationMeta::encodeLocality($state, $locality->name),
                    'label' => $locality->name,
                ];
                foreach ($query->areasInLocality($locality->name, $county->code) as $area) {
                    $areas[] = [
                        'value' => CustomerLocationMeta::encodeArea($state, $locality->name, $area->name),
                        'label' => $area->name . ' (' . $locality->name . ')',
                    ];
                }
            }
        }

        $inKenya = self::visibleInKenya();

        woocommerce_register_additional_checkout_field([
            'id' => self::NS . '/locality',
            'label' => __('Location', 'kenya-locations'),
            'location' => 'address',
            'type' => 'select',
            'options' => $localities,
            'required' => $inKenya,
            'hidden' => ['not' => $inKenya] + ['type' => 'object'],
        ]);

        woocommerce_register_additional_checkout_field([
            'id' => self::NS . '/area',
            'label' => __('Area', 'kenya-locations'),
            'location' => 'address',
            'type' => 'select',
            'options' => $areas,
            'required' => false,
            'hidden' => ['not' => $inKenya] + ['type' => 'object'],
        ]);
    }

    public static function enqueueFilter(): void
    {
        if (!function_exists('is_checkout') || !is_checkout()) {
            return;
        }

        wp_enqueue_script(
            'kenya-locations-block-filter',
            Plugin::url('assets') . '/js/block-location-filter.js',
            [],
            Plugin::VERSION,
            true,
        );
    }

    public static function mirrorToOrder(WC_Order $order): void
    {
        foreach (['billing', 'shipping'] as $group) {
            $state = (string) ($group === 'billing' ? $order->get_billing_state() : $order->get_shipping_state());
            $county = self::countyFromState($state);
            if ($county === null) {
                continue;
            }

            $meta = [];
            foreach (['locality', 'area'] as $kind) {
                $key = CustomerLocationMeta::key($group, $kind);
                $meta[$key] = $order->get_meta($key);
            }
            [$locality, $area] = CustomerLocationMeta::read($meta, $group, $county, $state);

            $selection = Selection::fromNames($county, $locality, $area);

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

        // A field left empty is stored as an empty row; keep only what was chosen.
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

    /** @return array<string, mixed> JSON-schema: the address country is Kenya. */
    public static function visibleInKenya(): array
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
                            ],
                            'required' => ['country'],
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
