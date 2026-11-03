<?php

if (!defined('ABSPATH')) {
    exit;
}

class PartnersStorefrontsMainPage extends PartnersStorefrontsPage
{
    protected $page = PartnersStorefrontsPage::PAGE_ID_MAIN;

    public function view()
    {
        $connector = new PartnersStorefrontsConnector();

        $this->variables = [
            'asset_folder' => PartnersStorefrontsPlugin::get_asset_path(),
            'url_connect' => $connector->getConnectUrl(),
            'url_dashboard' => $connector->getDashboardUrl(),
            'is_connected' => $connector->isConnected(),
        ];
        parent::view();
    }
}
