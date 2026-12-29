<?php

if (!defined('ABSPATH')) {
    exit;
}

class PartnersStorefrontsStatusChecker
{
    const STATUS_OK = 'OK';
    const STATUS_FAIL = 'FAIL';
    const STATUS_WARNING = 'WARNING';
    const STATUS_SKIPPED = 'SKIPPED';

    const TEST_SCOPE_FULL = 'FULL';
    const TEST_SCOPE_CONNECTION = 'CONNECTION';

    public function getTestList(): array
    {
        return [
            'test_permalinks' => [
                'name' => __('WordPress Permalinks', 'partners-storefronts-integration-for-woocommerce'),
                'description' => __(
                    'Make sure that permalinks are NOT set to "plain" under Settings > Permalinks. Select any setting other than "Plain".',
                    'partners-storefronts-integration-for-woocommerce'
                ),
                'method' => 'test_permalinks',
                'help' => [
                    'link' => 'https://apisupport.gelato.com/hc/en-us/articles/360020186039-Getting-Started-with-WooCommerce',
                    'text' => 'Help Article, Step 3',
                ],
            ],
            'test_partners_storefronts_webhooks' => [
                'name' => __('WooCommerce Webhooks', 'partners-storefronts-integration-for-woocommerce'),
                'description' => __(
                    'Partners Storefronts requires webhooks to be setup in WooCommerce to update store, products and orders.',
                    'partners-storefronts-integration-for-woocommerce'
                ),
                'method' => 'test_partners_storefronts_webhooks',
                'help' => [
                    'link' => 'https://apisupport.gelato.com/hc/en-us/articles/4408190821138-Gelato-Woocommerce-app-health-status-check-and-webhooks',
                    'text' => 'Help Article, Webhooks section',
                ],
            ],
            'test_wc_api_access' => [
                'name' => __('WooCommerce Partners Storefronts API keys are set and valid.', 'partners-storefronts-integration-for-woocommerce'),
                'description' => __(
                    'Partners Storefronts needs access to WooCommerce API. Please try reconnecting if the status is failed.',
                    'partners-storefronts-integration-for-woocommerce'
                ),
                'method' => 'test_wc_api_access',
                'help' => false,
            ],
            'test_connection_from_partners_storefronts' => [
                'name' => __('Check connection with Partners Storefronts.', 'partners-storefronts-integration-for-woocommerce'),
                'description' => __(
                    'Verify that API connection between Partners Storefronts and WooCommerce site is accessible.',
                    'partners-storefronts-integration-for-woocommerce'
                ),
                'method' => 'test_connection_from_partners_storefronts',
                'help' => false,
            ],
            'test_uploads_write' => [
                'name' => __('Write permissions', 'partners-storefronts-integration-for-woocommerce'),
                'description' => __(
                    'Verify that you have sufficient access for Partners Storefronts to upload mockups. Please contact your website hosting provider if the status is failed.',
                    'partners-storefronts-integration-for-woocommerce'
                ),
                'method' => 'test_uploads_write',
                'help' => false,
            ],
            'test_php_memory_limit' => [
                'name' => __('PHP memory limit', 'partners-storefronts-integration-for-woocommerce'),
                'description' => __(
                    'Verify that allocated memory for PHP is at least 128MB. Please contact your website hosting provider if the status is failed.',
                    'partners-storefronts-integration-for-woocommerce'
                ),
                'method' => 'test_php_memory_limit',
                'help' => false,
            ],
            'test_php_max_execution_time' => [
                'name' => __('PHP script time limit', 'partners-storefronts-integration-for-woocommerce'),
                'description' => __(
                    'Verify that PHP script execution time limit is set to at least 30 seconds. Please contact your website hosting provider if the status is failed.',
                    'partners-storefronts-integration-for-woocommerce'
                ),
                'method' => 'test_php_max_execution_time',
                'help' => false,
            ],
            'test_ssl' => [
                'name' => __('Check SSL', 'partners-storefronts-integration-for-woocommerce'),
                'description' => __(
                    'Verify that SSL is setup and working correctly.',
                    'partners-storefronts-integration-for-woocommerce'
                ),
                'method' => 'test_ssl',
                'help' => [
                    'link' => 'https://woocommerce.com/document/ssl-and-https/',
                    'text' => 'Woocommerce docs',
                ],
            ],
            'test_redirection' => [
                'name' => __('Check site redirection.', 'partners-storefronts-integration-for-woocommerce'),
                'description' => __(
                    'If your site is configured with redirection to another URL, there might be some issues. Usually, this happens with incorrect HTTP to HTTPS redirects or yourdomain.com to www.yourdomain.com. Please check your settings.',
                    'partners-storefronts-integration-for-woocommerce'
                ),
                'method' => 'test_redirection',
                'help' => [
                    'link' => 'https://apisupport.gelato.com/hc/en-us/articles/360020186039-Getting-Started-with-WooCommerce',
                    'text' => 'Help Article, Step 1',
                ],
            ],
        ];
    }

    public function getTestResults($scope = self::TEST_SCOPE_FULL): array
    {
        $results = [];
        switch ($scope) {
            case self::TEST_SCOPE_CONNECTION:
                $tests = $this->get_connection_allowance_tests();
                break;
            default:
                $tests = $this->getTestList();
        }

        foreach ($tests as $item) {
            $result = $item;
            $result['status'] = self::STATUS_SKIPPED;

            if (method_exists($this, $item['method'])) {
                $testResult = $this->{$item['method']}();
                if (is_array($testResult)) {
                    $result['status'] = $testResult[0];
                    $result['help'] = ['text' => $testResult[1]];
                } else {
                    $result['status'] = $testResult;
                }
            }
            $results[$result['method']] = $result;
        }

        return $results;
    }

    public function get_connection_allowance_tests(): array
    {
        return array_intersect_key($this->getTestList(), array_flip([
            'test_redirection',
            'test_ssl',
            'test_php_max_execution_time',
            'test_php_memory_limit',
            'test_permalinks',
        ]));
    }

    public function get_connection_allowance_test_result(): bool
    {
        foreach ($this->get_connection_allowance_tests() as $test) {
            if ($this->{$test['method']}() !== self::STATUS_OK) {
                return false;
            }
        }

        return true;
    }

    private function test_permalinks()
    {
        $permalinks = get_option('permalink_structure', false);

        return ($permalinks && strlen($permalinks) > 0) ? self::STATUS_OK : self::STATUS_FAIL;
    }

    private function test_partners_storefronts_webhooks()
    {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Status check counts WooCommerce webhooks by name prefix.
        $count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}wc_webhooks WHERE name LIKE %s",
            '%' . $wpdb->esc_like(PartnersStorefrontsConfig::WEBHOOK_PREFIX . ' |') . '%'
        ));

        if ((int) $count === 6) {
            return self::STATUS_OK;
        }

        if ($count > 0) {
            return self::STATUS_WARNING;
        }

        return self::STATUS_FAIL;
    }

    private function test_wc_api_access()
    {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Status check reads WooCommerce API key permissions.
        $key = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}woocommerce_api_keys WHERE description LIKE %s ORDER BY last_access LIMIT 1",
            '%' . $wpdb->esc_like(PartnersStorefrontsConfig::API_KEY_PREFIX) . '%'
        ));

        return (!empty($key) && $key->permissions === 'read_write') ? self::STATUS_OK : self::STATUS_FAIL;
    }

    private function test_connection_from_partners_storefronts()
    {
        $url = PartnersStorefrontsApiClientFactory::API_HOST . PartnersStorefrontsApiClientFactory::API_STATUS_URL;
        $home = (string) get_option('home');
        $url .= '?host=' . rawurlencode($home) . '&appHandle=' . rawurlencode(PartnersStorefrontsConfig::APP_HANDLE);
        $headers = (new PartnersStorefrontsRequestSigner())->get_headers(
            'GET',
            PartnersStorefrontsApiClientFactory::API_STATUS_URL,
            PartnersStorefrontsRequestSigner::connection_health_payload($home, PartnersStorefrontsConfig::APP_HANDLE)
        );
        $send = function (array $headers) use ($url) {
            return wp_remote_get($url, ['headers' => $headers]);
        };
        $response = PartnersStorefrontsRequestSigner::send_with_unsigned_retry($headers, $send);
        $bodyResponse = wp_remote_retrieve_body($response);
        $responseCode = wp_remote_retrieve_response_code($response);

        if ($responseCode !== 200) {
            return self::STATUS_FAIL;
        }

        $decoded = json_decode($bodyResponse, true);

        if (($decoded['status'] ?? '') === 'OK') {
            return self::STATUS_OK;
        }

        return [self::STATUS_FAIL, $decoded['message'] ?? 'Connection check failed'];
    }

    public function test_php_max_execution_time()
    {
        $maxExecTime = ini_get('max_execution_time');

        return (!$maxExecTime || (int) $maxExecTime >= 30) ? self::STATUS_OK : self::STATUS_FAIL;
    }

    public function get_basic_redirect_request($siteUrl)
    {
        return wp_remote_head($siteUrl . '/wp-json/', ['redirection' => 0, 'timeout' => 30]);
    }

    public function get_slashed_redirect_request($siteUrl)
    {
        return wp_remote_head(trailingslashit($siteUrl), ['redirection' => 0, 'timeout' => 30]);
    }

    private function test_php_memory_limit()
    {
        $memoryLimit = ini_get('memory_limit');

        if (preg_match('/^(\d+)(.)$/', $memoryLimit, $matches)) {
            if ($matches[2] === 'G') {
                $memoryLimit = $matches[1] * 1024 * 1024 * 1024;
            } elseif ($matches[2] === 'M') {
                $memoryLimit = $matches[1] * 1024 * 1024;
            } elseif ($matches[2] === 'K') {
                $memoryLimit = $matches[1] * 1024;
            }
        }

        return ($memoryLimit >= 128 * 1024 * 1024 || ini_get('memory_limit') == -1)
            ? self::STATUS_OK
            : self::STATUS_FAIL;
    }

    private function test_ssl()
    {
        return is_ssl() ? self::STATUS_OK : self::STATUS_FAIL;
    }

    private function test_uploads_write()
    {
        $uploadDir = wp_upload_dir();

        return $this->is_directory_writable($uploadDir['basedir']) ? self::STATUS_OK : self::STATUS_OK;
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
     * @param string $path
     *
     * @return bool
     */
    private function is_directory_writable(string $path): bool
    {
        global $wp_filesystem;

        if (!$this->init_wp_filesystem()) {
            return false;
        }

        return $wp_filesystem->is_writable($path);
    }

    private function test_redirection()
    {
        $siteUrl = get_option('home');
        $requestBasic = $this->get_basic_redirect_request($siteUrl);
        $requestSlashed = $this->get_slashed_redirect_request($siteUrl);

        if (is_wp_error($requestBasic) || is_wp_error($requestSlashed)) {
            return self::STATUS_FAIL;
        }

        $responseBasic = $requestBasic['http_response'];
        $responseSlashed = $requestSlashed['http_response'];

        if ($responseBasic->get_status() === 200 || $responseSlashed->get_status() === 200) {
            return self::STATUS_OK;
        }

        if (in_array($responseBasic->get_status(), [301, 302, 303, 307])) {
            return self::STATUS_FAIL;
        }

        return self::STATUS_WARNING;
    }
}
