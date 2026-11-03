<?php

if (!defined('ABSPATH')) {
    exit;
}

if ($is_connected): ?>
  <div class="wrap" style="margin: 0;">
  <div style="padding: 10px 10px 60px;background: #fff;text-align: center;">

  <div><img alt="<?php esc_attr_e('Partners Storefronts Integration for WooCommerce', 'partners-storefronts-integration-for-woocommerce');?>" src="<?php echo esc_attr($asset_folder); ?>images/partners-storefronts-banner.png" style="max-width: 480px;"></div>
  <div class="" style="
    width: 25%;
    box-shadow: rgb(0 0 0 / 16%) 0px 1px 4px;
    padding: 20px;
    text-align: center;
    display: inline-block;
    margin: 0 10px;
    min-height: 128px;
    vertical-align: top;
">
		<h2 style="margin: 0;"><?php esc_html_e('24/7 support anywhere, anytime', 'partners-storefronts-integration-for-woocommerce'); ?></h2>
		<p style="min-height: 60px;"><?php esc_html_e('Our customer support team works relentlessly to help you scale your business and get the most out of the platform.', 'partners-storefronts-integration-for-woocommerce'); ?></p>
    <a href="https://apisupport.gelato.com/hc/en-us/articles/360017261160-How-do-I-contact-Gelato-" target="_blank" style="<?php echo esc_attr(PartnersStorefrontsConfig::BUTTON_STYLE_SMALL); ?>"><?php esc_html_e('Contact Support', 'partners-storefronts-integration-for-woocommerce'); ?></a>
	</div>

  <div class="" style="
    width: 25%;
    box-shadow: rgb(0 0 0 / 16%) 0px 1px 4px;
    padding: 20px;
    text-align: center;
    display: inline-block;
    margin: 0 10px;
    min-height: 128px;
    vertical-align: top;
">
		<h2 style="MARGIN: 0;"><?php esc_html_e('Check out our Help Center', 'partners-storefronts-integration-for-woocommerce'); ?></h2>
		<p style="min-height: 60px;"><?php esc_html_e('Are you experiencing technical issues? You will find answers to many questions and video tutorials.', 'partners-storefronts-integration-for-woocommerce'); ?></p>

			<a href="https://apisupport.gelato.com/hc/en-us" target="_blank" style="<?php echo esc_attr(PartnersStorefrontsConfig::BUTTON_STYLE_SMALL); ?>"><?php esc_html_e('Go to Help Center', 'partners-storefronts-integration-for-woocommerce'); ?></a>

	</div></div>
</div>
<?php else: ?>
<div class="wrap" style="margin:0;">
  <div style="padding:10px;background:#FFF;">
    <div style="width:100%;text-align:center;padding: 10px 0 30px;">
      <img alt="<?php esc_attr_e('Partners Storefronts Integration for WooCommerce', 'partners-storefronts-integration-for-woocommerce');?>" src="<?php echo esc_attr($asset_folder); ?>images/partners-storefronts-banner.png" style="max-width: 480px;">
      <h1><?php esc_html_e('You\'re almost done', 'partners-storefronts-integration-for-woocommerce'); ?></h1>
      <p style="font-size: 16px; margin-bottom:34px;"><?php esc_html_e('Just a few more steps to connect your WooCommerce store to Partners Storefronts', 'partners-storefronts-integration-for-woocommerce'); ?><br></p>
      <a href="<?php echo esc_url($url_connect); ?>" style="<?php echo esc_attr(PartnersStorefrontsConfig::BUTTON_STYLE_LARGE); ?>" target="_blank"><?php esc_html_e('Connect to Partners Storefronts', 'partners-storefronts-integration-for-woocommerce'); ?></a>
    </div>
  </div>
</div>

<?php endif; ?>
