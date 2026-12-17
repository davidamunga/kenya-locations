<?php

declare(strict_types=1);

namespace KenyaLocationsExample\WooCommerce;

use KenyaLocationsExample\Fields\CascadingSelect;
use KenyaLocationsExample\Plugin;
use KenyaLocationsExample\Selection;
use WC_Customer;

/**
 * Saved addresses: My Account → Addresses, and the classic checkout for logged-in customers.
 * Stored the way the Checkout block stores its fields, see CustomerLocationMeta.
 */
final class CustomerAddress
{
    public static function boot(): void
    {
        add_action('woocommerce_after_edit_address_form_billing', [self::class, 'renderBilling']);
        add_action('woocommerce_after_edit_address_form_shipping', [self::class, 'renderShipping']);
        add_filter('woocommerce_address_to_edit', [self::class, 'hideNativeFields'], 99, 2);
        add_action('woocommerce_checkout_update_customer', [self::class, 'saveFromCheckout'], 10, 2);
    }

    public static function renderBilling(): void
    {
        self::render('billing');
    }

    public static function renderShipping(): void
    {
        self::render('shipping');
    }

    /** @param 'billing'|'shipping' $group */
    public static function render(string $group): void
    {
        Plugin::enqueueAssets();

        echo '<div class="kenya-locations-checkout kenya-locations-checkout--' . esc_attr($group) . '">';
        CascadingSelect::render(CheckoutFields::selectArgs($group, self::savedSelection($group)) + ['wc_prefix' => '_wc_' . $group . '/']);
        echo '</div>';
    }

    /**
     * The customer's saved place for an address, or empty (guests, other countries, nothing saved).
     *
     * @param 'billing'|'shipping' $group
     */
    public static function savedSelection(string $group, ?WC_Customer $customer = null): Selection
    {
        $customer ??= function_exists('WC') ? WC()->customer : null;
        if (!$customer instanceof WC_Customer || $customer->get_id() === 0) {
            return Selection::empty();
        }

        $country = $group === 'shipping' ? $customer->get_shipping_country() : $customer->get_billing_country();
        $state = $group === 'shipping' ? $customer->get_shipping_state() : $customer->get_billing_state();
        $county = $country === 'KE' ? BlockCheckoutFields::countyFromState((string) $state) : null;
        if ($county === null) {
            return Selection::empty();
        }

        $meta = [];
        foreach ($customer->get_meta_data() as $item) {
            $meta[$item->key] = $item->value;
        }
        [$locality, $area] = CustomerLocationMeta::read($meta, $group, $county, (string) $state);

        return Selection::fromNames($county, $locality, $area);
    }

    /**
     * WooCommerce adds the Checkout block's Location and Area fields to the account address form
     * once a county is saved. The cascading field replaces them (it posts the same names), so
     * hide those.
     *
     * @param array<string, mixed> $address
     * @return array<string, mixed>
     */
    public static function hideNativeFields(array $address, string $addressType): array
    {
        $prefix = CustomerLocationMeta::prefix($addressType === 'shipping' ? 'shipping' : 'billing');
        foreach (array_keys($address) as $key) {
            if (is_string($key) && str_starts_with($key, $prefix)) {
                unset($address[$key]);
            }
        }

        return $address;
    }

    /** @param array<string, mixed> $data */
    public static function saveFromCheckout(WC_Customer $customer, array $data): void
    {
        self::store($customer, 'billing');
        // Only when the shopper filled in a separate shipping address.
        if (!empty($data['ship_to_different_address'])) {
            self::store($customer, 'shipping');
        }
    }

    /** @param 'billing'|'shipping' $group */
    private static function store(WC_Customer $customer, string $group): void
    {
        $state = $group === 'shipping' ? $customer->get_shipping_state() : $customer->get_billing_state();
        $selection = CheckoutFields::selectionFromPost($group . '_kenya', (string) $state);

        foreach ($customer->get_meta_data() as $item) {
            if (CustomerLocationMeta::isOurs($group, $item->key)) {
                $customer->delete_meta_data($item->key);
            }
        }
        $stateCode = BlockCheckoutFields::stateCode((string) $selection->countyCode) ?? (string) $state;
        foreach (CustomerLocationMeta::toMeta($group, $selection, $stateCode) as $key => $value) {
            $customer->update_meta_data($key, $value);
        }
    }
}
