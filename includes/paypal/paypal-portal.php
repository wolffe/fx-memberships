<?php
/**
 * FX Memberships - PayPal Portal
 *
 * Generate PayPal subscription management URLs.
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Get PayPal subscription management URL
 *
 * PayPal doesn't have a portal session API like Stripe.
 * Users manage subscriptions directly on PayPal.
 */
function fxm_paypal_get_portal_url( $subscription_id ) {
    if ( empty( $subscription_id ) ) {
        return '';
    }

    $mode = fxm_get_paypal_mode();

    if ( $mode === 'live' ) {
        return 'https://www.paypal.com/myaccount/autopay/';
    }

    return 'https://www.sandbox.paypal.com/myaccount/autopay/';
}
