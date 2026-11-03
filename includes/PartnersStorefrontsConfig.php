<?php

if (!defined('ABSPATH')) {
    exit;
}

class PartnersStorefrontsConfig
{
    const API_KEY_PREFIX = 'PartnersStorefronts';
    const WEBHOOK_PREFIX = 'PartnersStorefronts';
    const APP_HANDLE = 'partners_storefronts';
    const TEXT_DOMAIN = 'partners-storefronts-integration-for-woocommerce';
    const MENU_TITLE = 'Partners Storefronts';
    const MENU_SLUG = 'partners-storefronts-main-menu';
    const SHIPPING_METHOD_ID = 'partners_storefronts_shipping';

    // Staging: https://storefrontsconnect.staging.gelato.tech
    const CONNECT_BASE_URL = 'https://www.storefrontsconnect.com';
    const DASHBOARD_URL = 'https://www.storefrontsconnect.com';

    const RESET_ACTION = 'partners_storefronts_reset_connection';
    const REST_RESET_ROUTE = 'partners_storefronts_reset';

    const BUTTON_STYLE_LARGE = 'border-radius: 22px; line-height: 1.5; padding: 8px 15px; color:#fff; text-decoration: none; font-size: 15px; background: linear-gradient(135deg, #ffa05e 0%, #fd94a6 100%); border: none;';
    const BUTTON_STYLE_SMALL = 'border-radius: 22px; line-height: 1.5; padding: 6px 15px; color:#fff; text-decoration: none; font-size: 13px; background: linear-gradient(135deg, #ffa05e 0%, #fd94a6 100%); border: none;';
}
