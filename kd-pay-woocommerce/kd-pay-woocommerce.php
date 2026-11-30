<?php

use Automattic\WooCommerce\Utilities\FeaturesUtil;

/**
 * Plugin Name: KD Pay for WooCommerce
 * Description: Creates a KD Pay payment link and redirects WooCommerce customers to KD Pay checkout.
 * Version: 1.0.1
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * License: Apache-2.0
 * License URI: https://www.apache.org/licenses/LICENSE-2.0
 * Text Domain: kd-pay-woocommerce
 */
defined('ABSPATH') || exit;

define('KD_PAY_WC_VERSION', '1.0.1');
define('KD_PAY_WC_FILE', __FILE__);

add_action('before_woocommerce_init', function () {
    if (! class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
        return;
    }

    FeaturesUtil::declare_compatibility(
        'custom_order_tables',
        KD_PAY_WC_FILE,
        true
    );

    FeaturesUtil::declare_compatibility(
        'cart_checkout_blocks',
        KD_PAY_WC_FILE,
        true
    );
});

/* Register the server-side representation used by the Checkout Block. */
add_action('woocommerce_blocks_loaded', function () {
    if (! class_exists('\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType')) {
        return;
    }

    require_once __DIR__.'/includes/class-kd-pay-api-client.php';
    require_once __DIR__.'/includes/class-kd-pay-blocks-support.php';

    add_action('woocommerce_blocks_payment_method_type_registration', function ($registry) {
        $registry->register(new KD_Pay_Blocks_Support);
    });
});

add_action('plugins_loaded', function () {
    load_plugin_textdomain(
        'kd-pay-woocommerce',
        false,
        dirname(plugin_basename(KD_PAY_WC_FILE)).'/languages'
    );

    if (! class_exists('WC_Payment_Gateway')) {
        add_action('admin_notices', function () {
            if (! current_user_can('activate_plugins')) {
                return;
            }

            echo '<div class="notice notice-error"><p>';
            echo esc_html__('KD Pay for WooCommerce requires WooCommerce to be installed and active.', 'kd-pay-woocommerce');
            echo '</p></div>';
        });

        return;
    }

    require_once __DIR__.'/includes/class-kd-pay-api-client.php';
    require_once __DIR__.'/includes/class-wc-kd-pay-gateway.php';

    add_filter('woocommerce_payment_gateways', function ($gateways) {
        $gateways[] = 'WC_KD_Pay_Gateway';

        return $gateways;
    });
}, 11);
