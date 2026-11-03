<?php

if (!defined('ABSPATH')) {
    exit;
}

class PartnersStorefrontsPageFactory
{
    public static function create($pageId): PartnersStorefrontsPage
    {
        switch ($pageId) {
            case PartnersStorefrontsPage::PAGE_ID_STATUS:
                return new PartnersStorefrontsStatusPage(new PartnersStorefrontsStatusChecker());
            default:
                return new PartnersStorefrontsMainPage();
        }
    }
}
