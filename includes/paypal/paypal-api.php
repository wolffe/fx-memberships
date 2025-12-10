<?php
/**
 * FX Memberships - PayPal API Functions
 *
 * Core PayPal API wrapper functions.
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Get PayPal API base URL
 */
function fxm_paypal_get_api_url() {
    $mode = fxm_get_paypal_mode();

    if ( $mode === 'live' ) {
        return 'https://api-m.paypal.com';
    }

    return 'https://api-m.sandbox.paypal.com';
}

/**
 * Get PayPal access token
 */
function fxm_paypal_get_access_token() {
    // Check cache
    $cached_token = get_transient( 'fxm_paypal_access_token' );

    if ( $cached_token !== false ) {
        return $cached_token;
    }

    $client_id = fxm_get_paypal_client_id();
    $secret    = fxm_get_paypal_secret();

    if ( empty( $client_id ) || empty( $secret ) ) {
        fxm_log( 'PayPal credentials not configured' );
        return null;
    }

    $url = fxm_paypal_get_api_url() . '/v1/oauth2/token';

    $response = wp_remote_post(
        $url,
        [
            'headers' => [
                'Authorization' => 'Basic ' . base64_encode( $client_id . ':' . $secret ),
                'Content-Type'  => 'application/x-www-form-urlencoded',
            ],
            'body'    => 'grant_type=client_credentials',
            'timeout' => 30,
        ]
    );

    if ( is_wp_error( $response ) ) {
        fxm_log( 'PayPal token request failed', $response->get_error_message() );
        return null;
    }

    $body = wp_remote_retrieve_body( $response );
    $data = json_decode( $body, true );

    if ( empty( $data['access_token'] ) ) {
        fxm_log( 'PayPal token response invalid', $body );
        return null;
    }

    $token      = $data['access_token'];
    $expires_in = $data['expires_in'] ?? 3600;

    // Cache token (subtract 60 seconds for safety margin)
    set_transient( 'fxm_paypal_access_token', $token, $expires_in - 60 );

    return $token;
}

/**
 * Make PayPal API request
 */
function fxm_paypal_api_request( $endpoint, $method = 'GET', $data = null ) {
    $token = fxm_paypal_get_access_token();

    if ( empty( $token ) ) {
        return new WP_Error( 'no_token', __( 'Could not get PayPal access token.', 'fx-memberships' ) );
    }

    $url = fxm_paypal_get_api_url() . '/' . ltrim( $endpoint, '/' );

    $args = [
        'method'  => $method,
        'headers' => [
            'Authorization' => 'Bearer ' . $token,
            'Content-Type'  => 'application/json',
        ],
        'timeout' => 30,
    ];

    if ( $data !== null && in_array( $method, [ 'POST', 'PUT', 'PATCH' ], true ) ) {
        $args['body'] = json_encode( $data );
    }

    $response = wp_remote_request( $url, $args );

    if ( is_wp_error( $response ) ) {
        fxm_log( 'PayPal API error', $response->get_error_message() );
        return $response;
    }

    $body        = wp_remote_retrieve_body( $response );
    $status_code = wp_remote_retrieve_response_code( $response );

    // Empty response for some successful requests
    if ( empty( $body ) && $status_code >= 200 && $status_code < 300 ) {
        return [ 'status' => 'success' ];
    }

    $result = json_decode( $body, true );

    if ( json_last_error() !== JSON_ERROR_NONE ) {
        return new WP_Error( 'json_error', __( 'Invalid response from PayPal.', 'fx-memberships' ) );
    }

    // Check for errors
    if ( $status_code >= 400 ) {
        $error_message = $result['message'] ?? $result['error_description'] ?? __( 'PayPal API error.', 'fx-memberships' );
        return new WP_Error( 'paypal_error', $error_message, $result );
    }

    return $result;
}

/**
 * Get subscription from PayPal
 */
function fxm_paypal_get_subscription( $subscription_id ) {
    if ( empty( $subscription_id ) ) {
        return null;
    }

    $result = fxm_paypal_api_request( '/v1/billing/subscriptions/' . $subscription_id );

    if ( is_wp_error( $result ) ) {
        fxm_log( 'PayPal subscription retrieval failed', $result->get_error_message() );
        return null;
    }

    return $result;
}

/**
 * Verify and sync subscription status from PayPal
 */
function fxm_paypal_verify_subscription( $subscription_id ) {
    $subscription = fxm_paypal_get_subscription( $subscription_id );

    if ( ! $subscription ) {
        return false;
    }

    // Find user by subscription ID
    $user = fxm_get_user_by_subscription_id( $subscription_id );

    if ( ! $user ) {
        fxm_log( 'No user found for PayPal subscription', $subscription_id );
        return false;
    }

    // Map PayPal status to our status
    $status_map = [
        'APPROVAL_PENDING' => 'incomplete',
        'APPROVED'         => 'incomplete',
        'ACTIVE'           => 'active',
        'SUSPENDED'        => 'paused',
        'CANCELLED'        => 'canceled',
        'EXPIRED'          => 'expired',
    ];

    $status = $status_map[ $subscription['status'] ] ?? strtolower( $subscription['status'] );

    // Get billing info for period end
    $period_end = null;

    if ( ! empty( $subscription['billing_info']['next_billing_time'] ) ) {
        $period_end = strtotime( $subscription['billing_info']['next_billing_time'] );
    }

    // Update user subscription data
    $update_data = [
        'subscription_status' => $status,
    ];

    if ( $period_end ) {
        $update_data['subscription_end'] = $period_end;
    }

    fxm_update_user_subscription( $user->ID, $update_data );

    return true;
}

/**
 * Cancel subscription in PayPal
 */
function fxm_paypal_cancel_subscription( $subscription_id, $reason = '' ) {
    if ( empty( $subscription_id ) ) {
        return false;
    }

    $data = [];

    if ( ! empty( $reason ) ) {
        $data['reason'] = $reason;
    }

    $result = fxm_paypal_api_request(
        '/v1/billing/subscriptions/' . $subscription_id . '/cancel',
        'POST',
        $data
    );

    if ( is_wp_error( $result ) ) {
        fxm_log( 'PayPal subscription cancellation failed', $result->get_error_message() );
        return false;
    }

    return true;
}

/**
 * Suspend subscription in PayPal
 */
function fxm_paypal_suspend_subscription( $subscription_id, $reason = '' ) {
    if ( empty( $subscription_id ) ) {
        return false;
    }

    $data = [];

    if ( ! empty( $reason ) ) {
        $data['reason'] = $reason;
    }

    $result = fxm_paypal_api_request(
        '/v1/billing/subscriptions/' . $subscription_id . '/suspend',
        'POST',
        $data
    );

    if ( is_wp_error( $result ) ) {
        fxm_log( 'PayPal subscription suspension failed', $result->get_error_message() );
        return false;
    }

    return true;
}

/**
 * Reactivate subscription in PayPal
 */
function fxm_paypal_activate_subscription( $subscription_id, $reason = '' ) {
    if ( empty( $subscription_id ) ) {
        return false;
    }

    $data = [];

    if ( ! empty( $reason ) ) {
        $data['reason'] = $reason;
    }

    $result = fxm_paypal_api_request(
        '/v1/billing/subscriptions/' . $subscription_id . '/activate',
        'POST',
        $data
    );

    if ( is_wp_error( $result ) ) {
        fxm_log( 'PayPal subscription activation failed', $result->get_error_message() );
        return false;
    }

    return true;
}
