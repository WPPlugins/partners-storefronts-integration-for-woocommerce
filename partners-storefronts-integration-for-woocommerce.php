<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Plugin Name: Partners Storefronts Integration for WooCommerce
 * Plugin URI: https://www.storefrontsconnect.com/
 * Description: This plugin helps to connect your WooCommerce store with Partners Storefronts .
 * Version: 1.0.3
 * Requires Plugins: woocommerce
 * Author: Gelato
 * Author URI: https://gelato.com
 * License: GPLv2 or later
 * Text Domain: partners-storefronts-integration-for-woocommerce
 */

define('PARTNERS_STOREFRONTS_VERSION', '1.0.3');
define('PARTNERS_STOREFRONTS_MINIMUM_WP_VERSION', '4.7');

if (!function_exists('add_action')) {
    echo 'Hi there!  I\'m just a plugin, not much I can do when called directly.';
    exit;
}

if (!defined('PARTNERS_STOREFRONTS_PLUGIN_DIR')) {
    define('PARTNERS_STOREFRONTS_PLUGIN_DIR', plugin_dir_path(__FILE__));
}

// Deactivation runs while this file is loaded. Uninstall uses uninstall.php so it
// does not depend on this file, and does not rewrite the uninstall_plugins option.
require_once PARTNERS_STOREFRONTS_PLUGIN_DIR . 'includes/PartnersStorefrontsConfig.php';
require_once PARTNERS_STOREFRONTS_PLUGIN_DIR . 'includes/Connector/PartnersStorefrontsConnector.php';
require_once PARTNERS_STOREFRONTS_PLUGIN_DIR . 'includes/PartnersStorefrontsMain.php';

register_deactivation_hook(__FILE__, ['PartnersStorefrontsMain', 'reset_connection']);

class PartnersStorefrontsPlugin
{
    public function __construct()
    {
        add_action('plugins_loaded', [$this, 'init']);
    }

    public function init()
    {
        if (!class_exists('WC_Integration')) {
            add_action('admin_notices', [$this, 'woocommerce_missing_notice']);

            return;
        }

        require_once PARTNERS_STOREFRONTS_PLUGIN_DIR . 'includes/Pages/PartnersStorefrontsPageFactory.php';
        require_once PARTNERS_STOREFRONTS_PLUGIN_DIR . 'includes/Pages/PartnersStorefrontsPage.php';
        require_once PARTNERS_STOREFRONTS_PLUGIN_DIR . 'includes/Pages/PartnersStorefrontsMainPage.php';
        require_once PARTNERS_STOREFRONTS_PLUGIN_DIR . 'includes/Pages/PartnersStorefrontsStatusPage.php';
        require_once PARTNERS_STOREFRONTS_PLUGIN_DIR . 'includes/StatusChecker/PartnersStorefrontsStatusChecker.php';
        require_once PARTNERS_STOREFRONTS_PLUGIN_DIR . 'includes/PartnersStorefrontsApiClientFactory.php';
        require_once PARTNERS_STOREFRONTS_PLUGIN_DIR . 'includes/PartnersStorefrontsOrderLocale.php';
        require_once PARTNERS_STOREFRONTS_PLUGIN_DIR . 'includes/PartnersStorefrontsRequestSigner.php';
        require_once PARTNERS_STOREFRONTS_PLUGIN_DIR . 'includes/PartnersStorefrontsShipping.php';
        require_once PARTNERS_STOREFRONTS_PLUGIN_DIR . 'includes/PartnersStorefrontsShippingApiClient.php';

        PartnersStorefrontsMain::init();
        PartnersStorefrontsShipping::init();
        PartnersStorefrontsOrderLocale::init();
    }

    public static function get_asset_path()
    {
        return trailingslashit(plugin_dir_url(__FILE__)) . 'assets/';
    }

    public function woocommerce_missing_notice()
    {
        if (!current_user_can('activate_plugins')) {
            return;
        }

        printf(
            '<div class="notice notice-error"><p>%s</p></div>',
            esc_html__(
                'Partners Storefronts Integration for WooCommerce requires WooCommerce to be installed and active.',
                'partners-storefronts-integration-for-woocommerce'
            )
        );
    }
}

new PartnersStorefrontsPlugin();
