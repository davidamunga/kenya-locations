<?php

declare(strict_types=1);

namespace KenyaLocationsExample\Shipping;

use WC_Shipping_Method;

/**
 * "Delivery by location": rates per county, locality or area, set per shipping zone.
 */
final class LocationShippingMethod extends WC_Shipping_Method
{
    public const ID = 'kenya_locations';

    public function __construct($instance_id = 0)
    {
        parent::__construct($instance_id);

        $this->id = self::ID;
        $this->instance_id = absint($instance_id);
        $this->method_title = __('Delivery by location', 'kenya-locations');
        $this->method_description = __(
            'Charge delivery by county, locality or area. The most specific rule wins.',
            'kenya-locations',
        );
        $this->supports = ['shipping-zones', 'instance-settings', 'instance-settings-modal'];

        $this->init();
    }

    public function init(): void
    {
        $saved = get_option($this->get_instance_option_key(), []);
        $this->instance_form_fields = self::fields(is_array($saved) ? (string) ($saved['rates'] ?? '') : '');
        $this->init_settings();
        $this->title = (string) $this->get_option('title', __('Delivery', 'kenya-locations'));
        $this->tax_status = (string) $this->get_option('tax_status', 'taxable');
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function fields(string $rates): array
    {
        $errors = RateTable::fromText($rates)->errors();
        $help = __(
            "One rule per line: \"county: Nairobi = 300\", \"locality: Karen = 250\", \"area: Karen/Hardy = free\". Use a number, free or unavailable. Lines starting with # are notes.",
            'kenya-locations',
        );
        if ($errors !== []) {
            $help .= ' ' . __('Fix these lines:', 'kenya-locations') . ' ' . implode(' ', $errors);
        }

        return [
            'title' => [
                'title' => __('Method title', 'kenya-locations'),
                'type' => 'text',
                'default' => __('Delivery', 'kenya-locations'),
                'desc_tip' => true,
                'description' => __('Shown to the customer at checkout.', 'kenya-locations'),
            ],
            'tax_status' => [
                'title' => __('Tax status', 'kenya-locations'),
                'type' => 'select',
                'default' => 'taxable',
                'options' => [
                    'taxable' => __('Taxable', 'kenya-locations'),
                    'none' => _x('None', 'Tax status', 'kenya-locations'),
                ],
            ],
            'rates' => [
                'title' => __('Rates', 'kenya-locations'),
                'type' => 'textarea',
                'default' => "county: Nairobi = 300\nlocality: Karen = 250\narea: Karen/Hardy = free",
                'css' => 'width:100%;min-height:160px;font-family:monospace;',
                'description' => $help,
            ],
            'fallback' => [
                'title' => __('Other places', 'kenya-locations'),
                'type' => 'select',
                'default' => 'none',
                'options' => [
                    'none' => __('No delivery', 'kenya-locations'),
                    'cost' => __('Charge the fallback cost', 'kenya-locations'),
                ],
                'description' => __('What to do when no rule matches the customer’s place.', 'kenya-locations'),
            ],
            'fallback_cost' => [
                'title' => __('Fallback cost', 'kenya-locations'),
                'type' => 'price',
                'default' => '',
                'placeholder' => '0',
                'desc_tip' => true,
                'description' => __('Used when “Other places” charges the fallback cost.', 'kenya-locations'),
            ],
        ];
    }

    /**
     * @param array<string, mixed> $package
     */
    public function calculate_shipping($package = []): void
    {
        $selection = PackageLocation::selection($package);
        $table = RateTable::fromText((string) $this->get_option('rates'));
        $rate = $table->lookup($selection);

        $cost = null;
        if ($rate !== null) {
            $cost = $rate->cost;
        } elseif ($this->get_option('fallback') === 'cost') {
            $cost = (float) wc_format_decimal((string) $this->get_option('fallback_cost', '0'));
        }

        if ($cost === null) {
            return;
        }

        $this->add_rate([
            'id' => $this->get_rate_id(),
            'label' => $this->title,
            'cost' => $cost,
            'package' => $package,
        ]);
    }
}
