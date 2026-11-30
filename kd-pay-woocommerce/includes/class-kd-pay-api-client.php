<?php

defined('ABSPATH') || exit;

class KD_Pay_API_Client
{
    private $api_url;

    private $client_id;

    private $client_secret;

    private $token_transient;

    public function __construct($api_url, $client_id, $client_secret)
    {
        $this->api_url = untrailingslashit(trim((string) $api_url));
        $this->client_id = trim((string) $client_id);
        $this->client_secret = trim((string) $client_secret);
        $this->token_transient = 'kd_pay_token_'.substr(
            hash('sha256', $this->api_url.'|'.$this->client_id),
            0,
            32
        );
    }

    public function is_configured()
    {
        return $this->is_valid_api_url($this->api_url)
            && $this->client_id !== ''
            && $this->client_secret !== '';
    }

    public function create_payment_link($details)
    {
        if (! $this->is_configured()) {
            return new WP_Error(
                'kd_pay_not_configured',
                __('KD Pay API credentials are incomplete.', 'kd-pay-woocommerce')
            );
        }

        $response = $this->authenticated_request('POST', '/payment-links', $details);
        if (is_wp_error($response)) {
            return $response;
        }

        if (
            empty($response['data']['id'])
            || empty($response['data']['checkout_url'])
            || ! $this->is_valid_checkout_url($response['data']['checkout_url'])
        ) {
            return new WP_Error(
                'kd_pay_invalid_response',
                __('KD Pay returned an invalid payment-link response.', 'kd-pay-woocommerce')
            );
        }

        return $response['data'];
    }

    public function deactivate_payment_link($public_id)
    {
        return $this->authenticated_request('DELETE', '/payment-links/'.rawurlencode((string) $public_id));
    }

    public function has_available_payment_method($public_id)
    {
        if (! $this->is_configured()) {
            return new WP_Error(
                'kd_pay_not_configured',
                __('KD Pay API credentials are incomplete.', 'kd-pay-woocommerce')
            );
        }

        $response = $this->authenticated_request('GET', '/checkout/'.rawurlencode((string) $public_id));
        if (is_wp_error($response)) {
            return $response;
        }

        $payment_methods = isset($response['data']['payment_methods']) && is_array($response['data']['payment_methods'])
            ? $response['data']['payment_methods']
            : [];

        foreach ($payment_methods as $payment_method) {
            if (is_array($payment_method) && ! empty($payment_method['available'])) {
                return true;
            }
        }

        return false;
    }

    private function authenticated_request($method, $path, $body = null)
    {
        $access_token = $this->get_access_token();
        if (is_wp_error($access_token)) {
            return $access_token;
        }

        $args = [
            'method' => $method,
            'timeout' => 30,
            'headers' => [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer '.$access_token,
            ],
        ];

        if ($body !== null) {
            $args['headers']['Content-Type'] = 'application/json';
            $args['body'] = wp_json_encode($body);
        }

        $response = wp_remote_request($this->api_url.'/api/v1'.$path, $args);
        if (is_wp_error($response)) {
            return new WP_Error(
                'kd_pay_request_failed',
                __('Could not connect to KD Pay. Please try again.', 'kd-pay-woocommerce')
            );
        }

        $status = (int) wp_remote_retrieve_response_code($response);
        $decoded = json_decode(wp_remote_retrieve_body($response), true);
        $decoded = is_array($decoded) ? $decoded : [];

        if ($status < 200 || $status >= 300) {
            $message = ! empty($decoded['message']) && is_string($decoded['message'])
                ? $decoded['message']
                : __('KD Pay rejected the request.', 'kd-pay-woocommerce');

            return new WP_Error('kd_pay_api_error', $message, ['status' => $status]);
        }

        return $decoded;
    }

    private function get_access_token()
    {
        $cached_token = get_transient($this->token_transient);
        if (is_string($cached_token) && $cached_token !== '') {
            return $cached_token;
        }

        $response = wp_remote_post($this->api_url.'/api/v1/oauth/token', [
            'timeout' => 30,
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ],
            'body' => wp_json_encode([
                'grant_type' => 'client_credentials',
                'client_id' => $this->client_id,
                'client_secret' => $this->client_secret,
            ]),
        ]);

        if (is_wp_error($response)) {
            return new WP_Error(
                'kd_pay_auth_failed',
                __('Could not authenticate with KD Pay. Please try again.', 'kd-pay-woocommerce')
            );
        }

        $status = (int) wp_remote_retrieve_response_code($response);
        $decoded = json_decode(wp_remote_retrieve_body($response), true);
        $access_token = is_array($decoded) && isset($decoded['access_token']) ? $decoded['access_token'] : '';

        if ($status < 200 || $status >= 300 || ! is_string($access_token) || $access_token === '') {
            return new WP_Error(
                'kd_pay_auth_failed',
                __('KD Pay authentication was rejected. Check the API credentials.', 'kd-pay-woocommerce')
            );
        }

        $expires_in = is_array($decoded) && isset($decoded['expires_in']) ? absint($decoded['expires_in']) : 3600;
        set_transient($this->token_transient, $access_token, max(60, $expires_in - 60));

        return $access_token;
    }

    private function is_valid_api_url($url)
    {
        $scheme = wp_parse_url($url, PHP_URL_SCHEME);

        return filter_var($url, FILTER_VALIDATE_URL)
            && in_array($scheme, ['http', 'https'], true);
    }

    private function is_valid_checkout_url($url)
    {
        return $this->is_valid_api_url($url);
    }
}
