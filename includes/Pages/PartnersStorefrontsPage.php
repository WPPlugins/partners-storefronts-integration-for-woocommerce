<?php

if (!defined('ABSPATH')) {
    exit;
}

class PartnersStorefrontsPage
{
    const PAGE_ID_MAIN = 'main';
    const PAGE_ID_STATUS = 'status';

    public static function get_requested_admin_tab(): string
    {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only admin tab navigation.
        if (!empty($_GET['tab'])) {
            return sanitize_text_field(wp_unslash($_GET['tab']));
        }
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        return self::PAGE_ID_MAIN;
    }

    protected $page;
    protected $variables = [];

    public static function get_tabs(): array
    {
        return [
            'main' => [
                'id' => '',
                'handler' => 'PartnersStorefrontsMain',
                'name' => __('Home', 'partners-storefronts-integration-for-woocommerce'),
            ],
            'status' => [
                'id' => 'status',
                'handler' => 'PartnersStorefrontsStatus',
                'name' => __('Status', 'partners-storefronts-integration-for-woocommerce'),
            ],
        ];
    }

    public function view()
    {
        $this->render_page($this->page, $this->variables);
    }

    private function render_page($page, $variables = [])
    {
        $this->load_template('header', ['tabs' => self::get_tabs()]);
        $this->load_template($page, $variables);
        $this->load_template('footer');
    }

    private function load_template($name, $variables = [])
    {
        if (!empty($variables)) {
            extract($variables);
        }

        $filename = plugin_dir_path(__FILE__) . '../../templates/' . $name . '.php';
        if (file_exists($filename)) {
            include $filename;
        }
    }
}
