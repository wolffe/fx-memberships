<?php
/**
 * FX Memberships - Stripe API Functions
 *
 * Core Stripe API wrapper functions.
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Load Stripe PHP library
if ( ! class_exists( '\Stripe\Stripe' ) ) {
    $stripe_lib = FXM_PLUGIN_DIR . 'vendor/stripe-php/init.php';

    if ( file_exists( $stripe_lib ) ) {
        require_once $stripe_lib;
    }
}

/**
 * Initialize Stripe with API key
 */
function fxm_stripe_init() {
    static $initialized = false;

    if ( $initialized ) {
        return true;
    }

    if ( ! class_exists( '\Stripe\Stripe' ) ) {
        fxm_log( 'Stripe library not loaded' );
        return false;
    }

    $secret_key = fxm_get_stripe_secret_key();

    if ( empty( $secret_key ) ) {
        fxm_log( 'Stripe secret key not configured' );
        return false;
    }

    \Stripe\Stripe::setApiKey( $secret_key );
    \Stripe\Stripe::setApiVersion( '2023-10-16' );

    $initialized = true;
    return true;
}

/**
 * Get Stripe API base URL
 */
function fxm_stripe_get_api_url() {
    return 'https://api.stripe.com/v1';
}

/**
 * Make Stripe API request (fallback if library not available)
 */
function fxm_stripe_api_request( $endpoint, $method = 'GET', $data = [] ) {
    $secret_key = fxm_get_stripe_secret_key();

    if ( empty( $secret_key ) ) {
        return new WP_Error( 'no_api_key', __( 'Stripe API key not configured.', 'fx-memberships' ) );
    }

    $url = fxm_stripe_get_api_url() . '/' . ltrim( $endpoint, '/' );

    $args = [
        'method'  => $method,
        'headers' => [
            'Authorization' => 'Bearer ' . $secret_key,
            'Content-Type'  => 'application/x-www-form-urlencoded',
        ],
        'timeout' => 30,
    ];

    if ( ! empty( $data ) && in_array( $method, [ 'POST', 'PUT', 'PATCH' ], true ) ) {
        $args['body'] = http_build_query( $data );
    }

    $response = wp_remote_request( $url, $args );

    if ( is_wp_error( $response ) ) {
        fxm_log( 'Stripe API error', $response->get_error_message() );
        return $response;
    }

    $body = wp_remote_retrieve_body( $response );
    $data = json_decode( $body, true );

    if ( json_last_error() !== JSON_ERROR_NONE ) {
        return new WP_Error( 'json_error', __( 'Invalid response from Stripe.', 'fx-memberships' ) );
    }

    if ( isset( $data['error'] ) ) {
        return new WP_Error(
            $data['error']['type'] ?? 'stripe_error',
            $data['error']['message'] ?? __( 'Stripe API error.', 'fx-memberships' )
        );
    }

    return $data;
}

/**
 * Get or create Stripe customer for user
 */
function fxm_stripe_get_or_create_customer( $user_id ) {
    if ( ! fxm_stripe_init() ) {
        return null;
    }

    $user = get_userdata( $user_id );

    if ( ! $user ) {
        return null;
    }

    // Check if customer already exists
    $customer_id = get_user_meta( $user_id, '_fxm_customer_id', true );

    if ( ! empty( $customer_id ) ) {
        // Verify customer still exists in Stripe
        try {
            $customer = \Stripe\Customer::retrieve( $customer_id );

            if ( ! $customer->deleted ) {
                return $customer_id;
            }
        } catch ( \Exception $e ) {
            fxm_log( 'Stripe customer lookup failed', $e->getMessage() );
        }
    }

    // Create new customer
    try {
        $customer = \Stripe\Customer::create(
            [
                'email'    => $user->user_email,
                'name'     => $user->display_name,
                'metadata' => [
                    'wp_user_id' => $user_id,
                ],
            ]
        );

        update_user_meta( $user_id, '_fxm_customer_id', $customer->id );

        return $customer->id;
    } catch ( \Exception $e ) {
        fxm_log( 'Stripe customer creation failed', $e->getMessage() );
        return null;
    }
}

/**
 * Get subscription from Stripe
 */
function fxm_stripe_get_subscription( $subscription_id ) {
    if ( ! fxm_stripe_init() ) {
        return null;
    }

    try {
        return \Stripe\Subscription::retrieve( $subscription_id );
    } catch ( \Exception $e ) {
        fxm_log( 'Stripe subscription retrieval failed', $e->getMessage() );
        return null;
    }
}

/**
 * Verify and sync subscription status from Stripe
 */
function fxm_stripe_verify_subscription( $subscription_id ) {
    $subscription = fxm_stripe_get_subscription( $subscription_id );

    if ( ! $subscription ) {
        return false;
    }

    // Find user by subscription ID
    $user = fxm_get_user_by_subscription_id( $subscription_id );

    if ( ! $user ) {
        // Try by customer ID
        $user = fxm_get_user_by_customer_id( $subscription->customer, 'stripe' );
    }

    if ( ! $user ) {
        fxm_log( 'No user found for subscription', $subscription_id );
        return false;
    }

    // Map Stripe status to our status
    $status_map = [
        'active'             => 'active',
        'trialing'           => 'trialing',
        'past_due'           => 'past_due',
        'canceled'           => 'canceled',
        'unpaid'             => 'past_due',
        'incomplete'         => 'incomplete',
        'incomplete_expired' => 'expired',
        'paused'             => 'paused',
    ];

    $status = $status_map[ $subscription->status ] ?? $subscription->status;

    // Update user subscription data
    fxm_update_user_subscription(
        $user->ID,
        [
            'subscription_status' => $status,
            'subscription_end'    => $subscription->current_period_end,
        ]
    );

    return true;
}

/**
 * Cancel subscription in Stripe
 */
function fxm_stripe_cancel_subscription( $subscription_id, $at_period_end = true ) {
    if ( ! fxm_stripe_init() ) {
        return false;
    }

    try {
        if ( $at_period_end ) {
            \Stripe\Subscription::update(
                $subscription_id,
                [
                    'cancel_at_period_end' => true,
                ]
            );
        } else {
            \Stripe\Subscription::cancel( $subscription_id );
        }

        return true;
    } catch ( \Exception $e ) {
        fxm_log( 'Stripe subscription cancellation failed', $e->getMessage() );
        return false;
    }
}
