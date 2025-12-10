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

/**
 * Get portal URL for current user
 */
function fxm_paypal_get_current_user_portal_url() {
    $user_id = get_current_user_id();

    if ( $user_id <= 0 ) {
        return '';
    }

    $subscription = fxm_get_user_subscription_data( $user_id );

    if ( $subscription['subscription_provider'] !== 'paypal' ) {
        return '';
    }

    if ( empty( $subscription['subscription_id'] ) ) {
        return '';
    }

    return fxm_paypal_get_portal_url( $subscription['subscription_id'] );
}

/**
 * Get direct subscription details URL
 */
function fxm_paypal_get_subscription_url( $subscription_id ) {
    if ( empty( $subscription_id ) ) {
        return '';
    }

    $mode     = fxm_get_paypal_mode();
    $base_url = ( $mode === 'live' )
        ? 'https://www.paypal.com/myaccount/autopay/connect/'
        : 'https://www.sandbox.paypal.com/myaccount/autopay/connect/';

    return $base_url . $subscription_id;
}
