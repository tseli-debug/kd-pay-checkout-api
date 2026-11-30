<?php

defined('ABSPATH') || exit;

class WC_KD_Pay_Gateway extends WC_Payment_Gateway
{
    private $api_client;

    public function __construct()
    {
        $this->id = 'kd_pay';
        $this->method_title = __('KD Pay', 'kd-pay-woocommerce');
        $this->method_description = __(
            'Create a KD Pay payment link and redirect customers to KD Pay checkout.',
            'kd-pay-woocommerce'
        );
        $this->has_fields = false;
        $this->supports = ['products'];

        $this->init_form_fields();
        $this->init_settings();

        $this->enabled = $this->get_option('enabled', 'no');
        $this->title = $this->get_option('title', __('KD Pay', 'kd-pay-woocommerce'));
        $this->description = $this->get_option('description', '');
        $this->api_client = new KD_Pay_API_Client(
            $this->get_option('api_url', ''),
            $this->get_option('client_id', ''),
            $this->get_option('client_secret', '')
        );

        add_action(
            'woocommerce_update_options_payment_gateways_'.$this->id,
            [$this, 'process_admin_options']
        );
    }

    public function init_form_fields()
    {
        $this->form_fields = [
            'enabled' => [
                'title' => __('Enable/Disable', 'kd-pay-woocommerce'),
                'type' => 'checkbox',
                'label' => __('Enable KD Pay', 'kd-pay-woocommerce'),
                'default' => 'no',
            ],
            'title' => [
                'title' => __('Title', 'kd-pay-woocommerce'),
                'type' => 'text',
                'description' => __('The payment method title shown to customers.', 'kd-pay-woocommerce'),
                'default' => __('KD Pay', 'kd-pay-woocommerce'),
                'desc_tip' => true,
            ],
            'description' => [
                'title' => __('Description', 'kd-pay-woocommerce'),
                'type' => 'textarea',
                'description' => __('Shown at checkout before the customer places the order.', 'kd-pay-woocommerce'),
                'default' => __('Pay securely with KD Pay.', 'kd-pay-woocommerce'),
                'desc_tip' => true,
            ],
            'api_url' => [
                'title' => __('KD Pay API URL', 'kd-pay-woocommerce'),
                'type' => 'url',
                'description' => __('API server URL without /api/v1. Use HTTPS on public sites.', 'kd-pay-woocommerce'),
                'default' => '',
                'desc_tip' => true,
            ],
            'client_id' => [
                'title' => __('Client ID', 'kd-pay-woocommerce'),
                'type' => 'text',
                'description' => __('The merchant API client ID from KD Pay.', 'kd-pay-woocommerce'),
                'default' => '',
            ],
            'client_secret' => [
                'title' => __('Client secret', 'kd-pay-woocommerce'),
                'type' => 'password',
                'description' => __('The merchant API client secret. It is stored in the WordPress database.', 'kd-pay-woocommerce'),
                'default' => '',
            ],
        ];
    }

    public function is_available()
    {
        return parent::is_available() && $this->api_client->is_configured();
    }

    public function process_payment($order_id)
    {
        $order = wc_get_order($order_id);
        if (! $order) {
            wc_add_notice(__('We could not load your order. Please try again.', 'kd-pay-woocommerce'), 'error');

            return ['result' => 'failure'];
        }

        if ($order->is_paid()) {
            wc_add_notice(__('This order has already been paid.', 'kd-pay-woocommerce'), 'error');

            return ['result' => 'failure'];
        }

        $saved_checkout_url = $order->get_meta('_kd_pay_checkout_url', true);
        $saved_expires_at = absint($order->get_meta('_kd_pay_checkout_expires_at', true));

        if (is_string($saved_checkout_url) && $saved_checkout_url !== '' && $saved_expires_at > time()) {
            $available = $this->api_client->has_available_payment_method(
                $order->get_meta('_kd_pay_payment_link_id', true)
            );

            if (is_wp_error($available)) {
                $this->log_api_error($available, $order);
                wc_add_notice(__('KD Pay checkout is temporarily unavailable. Please try again.', 'kd-pay-woocommerce'), 'error');

                return ['result' => 'failure'];
            }

            if (! $available) {
                wc_add_notice(__('KD Pay currently has no available payment methods. Please choose another payment method.', 'kd-pay-woocommerce'), 'error');

                return ['result' => 'failure'];
            }

            return [
                'result' => 'success',
                'redirect' => esc_url_raw($saved_checkout_url),
            ];
        }

        $amount = wc_format_decimal($order->get_total(), 2);
        if ((float) $amount <= 0) {
            wc_add_notice(__('KD Pay cannot be used for a zero-value order.', 'kd-pay-woocommerce'), 'error');

            return ['result' => 'failure'];
        }

        $expires_at = time() + DAY_IN_SECONDS;
        $details = [
            'title' => sprintf(
                /* translators: %s is the WooCommerce order number. */
                __('WooCommerce order %s', 'kd-pay-woocommerce'),
                $order->get_order_number()
            ),
            'description' => sprintf(
                /* translators: %s is the WooCommerce order number. */
                __('Payment for order %s', 'kd-pay-woocommerce'),
                $order->get_order_number()
            ),
            'amount' => $amount,
            'currency' => $order->get_currency(),
            'expires_at' => gmdate('Y-m-d\TH:i:s\Z', $expires_at),
            'success_url' => $this->get_return_url($order),
        ];

        $cancel_url = $order->get_cancel_order_url_raw();
        if (is_string($cancel_url) && $cancel_url !== '') {
            $details['cancel_url'] = $cancel_url;
        }

        $payment_link = $this->api_client->create_payment_link($details);
        if (is_wp_error($payment_link)) {
            $this->log_api_error($payment_link, $order);
            wc_add_notice(__('KD Pay could not start checkout. Please try again or choose another payment method.', 'kd-pay-woocommerce'), 'error');

            return ['result' => 'failure'];
        }

        $available = $this->api_client->has_available_payment_method($payment_link['id']);
        if (is_wp_error($available) || ! $available) {
            $cleanup = $this->api_client->deactivate_payment_link($payment_link['id']);
            if (is_wp_error($cleanup)) {
                $this->log_api_error($cleanup, $order);
            }

            if (is_wp_error($available)) {
                $this->log_api_error($available, $order);
                wc_add_notice(__('KD Pay checkout is temporarily unavailable. Please try again.', 'kd-pay-woocommerce'), 'error');
            } else {
                wc_add_notice(__('KD Pay currently has no available payment methods. Please choose another payment method.', 'kd-pay-woocommerce'), 'error');
            }

            return ['result' => 'failure'];
        }

        $order->update_meta_data('_kd_pay_payment_link_id', sanitize_text_field($payment_link['id']));
        $order->update_meta_data('_kd_pay_checkout_url', esc_url_raw($payment_link['checkout_url']));
        $order->update_meta_data('_kd_pay_checkout_expires_at', $expires_at);
        $order->update_status(
            'on-hold',
            __('KD Pay checkout link created. Payment is not confirmed until KD Pay verifies it.', 'kd-pay-woocommerce')
        );

        return [
            'result' => 'success',
            'redirect' => esc_url_raw($payment_link['checkout_url']),
        ];
    }

    private function log_api_error($error, $order)
    {
        if (! function_exists('wc_get_logger')) {
            return;
        }

        wc_get_logger()->error($error->get_error_message(), [
            'source' => 'kd-pay',
            'order_id' => $order->get_id(),
        ]);
    }
}
