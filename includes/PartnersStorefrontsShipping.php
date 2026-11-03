<?php

if (!defined('ABSPATH')) {
    exit;
}

class PartnersStorefrontsShipping extends WC_Shipping_Method
{
    public $id = PartnersStorefrontsConfig::SHIPPING_METHOD_ID;
    public $method_title = 'Partners Storefronts Shipping';
    public $method_description = 'Partners Storefronts Shipping';

    public $supports = ['settings'];

    const WOO_TRUE = 'yes';
    const WOO_FALSE = 'no';
    const DEFAULT_ENABLED = self::WOO_TRUE;
    const DEFAULT_OVERRIDE = self::WOO_TRUE;
    const VENDOR_FULFILLED = 'partners_storefronts';
    const VENDOR_WOO = 'woo';
    const FULFILLED_BY_STORELINK = 'fulfilled_by_partners_storefronts';
    const SHIPPING_TTL = 3600;

    private $shipping_enabled;
    private $shipping_override;
    private $enable_live_rates;
    private $is_fulfilled_by_partners_storefronts;
    private $log;

    /** @var PartnersStorefrontsShippingApiClient */
    private $shippingClient;

    public static function init()
    {
        new self();

        if (!get_transient('partners_storefronts_clean_live_rates')) {
            self::cleanInvalidCache();
        }
    }

    protected static function cleanInvalidCache()
    {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time cleanup of legacy shipping rate transients.
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
            '%' . $wpdb->esc_like('partners-storefronts-live-rates-') . '%'
        ));
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time cleanup of legacy shipping rate transients.
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
            '%' . $wpdb->esc_like('partners-storefronts-flat-rates-') . '%'
        ));

        set_transient('partners_storefronts_clean_live_rates', 1);
    }

    public function __construct()
    {
        parent::__construct();

        $this->method_title = PartnersStorefrontsConfig::MENU_TITLE . ' Shipping';
        $this->init_settings();
        $this->shippingClient = PartnersStorefrontsApiClientFactory::create();

        $this->title = $this->settings['title'] ?? $this->method_title;
        $this->method_description = sprintf(
            /* translators: %s: brand name */
            __('Calculate shipping rates based on %s shipping costs.', 'partners-storefronts-integration-for-woocommerce'),
            PartnersStorefrontsConfig::MENU_TITLE
        );
        $this->shipping_enabled = $this->settings['enabled'] ?? self::DEFAULT_ENABLED;
        $this->shipping_override = $this->settings['override_defaults'] ?? self::DEFAULT_OVERRIDE;
        $this->enable_live_rates = $this->settings['enable_live_rates'] ?? self::WOO_FALSE;
        $this->is_fulfilled_by_partners_storefronts = false;

        $this->init_form_fields();
        $this->register_hooks();
    }

    public function init_form_fields()
    {
        $this->form_fields = [
            'enabled' => [
                'title' => sprintf(
                    /* translators: %s: brand name */
                    __('%s shipping method', 'partners-storefronts-integration-for-woocommerce'),
                    PartnersStorefrontsConfig::MENU_TITLE
                ),
                'type' => 'checkbox',
                'label' => __('Enable', 'partners-storefronts-integration-for-woocommerce'),
                'default' => self::DEFAULT_ENABLED,
            ],
            'enable_live_rates' => [
                'title' => sprintf(
                    /* translators: %s: brand name */
                    __('%s live shipping rates', 'partners-storefronts-integration-for-woocommerce'),
                    PartnersStorefrontsConfig::MENU_TITLE
                ),
                'type' => 'checkbox',
                'label' => __('Enable', 'partners-storefronts-integration-for-woocommerce'),
                'default' => self::WOO_FALSE,
            ],
            'override_defaults' => [
                'title' => __('Woocommerce rates', 'partners-storefronts-integration-for-woocommerce'),
                'type' => 'checkbox',
                'label' => sprintf(
                    /* translators: %s: brand name */
                    __('Disable standard Woocommerce rates for products fulfilled by %s', 'partners-storefronts-integration-for-woocommerce'),
                    PartnersStorefrontsConfig::MENU_TITLE
                ),
                'default' => self::DEFAULT_OVERRIDE,
            ],
        ];
    }

    public function register_hooks()
    {
        add_action("woocommerce_update_options_shipping_{$this->id}", [$this, 'process_admin_options']);
        add_filter('woocommerce_load_shipping_methods', [$this, 'load_shipping_methods']);
        add_filter('woocommerce_shipping_methods', [$this, 'filter_shipping_methods']);
        add_filter('woocommerce_cart_shipping_packages', [$this, 'cart_shipping_packages']);
    }

    public function calculate_shipping($package = [])
    {
        if (isset($package[self::FULFILLED_BY_STORELINK]) && $package[self::FULFILLED_BY_STORELINK] === true) {
            foreach ($package['partners_storefronts_shipping_rate'] as $rate) {
                $this->id = PartnersStorefrontsConfig::SHIPPING_METHOD_ID . '_' . $rate['service_code'];
                $this->add_rate([
                    'id' => PartnersStorefrontsConfig::SHIPPING_METHOD_ID . '_' . $rate['service_code'],
                    'label' => $rate['service_name'],
                    'cost' => $rate['total_price'],
                    'calc_tax' => 'per_order',
                ]);
                $this->id = PartnersStorefrontsConfig::SHIPPING_METHOD_ID;
            }
        }
    }

    public function filter_shipping_methods($methods)
    {
        return ($this->shipping_override === self::WOO_TRUE
            && $this->is_fulfilled_by_partners_storefronts === true
            && version_compare(WC()->version, '2.6', '<'))
            ? []
            : $methods;
    }

    public function cart_shipping_packages($packages = [])
    {
        if ($this->shipping_enabled !== self::WOO_TRUE) {
            return $packages;
        }

        $splitVendors = [
            self::VENDOR_FULFILLED => [],
            self::VENDOR_WOO => [],
        ];

        $ratesRequest = [
            'products' => [],
            'destination' => [],
            'currency' => get_woocommerce_currency(),
            'lang' => get_locale(),
        ];

        foreach ($packages as $package) {
            foreach ($package['contents'] as $cartItem) {
                if (isset($cartItem['data'])) {
                    /** @var WC_Product_Variation $productVariation */
                    $productVariation = $cartItem['data'];
                    if ($productVariation->needs_shipping()) {
                        $ratesRequest['products'][] = [
                            'id' => $productVariation->get_id(),
                            'quantity' => $cartItem['quantity'],
                            'parent_id' => $productVariation->get_parent_id() ?? '',
                            'sku' => $productVariation->get_sku() ?? '',
                        ];
                    }
                }
            }
            $ratesRequest['destination'] = $package['destination'];
        }

        if (empty($ratesRequest['destination']['country'])) {
            return $packages;
        }

        if ($this->enable_live_rates === self::WOO_TRUE) {
            $key = 'partners-storefronts-live-rates-' . md5(json_encode($ratesRequest));
            $ratesResponse = get_transient($key);
            if (!$ratesResponse) {
                $ratesResponse = $this->shippingClient->calculate_live_rates($ratesRequest);
                set_transient($key, $ratesResponse, self::SHIPPING_TTL);
            }
        } else {
            $key = 'partners-storefronts-flat-rates-' . md5(json_encode($ratesRequest));
            $ratesResponse = get_transient($key);
            if (!$ratesResponse) {
                $ratesResponse = $this->shippingClient->calculate_flat_rates($ratesRequest);
                set_transient($key, $ratesResponse, self::SHIPPING_TTL);
            }
        }

        if (empty($ratesResponse['products'])) {
            return $packages;
        }

        foreach ($packages as $package) {
            foreach ($package['contents'] as $itemKey => $cartItem) {
                /** @var WC_Product_Variation $productVariation */
                $productVariation = $cartItem['data'];

                if (in_array($productVariation->get_id(), $ratesResponse['products'])) {
                    $splitVendors[self::VENDOR_FULFILLED]['items'][$itemKey] = $cartItem;
                    $splitVendors[self::VENDOR_FULFILLED]['partners_storefronts_shipping_rate'] = $ratesResponse['rates'];
                } else {
                    $splitVendors[self::VENDOR_WOO]['items'][$itemKey] = $cartItem;
                }
            }
        }

        $splitPackages = [];
        foreach ($packages as $package) {
            foreach ($splitVendors as $vendor => $info) {
                if (!count($info)) {
                    continue;
                }

                $splitPackage = $package;
                $splitPackage['contents_cost'] = 0;
                $splitPackage['contents'] = [];
                if ($vendor === self::VENDOR_FULFILLED) {
                    $splitPackage[self::FULFILLED_BY_STORELINK] = true;
                    $splitPackage['partners_storefronts_shipping_rate'] = $info['partners_storefronts_shipping_rate'];
                }

                foreach ($info['items'] as $key => $item) {
                    $splitPackage['contents'][$key] = $item;
                }

                $splitPackages[] = $splitPackage;
            }
        }

        return $splitPackages;
    }

    public function load_shipping_methods($package = [])
    {
        $this->is_fulfilled_by_partners_storefronts = false;

        if (!$package) {
            WC()->shipping()->register_shipping_method($this);

            return;
        }

        if ($this->enabled === self::WOO_FALSE) {
            return;
        }

        if (isset($package[self::FULFILLED_BY_STORELINK]) && $package[self::FULFILLED_BY_STORELINK] === true) {
            if ($this->shipping_override === self::WOO_TRUE) {
                WC()->shipping()->unregister_shipping_methods();
            }

            $this->is_fulfilled_by_partners_storefronts = true;
            WC()->shipping()->register_shipping_method($this);
        }
    }

    private function log($message, $level = 'info')
    {
        if (is_null($this->log)) {
            $this->log = wc_get_logger();
        }

        $this->log->log($level, $message, ['source' => PartnersStorefrontsConfig::APP_HANDLE]);
    }
}
