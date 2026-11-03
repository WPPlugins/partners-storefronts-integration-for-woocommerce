<?php

if (!defined('ABSPATH')) {
    exit;
}

class PartnersStorefrontsConnector
{
    public function getConnectUrl(): string
    {
        $params = [
            'domain' => trailingslashit(get_home_url()),
            'appHandle' => PartnersStorefrontsConfig::APP_HANDLE,
        ];

        return PartnersStorefrontsConfig::CONNECT_BASE_URL
            . '/stores/woocommerce/connect?'
            . http_build_query($params);
    }

    public function getDashboardUrl(): string
    {
        return PartnersStorefrontsConfig::DASHBOARD_URL;
    }

    public function isConnected(): bool
    {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- WooCommerce API keys; no high-level API for lookup by description.
        $key = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}woocommerce_api_keys WHERE description LIKE %s ORDER BY last_access LIMIT 1",
            '%' . $wpdb->esc_like(PartnersStorefrontsConfig::API_KEY_PREFIX) . '%'
        ));

        return !empty($key) && $key->permissions === 'read_write';
    }

    public function resetConnection()
    {
        global $wpdb;

        // Plugin deletion can run while WooCommerce itself is inactive.
        if (!function_exists('wc_get_webhook')) {
            $this->resetWithoutWooCommerce($wpdb);

            return;
        }

        $this->deleteApiKeys($wpdb);

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- List webhooks to delete via wc_get_webhook().
        $webhooks = $wpdb->get_results($wpdb->prepare(
            "SELECT webhook_id FROM {$wpdb->prefix}wc_webhooks WHERE name LIKE %s",
            '%' . $wpdb->esc_like(PartnersStorefrontsConfig::WEBHOOK_PREFIX) . '%'
        ));

        foreach ($webhooks as $webhookResult) {
            $webhook = wc_get_webhook($webhookResult->webhook_id);
            if ($webhook) {
                $webhook->delete(true);
            }
        }

        $this->invalidateWebhookCache();
    }

    private function resetWithoutWooCommerce($wpdb)
    {
        if ($this->tableExists($wpdb, 'woocommerce_api_keys')) {
            $this->deleteApiKeys($wpdb);
        }

        if ($this->tableExists($wpdb, 'wc_webhooks')) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- WooCommerce webhook API is unavailable.
            $webhookIds = $wpdb->get_col($wpdb->prepare(
                "SELECT webhook_id FROM {$wpdb->prefix}wc_webhooks WHERE name LIKE %s",
                '%' . $wpdb->esc_like(PartnersStorefrontsConfig::WEBHOOK_PREFIX) . '%'
            ));
            foreach ($webhookIds as $webhookId) {
                wp_cache_delete($webhookId, 'webhooks');
            }

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- WooCommerce webhook API is unavailable.
            $wpdb->query($wpdb->prepare(
                "DELETE FROM {$wpdb->prefix}wc_webhooks WHERE name LIKE %s",
                '%' . $wpdb->esc_like(PartnersStorefrontsConfig::WEBHOOK_PREFIX) . '%'
            ));
        }

        foreach (['active', 'paused', 'disabled', 'pending'] as $status) {
            delete_transient('woocommerce_webhook_ids_status_' . $status);
        }

        $this->invalidateWebhookCache();
    }

    private function deleteApiKeys($wpdb)
    {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reset removes plugin API keys by description pattern.
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->prefix}woocommerce_api_keys WHERE description LIKE %s",
            '%' . $wpdb->esc_like(PartnersStorefrontsConfig::API_KEY_PREFIX) . '%'
        ));
    }

    private function invalidateWebhookCache()
    {
        if (class_exists('WC_Cache_Helper')) {
            WC_Cache_Helper::invalidate_cache_group('webhooks');
        }
    }

    private function tableExists($wpdb, $table)
    {
        $name = $wpdb->prefix . $table;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- WooCommerce may already have dropped the table.
        $found = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($name)));

        return is_string($found) && strcasecmp($found, $name) === 0;
    }
}
