<?php
/**
 * FX Memberships - Helper Functions
 *
 * Utility functions used throughout the plugin.
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Get plugin settings
 */
function fxm_get_settings() {
    static $settings = null;

    if ( $settings === null ) {
        $settings = get_option( 'fxm_settings', [] );
        $settings = wp_parse_args( $settings, fxm_get_default_settings() );
    }

    return $settings;
}

/**
 * Get default settings
 */
function fxm_get_default_settings() {
    return [
        // General
        'default_restricted_message' => __( 'This content is for members only. Please subscribe to access.', 'fx-memberships' ),
        'login_redirect_url'         => '',
        'after_login_redirect'       => 'previous_page',
        'success_page_id'            => 0,
        'cancel_page_id'             => 0,
        'account_page_id'            => 0,

        // Stripe
        'stripe_enabled'             => false,
        'stripe_mode'                => 'test',
        'stripe_test_public_key'     => '',
        'stripe_test_secret_key'     => '',
        'stripe_live_public_key'     => '',
        'stripe_live_secret_key'     => '',
        'stripe_webhook_secret'      => '',

        // PayPal
        'paypal_enabled'             => false,
        'paypal_mode'                => 'sandbox',
        'paypal_sandbox_client_id'   => '',
        'paypal_sandbox_secret'      => '',
        'paypal_live_client_id'      => '',
        'paypal_live_secret'         => '',
        'paypal_webhook_id'          => '',
    ];
}

/**
 * Get a specific setting
 */
function fxm_get_setting( $key, $fallback = null ) {
    $settings = fxm_get_settings();

    if ( isset( $settings[ $key ] ) ) {
        return $settings[ $key ];
    }

    if ( $fallback !== null ) {
        return $fallback;
    }

    $defaults = fxm_get_default_settings();
    return $defaults[ $key ] ?? null;
}

/**
 * Update plugin settings
 */
function fxm_update_settings( $new_settings ) {
    $settings = fxm_get_settings();
    $settings = array_merge( $settings, $new_settings );

    update_option( 'fxm_settings', $settings );

    // Clear static cache
    fxm_clear_settings_cache();

    return $settings;
}

/**
 * Clear settings cache
 */
function fxm_clear_settings_cache() {
    // Force reload on next get
    $GLOBALS['fxm_settings_cache_cleared'] = true;
}

/**
 * Check if Stripe is enabled
 */
function fxm_is_stripe_enabled() {
    return (bool) fxm_get_setting( 'stripe_enabled', false );
}

/**
 * Check if PayPal is enabled
 */
function fxm_is_paypal_enabled() {
    return (bool) fxm_get_setting( 'paypal_enabled', false );
}

/**
 * Get Stripe mode (test or live)
 */
function fxm_get_stripe_mode() {
    return fxm_get_setting( 'stripe_mode', 'test' );
}

/**
 * Get PayPal mode (sandbox or live)
 */
function fxm_get_paypal_mode() {
    return fxm_get_setting( 'paypal_mode', 'sandbox' );
}

/**
 * Get Stripe secret key based on mode
 */
function fxm_get_stripe_secret_key() {
    $mode = fxm_get_stripe_mode();
    $key  = ( $mode === 'live' ) ? 'stripe_live_secret_key' : 'stripe_test_secret_key';
    return fxm_get_setting( $key, '' );
}

/**
 * Get Stripe public key based on mode
 */
function fxm_get_stripe_public_key() {
    $mode = fxm_get_stripe_mode();
    $key  = ( $mode === 'live' ) ? 'stripe_live_public_key' : 'stripe_test_public_key';
    return fxm_get_setting( $key, '' );
}

/**
 * Get PayPal client ID based on mode
 */
function fxm_get_paypal_client_id() {
    $mode = fxm_get_paypal_mode();
    $key  = ( $mode === 'live' ) ? 'paypal_live_client_id' : 'paypal_sandbox_client_id';
    return fxm_get_setting( $key, '' );
}

/**
 * Get PayPal secret based on mode
 */
function fxm_get_paypal_secret() {
    $mode = fxm_get_paypal_mode();
    $key  = ( $mode === 'live' ) ? 'paypal_live_secret' : 'paypal_sandbox_secret';
    return fxm_get_setting( $key, '' );
}

/**
 * Get membership levels
 */
function fxm_get_membership_levels() {
    $levels = get_option( 'fxm_membership_levels', [] );
    return apply_filters( 'fxm_membership_levels', $levels );
}

/**
 * Get a specific membership level
 */
function fxm_get_membership_level( $slug ) {
    $levels = fxm_get_membership_levels();
    return $levels[ $slug ] ?? null;
}

/**
 * Update membership levels
 */
function fxm_update_membership_levels( $levels ) {
    update_option( 'fxm_membership_levels', $levels );
    return $levels;
}

/**
 * Add or update a membership level
 */
function fxm_save_membership_level( $slug, $data ) {
    $levels          = fxm_get_membership_levels();
    $levels[ $slug ] = $data;
    return fxm_update_membership_levels( $levels );
}

/**
 * Delete a membership level
 */
function fxm_delete_membership_level( $slug ) {
    $levels = fxm_get_membership_levels();

    if ( isset( $levels[ $slug ] ) ) {
        unset( $levels[ $slug ] );
        fxm_update_membership_levels( $levels );
        return true;
    }

    return false;
}

/**
 * Get subscription statuses
 */
function fxm_get_subscription_statuses() {
    return [
        'active'     => __( 'Active', 'fx-memberships' ),
        'canceled'   => __( 'Canceled', 'fx-memberships' ),
        'past_due'   => __( 'Past Due', 'fx-memberships' ),
        'paused'     => __( 'Paused', 'fx-memberships' ),
        'trialing'   => __( 'Trialing', 'fx-memberships' ),
        'incomplete' => __( 'Incomplete', 'fx-memberships' ),
        'expired'    => __( 'Expired', 'fx-memberships' ),
    ];
}

/**
 * Get subscription status label
 */
function fxm_get_status_label( $status ) {
    $statuses = fxm_get_subscription_statuses();
    return $statuses[ $status ] ?? ucfirst( $status );
}

/**
 * Format date for display
 */
function fxm_format_date( $timestamp, $format = null ) {
    if ( empty( $timestamp ) ) {
        return '—';
    }

    if ( $format === null ) {
        $format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
    }

    return wp_date( $format, $timestamp );
}

/**
 * Get success URL for checkout
 */
function fxm_get_success_url( $level = null ) {
    $page_id = fxm_get_setting( 'success_page_id', 0 );

    if ( $page_id > 0 ) {
        $url = get_permalink( $page_id );
    } else {
        $url = home_url( '/membership-success/' );
    }

    return apply_filters( 'fxm_checkout_success_url', $url, $level );
}

/**
 * Get cancel URL for checkout
 */
function fxm_get_cancel_url( $level = null ) {
    $page_id = fxm_get_setting( 'cancel_page_id', 0 );

    if ( $page_id > 0 ) {
        $url = get_permalink( $page_id );
    } else {
        $url = home_url( '/membership-cancel/' );
    }

    return apply_filters( 'fxm_checkout_cancel_url', $url, $level );
}

/**
 * Get account page URL
 */
function fxm_get_account_url() {
    $page_id = fxm_get_setting( 'account_page_id', 0 );

    if ( $page_id > 0 ) {
        return get_permalink( $page_id );
    }

    return home_url( '/account/' );
}

/**
 * Sanitize slug
 */
function fxm_sanitize_slug( $slug ) {
    return sanitize_title_with_dashes( strtolower( $slug ) );
}

/**
 * Log debug message
 */
function fxm_log( $message, $data = null ) {
    if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
        return;
    }

    $log_message = '[FX Memberships] ' . $message;

    if ( $data !== null ) {
        $log_message .= ' | Data: ' . print_r( $data, true );
    }

    error_log( $log_message );
}

/**
 * Verify nonce with standard response
 */
function fxm_verify_nonce( $nonce_name = 'fxm_nonce', $action = 'fxm_action' ) {
    if ( ! isset( $_REQUEST[ $nonce_name ] ) ) {
        return false;
    }

    return wp_verify_nonce( sanitize_text_field( $_REQUEST[ $nonce_name ] ), $action );
}

/**
 * Check if current user can manage plugin
 */
function fxm_current_user_can_manage() {
    return current_user_can( 'manage_options' );
}

/**
 * Get current user ID with fallback
 */
function fxm_get_current_user_id() {
    $user_id = get_current_user_id();
    return $user_id > 0 ? $user_id : 0;
}

/**
 * Send JSON success response
 */
function fxm_json_success( $data = null, $message = '' ) {
    wp_send_json_success(
        [
            'message' => $message,
            'data'    => $data,
        ]
    );
}

/**
 * Send JSON error response
 */
function fxm_json_error( $message = '', $data = null ) {
    wp_send_json_error(
        [
            'message' => $message,
            'data'    => $data,
        ]
    );
}
