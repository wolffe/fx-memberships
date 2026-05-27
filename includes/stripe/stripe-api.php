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
    \Stripe\Stripe::setApiVersion( '2025-11-17.clover' );

    $initialized = true;
    return true;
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
