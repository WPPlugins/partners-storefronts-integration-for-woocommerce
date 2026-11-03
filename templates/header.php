<?php

if (!defined('ABSPATH')) {
    exit;
}

$partners_storefronts_base_url = '?page=' . PartnersStorefrontsConfig::MENU_SLUG;
$partners_storefronts_current_tab = PartnersStorefrontsPage::get_requested_admin_tab();
?>

<h2 class="nav-tab-wrapper">
    <?php foreach ($tabs as $partners_storefronts_tab) : ?>
        <?php
        $partners_storefronts_nav_active = '';
        if ($partners_storefronts_tab['id'] === PartnersStorefrontsPage::PAGE_ID_STATUS
            && $partners_storefronts_current_tab === PartnersStorefrontsPage::PAGE_ID_STATUS) {
            $partners_storefronts_nav_active = 'nav-tab-active';
        }
        if ($partners_storefronts_tab['id'] === ''
            && $partners_storefronts_current_tab === PartnersStorefrontsPage::PAGE_ID_MAIN) {
            $partners_storefronts_nav_active = 'nav-tab-active';
        }
        ?>
      <a href="<?php echo esc_url($partners_storefronts_base_url . (!empty($partners_storefronts_tab['id']) ? '&tab=' . esc_html($partners_storefronts_tab['id']) : '')); ?>"
         class="nav-tab <?php echo esc_attr($partners_storefronts_nav_active); ?>"><?php echo esc_html($partners_storefronts_tab['name']); ?></a>
    <?php endforeach; ?>
</h2>
