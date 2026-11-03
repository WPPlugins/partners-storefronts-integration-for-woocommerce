<?php

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="partners-storefronts-status-log-container">
  <p>
      <?php esc_html_e('Please copy the information below and send it to support. Thank you!', 'partners-storefronts-integration-for-woocommerce'); ?>
  </p>
  <textarea id="partners_storefronts_status_log" class="partners-storefronts-status-log"><?php echo esc_html($status_log); ?></textarea>
  <button type="button" id="partners_storefronts_status_copy" class="button button-primary button-large"><?php esc_html_e('Copy', 'partners-storefronts-integration-for-woocommerce'); ?></button>
</div>

<table class="wp-list-table widefat fixed striped">
  <thead>
  <tr>
    <td><?php esc_html_e('Name', 'partners-storefronts-integration-for-woocommerce'); ?></td>
    <td><?php esc_html_e('Description', 'partners-storefronts-integration-for-woocommerce'); ?></td>
    <td><?php esc_html_e('Status', 'partners-storefronts-integration-for-woocommerce'); ?></td>
  </tr>
  </thead>
  <tbody>
  <?php
  foreach ($status_results as $partners_storefronts_result) : ?>
    <tr>
      <td><?php echo esc_html($partners_storefronts_result['name']); ?></td>
      <td><?php echo esc_html($partners_storefronts_result['description']); ?>
	      <?php
	      if ($partners_storefronts_result['status'] != PartnersStorefrontsStatusChecker::STATUS_OK && $partners_storefronts_result['help']) {
		      if (isset($partners_storefronts_result['help']['link'])) {

			      echo '<a target="_blank" href="' . esc_url($partners_storefronts_result['help']['link']) . '">' . esc_html__('How to fix', 'partners-storefronts-integration-for-woocommerce') . '</a>';
		      } else {
			      echo esc_html($partners_storefronts_result['help']['text']);
		      }
	      }
	      ?>
      </td>
      <td>
          <?php
          if ($partners_storefronts_result['status'] == PartnersStorefrontsStatusChecker::STATUS_OK) {
              echo '<span class="partners-storefronts-status-check partners-storefronts-status-check-ok"></span>' . esc_html__('OK', 'partners-storefronts-integration-for-woocommerce');
          } else if ($partners_storefronts_result['status'] == PartnersStorefrontsStatusChecker::STATUS_WARNING) {
              echo '<span class="partners-storefronts-status-check partners-storefronts-status-check-warning"></span>' . esc_html__('WARNING', 'partners-storefronts-integration-for-woocommerce') . '&#42;';
          } elseif ($partners_storefronts_result['status'] == PartnersStorefrontsStatusChecker::STATUS_FAIL) {
              echo '<span class="partners-storefronts-status-check partners-storefronts-status-check-fail"></span>' . esc_html__('FAIL', 'partners-storefronts-integration-for-woocommerce');
          } else {
              echo '<span class="partners-storefronts-status-check"></span>' . esc_html__('SKIPPED', 'partners-storefronts-integration-for-woocommerce');
          }
          ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php if (
        (isset($status_results['test_partners_storefronts_webhooks'])
         && $status_results['test_partners_storefronts_webhooks']['status'] == PartnersStorefrontsStatusChecker::STATUS_FAIL)
    || (isset($status_results['test_wc_api_access'])
        && $status_results['test_wc_api_access']['status'] == PartnersStorefrontsStatusChecker::STATUS_FAIL)
    || (isset($status_results['test_connection_from_partners_storefronts'])
    && $status_results['test_connection_from_partners_storefronts']['status'] == PartnersStorefrontsStatusChecker::STATUS_FAIL)
) {
    $partners_storefronts_reset_url = wp_nonce_url(
        admin_url('admin.php?page=' . PartnersStorefrontsConfig::MENU_SLUG . '&reset_plugin=1'),
        'partners_storefronts_reset_plugin'
    );
    echo sprintf(
        '<br><a href="%s" style="%s">%s</a>',
        esc_url($partners_storefronts_reset_url),
        esc_attr(PartnersStorefrontsConfig::BUTTON_STYLE_LARGE),
        esc_html__('Reset plugin', 'partners-storefronts-integration-for-woocommerce')
    );
}
?>
