<?php

if (!defined('ABSPATH')) {
    exit;
}

class PartnersStorefrontsStatusPage extends PartnersStorefrontsPage
{
    protected $page = PartnersStorefrontsPage::PAGE_ID_STATUS;

    /**
     * @var PartnersStorefrontsStatusChecker
     */
    private $statusChecker;

    public function __construct(PartnersStorefrontsStatusChecker $statusChecker)
    {
        $this->statusChecker = $statusChecker;
    }

    public static function enqueue_copy_script()
    {
        wp_enqueue_script(
            'partners-storefronts-status-copy',
            PartnersStorefrontsPlugin::get_asset_path() . 'js/status-copy.js',
            [],
            PARTNERS_STOREFRONTS_VERSION,
            true
        );
        wp_localize_script(
            'partners-storefronts-status-copy',
            'partnersStorefrontsStatus',
            [
                'copySuccessMessage' => __('Log is copied.', 'partners-storefronts-integration-for-woocommerce'),
                'copyFailureMessage' => __(
                    'Could not copy automatically. Please select the log text and copy it manually.',
                    'partners-storefronts-integration-for-woocommerce'
                ),
            ]
        );
    }

    public function view()
    {
        $tab = PartnersStorefrontsPage::get_requested_admin_tab();
        $scope = $tab === PartnersStorefrontsPage::PAGE_ID_MAIN
            ? PartnersStorefrontsStatusChecker::TEST_SCOPE_CONNECTION
            : PartnersStorefrontsStatusChecker::TEST_SCOPE_FULL;
        $statusResults = $this->statusChecker->getTestResults($scope);
        $this->variables = [
            'status_results' => $statusResults,
            'status_log' => $this->get_status_log($statusResults),
        ];

        parent::view();
    }

    private function get_status_log(array $statusResults): string
    {
        ob_start();

        echo "##### General settings #####\n";
        foreach ($this->get_general_settings() as $name => $value) {
            echo '* ';
            echo esc_html(str_pad($name, 30) . '=> ' . $value) . "\n";
        }

        echo "\n\n##### Partners Storefronts Status Checklist #####\n";
        foreach ($statusResults as $result) {
            echo '* ';
            echo esc_html(str_pad($result['name'], 30) . '=> ' . $result['status']) . "\n";
        }

        echo "\n\n##### Additional Information #####\n";
        foreach ($this->get_additional_info() as $name => $value) {
            echo '* ';
            echo esc_html(str_pad($name, 30) . '=> ' . $value) . "\n";
        }

        if ((defined('WP_DEBUG') && WP_DEBUG == true)
            && (defined('WP_DEBUG_LOG') && WP_DEBUG_LOG == true)
        ) {
            echo "\n\n##### Wordpress Error log (last 60 entries) #####\n";
            $contents = $this->get_error_log_contents();
            if ($contents) {
                echo esc_html($contents);
            }
        }

        $report = ob_get_contents();
        ob_end_clean();

        return $report;
    }

    public function get_general_settings(): array
    {
        $curlVersion = 'Not found.';
        if (function_exists('curl_version')) {
            $curlVersion = curl_version();
            $curlVersion = $curlVersion['version'] . ', ' . $curlVersion['ssl_version'];
        }

        return [
            'Home Url' => get_option('home'),
            'Site Url' => get_option('siteurl'),
            'WP Version' => get_bloginfo('version'),
            'WP multisite' => is_multisite(),
            'WC Version' => WC()->version,
            'Language' => get_locale(),
            'wp_memory_limit' => wc_let_to_num(WP_MEMORY_LIMIT),
            'memory_limit' => ini_get('memory_limit'),
            'external_object_cache' => wp_using_ext_object_cache(),
            'wp_debug_mode' => (defined('WP_DEBUG') && WP_DEBUG),
            'wp_cron' => !(defined('DISABLE_WP_CRON') && DISABLE_WP_CRON),
            'server_info' => isset($_SERVER['SERVER_SOFTWARE'])
                ? sanitize_text_field(wp_unslash($_SERVER['SERVER_SOFTWARE']))
                : '',
            'php_version' => phpversion(),
            'php_post_max_size' => wc_let_to_num(ini_get('post_max_size')),
            'php_max_execution_time' => (int) ini_get('max_execution_time'),
            'php_max_input_vars' => (int) ini_get('max_input_vars'),
            'max_upload_size' => wp_max_upload_size(),
            'upload_enabled' => ini_get('file_uploads'),
            'curl_version' => $curlVersion,
            'default_timezone' => date_default_timezone_get(),
            'fsockopen_or_curl_enabled' => (function_exists('fsockopen') || function_exists('curl_init')),
            'gzip_enabled' => is_callable('gzopen'),
            'WC Log folder' => WC_LOG_DIR,
            'WC is log folder writable' => $this->is_wc_log_folder_writable(),
        ];
    }

    public function get_additional_info(): array
    {
        $siteUrl = get_option('home');
        $requestBasic = $this->statusChecker->get_basic_redirect_request($siteUrl);
        $requestSlashed = $this->statusChecker->get_slashed_redirect_request($siteUrl);

        $additionalInformation = [];

        if (is_wp_error($requestBasic)) {
            $additionalInformation['Redirect Site basic error'] = is_wp_error($requestBasic);
            $additionalInformation['Redirect Site basic error message'] = $requestBasic->get_error_message();
        }

        if (is_wp_error($requestSlashed)) {
            $additionalInformation['Redirect Site slashed error'] = is_wp_error($requestSlashed);
            $additionalInformation['Redirect Site slashed error message'] = $requestSlashed->get_error_message();
        }

        return $additionalInformation;
    }

    /**
     * Get last 60 lines of error log
     *
     * @return bool|string
     */
    public function get_error_log_contents()
    {
        return $this->get_file_tail(WP_CONTENT_DIR . '/debug.log', 60);
    }

    /**
     * @return bool
     */
    private function init_wp_filesystem(): bool
    {
        global $wp_filesystem;

        if (!empty($wp_filesystem)) {
            return true;
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';

        if (!WP_Filesystem()) {
            return false;
        }

        return !empty($wp_filesystem);
    }

    /**
     * @return bool
     */
    private function is_wc_log_folder_writable(): bool
    {
        global $wp_filesystem;

        if (!$this->init_wp_filesystem()) {
            return false;
        }

        $test_file = WC_LOG_DIR . 'test-log.log';

        if (!$wp_filesystem->put_contents($test_file, '', FS_CHMOD_FILE)) {
            return false;
        }

        $wp_filesystem->delete($test_file);

        return true;
    }

    /**
     * @param string $filepath
     * @param int $lines
     *
     * @return bool|string
     */
    private function get_file_tail(string $filepath, int $lines = 1)
    {
        global $wp_filesystem;

        if (!$this->init_wp_filesystem() || !$wp_filesystem->exists($filepath)) {
            return false;
        }

        $contents = $wp_filesystem->get_contents($filepath);
        if ($contents === false) {
            return false;
        }

        $log_lines = explode("\n", $contents);
        $tail = array_slice($log_lines, -$lines);

        return trim(implode("\n", $tail));
    }
}
