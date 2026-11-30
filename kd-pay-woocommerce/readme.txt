=== KD Pay for WooCommerce ===

Create a KD Pay payment link for each WooCommerce order and redirect the customer to KD Pay checkout.

== Installation ==

1. Copy this `kd-pay-woocommerce` folder to `wp-content/plugins/`.
2. Activate **KD Pay for WooCommerce** in WordPress.
3. Go to WooCommerce > Settings > Payments > KD Pay > Manage.
4. Enable KD Pay and enter the API URL, client ID, and client secret.

The plugin supports both classic and Checkout Block checkouts. It passes the order currency to KD Pay; KD Pay decides whether an enabled provider can accept that currency.
