<?php

if (!defined('ABSPATH')) {
    exit;
}

class PartnersStorefrontsMain
{
    public static function init()
    {
        $partnersStorefrontsMain = new PartnersStorefrontsMain();
        $partnersStorefrontsMain->create();
    }

    public function create()
    {
        add_action('admin_init', [$this, 'maybe_handle_plugin_reset']);
        add_action('admin_menu', [$this, 'add_main_menu']);
        add_action('admin_enqueue_scripts', [$this, 'add_styles']);
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Hook name is PartnersStorefrontsConfig::RESET_ACTION.
        add_action(PartnersStorefrontsConfig::RESET_ACTION, [$this, 'reset_connection']);
        add_action('rest_api_init', function () {
            register_rest_route('wc/v3', PartnersStorefrontsConfig::REST_RESET_ROUTE, [
                'methods' => WP_REST_Server::CREATABLE,
                'callback' => [$this, 'reset_connection_endpoint'],
                'permission_callback' => [$this, 'check_permission'],
            ]);
        });
    }

    public function maybe_handle_plugin_reset()
    {
        if (!isset($_GET['page']) || !isset($_GET['reset_plugin'])) {
            return;
        }

        if (sanitize_text_field(wp_unslash($_GET['page'])) !== PartnersStorefrontsConfig::MENU_SLUG) {
            return;
        }

        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Sorry, you are not allowed to reset this plugin.', 'partners-storefronts-integration-for-woocommerce'));
        }

        check_admin_referer('partners_storefronts_reset_plugin');

        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Hook name is PartnersStorefrontsConfig::RESET_ACTION.
        do_action(PartnersStorefrontsConfig::RESET_ACTION);

        wp_safe_redirect(
            add_query_arg(
                [
                    'page' => PartnersStorefrontsConfig::MENU_SLUG,
                    'tab' => PartnersStorefrontsPage::PAGE_ID_STATUS,
                ],
                admin_url('admin.php')
            )
        );
        exit;
    }

    public function add_main_menu()
    {
        add_menu_page(
            __('Dashboard', 'partners-storefronts-integration-for-woocommerce'),
            PartnersStorefrontsConfig::MENU_TITLE,
            'manage_options',
            PartnersStorefrontsConfig::MENU_SLUG,
            [PartnersStorefrontsMain::class, 'tab_routing'],
            PartnersStorefrontsPlugin::get_asset_path() . 'images/partners-storefronts-menu-icon.svg',
            56
        );
    }

    public function add_styles($hook)
    {
        if ($hook !== 'toplevel_page_' . PartnersStorefrontsConfig::MENU_SLUG) {
            return;
        }

        wp_enqueue_style(
            'partners-storefronts-status',
            plugins_url('../assets/css/status.css', __FILE__),
            [],
            PARTNERS_STOREFRONTS_VERSION
        );

        if ($this->is_status_tab_request()) {
            PartnersStorefrontsStatusPage::enqueue_copy_script();
        }
    }

    private function is_status_tab_request(): bool
    {
        $tab = PartnersStorefrontsPage::get_requested_admin_tab();

        if ($tab === PartnersStorefrontsPage::PAGE_ID_STATUS) {
            return true;
        }

        return $tab === PartnersStorefrontsPage::PAGE_ID_MAIN && !self::check_main_tests();
    }

    public static function reset_connection()
    {
        $connector = new PartnersStorefrontsConnector();
        $connector->resetConnection();
    }

    public function reset_connection_endpoint()
    {
        self::reset_connection();

        return json_encode(['status' => 'ok']);
    }

    public function check_permission()
    {
        if (!wc_rest_check_manager_permissions('webhooks', 'delete')) {
            return new WP_Error(
                'partners_storefronts_cannot_reset',
                __('Sorry, you cannot reset this plugin.', 'partners-storefronts-integration-for-woocommerce'),
                ['status' => rest_authorization_required_code()]
            );
        }

        return true;
    }

    public static function tab_routing()
    {
        $tab = PartnersStorefrontsPage::get_requested_admin_tab();

        if ($tab === PartnersStorefrontsPage::PAGE_ID_MAIN && !self::check_main_tests()) {
            $tab = PartnersStorefrontsPage::PAGE_ID_STATUS;
        }

        $partnersStorefrontsPage = PartnersStorefrontsPageFactory::create($tab);
        $partnersStorefrontsPage->view();
    }

    private static function check_main_tests(): bool
    {
        $connector = new PartnersStorefrontsConnector();
        if ($connector->isConnected()) {
            return true;
        }

        $statusChecker = new PartnersStorefrontsStatusChecker();

        return $statusChecker->get_connection_allowance_test_result();
    }
}
