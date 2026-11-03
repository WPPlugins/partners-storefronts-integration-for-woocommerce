<?php

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

require_once __DIR__ . '/includes/PartnersStorefrontsConfig.php';
require_once __DIR__ . '/includes/Connector/PartnersStorefrontsConnector.php';

$partnersStorefrontsConnector = new PartnersStorefrontsConnector();
$partnersStorefrontsConnector->resetConnection();
