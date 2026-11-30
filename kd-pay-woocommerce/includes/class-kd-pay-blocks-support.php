<?php

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

defined('ABSPATH') || exit;

class KD_Pay_Blocks_Support extends AbstractPaymentMethodType
{
    protected $name = 'kd_pay';

    public function initialize()
    {
        $this->settings = get_option('woocommerce_kd_pay_settings', []);
    }

    public function is_active()
    {
        $client = new KD_Pay_API_Client(
            $this->get_setting('api_url', ''),
            $this->get_setting('client_id', ''),
            $this->get_setting('client_secret', '')
        );

        return $this->get_setting('enabled', 'no') === 'yes'
            && $client->is_configured();
    }

    public function get_payment_method_script_handles()
    {
        wp_register_script(
            'kd-pay-woocommerce-blocks',
            plugins_url('assets/js/blocks.js', KD_PAY_WC_FILE),
            ['wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities'],
            KD_PAY_WC_VERSION,
            true
        );

        return ['kd-pay-woocommerce-blocks'];
    }

    public function get_payment_method_script_handles_for_admin()
    {
        return $this->get_payment_method_script_handles();
    }

    public function get_payment_method_data()
    {
        return [
            'title' => $this->get_setting('title', __('KD Pay', 'kd-pay-woocommerce')),
            'description' => $this->get_setting('description', ''),
            'supports' => ['products'],
        ];
    }
}
