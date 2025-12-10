<?php
/**
 * FX Memberships - Stripe Webhooks
 *
 * Handle incoming Stripe webhook events.
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handle Stripe webhook
 */
function fxm_stripe_webhook_handler( WP_REST_Request $request ) {
    $payload        = $request->get_body();
    $sig_header     = $request->get_header( 'Stripe-Signature' );
    $webhook_secret = fxm_get_setting( 'stripe_webhook_secret', '' );

    // Log webhook receipt
    fxm_log( 'Stripe webhook received' );

    // Verify webhook signature if secret is configured
    if ( ! empty( $webhook_secret ) ) {
        if ( ! fxm_stripe_verify_webhook_signature( $payload, $sig_header, $webhook_secret ) ) {
            fxm_log( 'Stripe webhook signature verification failed' );
            return new WP_REST_Response( [ 'error' => 'Invalid signature' ], 400 );
        }
    }

    // Parse event
    $event = json_decode( $payload, true );

    if ( json_last_error() !== JSON_ERROR_NONE ) {
        return new WP_REST_Response( [ 'error' => 'Invalid JSON' ], 400 );
    }

    $event_type = $event['type'] ?? '';
    $event_data = $event['data']['object'] ?? [];

    fxm_log( 'Stripe webhook event', $event_type );

    // Handle event types
    switch ( $event_type ) {
        case 'checkout.session.completed':
            fxm_stripe_handle_checkout_completed( $event_data );
            break;

        case 'customer.subscription.created':
            fxm_stripe_handle_subscription_created( $event_data );
            break;

        case 'customer.subscription.updated':
            fxm_stripe_handle_subscription_updated( $event_data );
            break;

        case 'customer.subscription.deleted':
            fxm_stripe_handle_subscription_deleted( $event_data );
            break;

        case 'invoice.payment_succeeded':
            fxm_stripe_handle_invoice_paid( $event_data );
            break;

        case 'invoice.payment_failed':
            fxm_stripe_handle_invoice_failed( $event_data );
            break;

        default:
            // Unhandled event type - just acknowledge
            break;
    }

    // Fire action for custom handling
    do_action( 'fxm_stripe_webhook_' . str_replace( '.', '_', $event_type ), $event_data, $event );
    do_action( 'fxm_stripe_webhook', $event_type, $event_data, $event );

    return new WP_REST_Response( [ 'received' => true ], 200 );
}

/**
 * Verify Stripe webhook signature
 */
function fxm_stripe_verify_webhook_signature( $payload, $sig_header, $secret ) {
    if ( empty( $sig_header ) || empty( $secret ) ) {
        return false;
    }

    // Parse signature header
    $elements   = explode( ',', $sig_header );
    $timestamp  = null;
    $signatures = [];

    foreach ( $elements as $element ) {
        $parts = explode( '=', $element, 2 );

        if ( count( $parts ) === 2 ) {
            if ( $parts[0] === 't' ) {
                $timestamp = $parts[1];
            } elseif ( $parts[0] === 'v1' ) {
                $signatures[] = $parts[1];
            }
        }
    }

    if ( $timestamp === null || empty( $signatures ) ) {
        return false;
    }

    // Check timestamp (within 5 minutes)
    if ( abs( time() - intval( $timestamp ) ) > 300 ) {
        fxm_log( 'Stripe webhook timestamp too old' );
        return false;
    }

    // Compute expected signature
    $signed_payload = $timestamp . '.' . $payload;
    $expected_sig   = hash_hmac( 'sha256', $signed_payload, $secret );

    // Compare signatures
    foreach ( $signatures as $sig ) {
        if ( hash_equals( $expected_sig, $sig ) ) {
            return true;
        }
    }

    return false;
}

/**
 * Handle checkout.session.completed
 */
function fxm_stripe_handle_checkout_completed( $session ) {
    // Only handle subscription checkouts
    if ( ( $session['mode'] ?? '' ) !== 'subscription' ) {
        return;
    }

    $subscription_id     = $session['subscription'] ?? '';
    $customer_id         = $session['customer'] ?? '';
    $client_reference_id = $session['client_reference_id'] ?? '';
    $customer_email      = $session['customer_details']['email'] ?? $session['customer_email'] ?? '';

    if ( empty( $subscription_id ) ) {
        fxm_log( 'No subscription ID in checkout session' );
        return;
    }

    // Find or create user
    $user_id = null;

    // Try client reference ID first (WordPress user ID)
    if ( ! empty( $client_reference_id ) && is_numeric( $client_reference_id ) ) {
        $user = get_userdata( intval( $client_reference_id ) );

        if ( $user ) {
            $user_id = $user->ID;
        }
    }

    // Try by customer ID
    if ( ! $user_id && ! empty( $customer_id ) ) {
        $user = fxm_get_user_by_customer_id( $customer_id, 'stripe' );

        if ( $user ) {
            $user_id = $user->ID;
        }
    }

    // Try by email
    if ( ! $user_id && ! empty( $customer_email ) ) {
        $user = get_user_by( 'email', $customer_email );

        if ( $user ) {
            $user_id = $user->ID;
        }
    }

    // Create new user if needed
    if ( ! $user_id && ! empty( $customer_email ) ) {
        $customer_name = $session['customer_details']['name'] ?? '';
        $name_parts    = explode( ' ', $customer_name, 2 );

        $result = fxm_create_user_from_checkout(
            [
                'email'      => $customer_email,
                'name'       => $customer_name,
                'first_name' => $name_parts[0] ?? '',
                'last_name'  => $name_parts[1] ?? '',
            ]
        );

        if ( ! is_wp_error( $result ) ) {
            $user_id = $result;
        } else {
            fxm_log( 'Failed to create user from checkout', $result->get_error_message() );
            return;
        }
    }

    if ( ! $user_id ) {
        fxm_log( 'Could not find or create user for checkout session' );
        return;
    }

    // Get membership level from metadata
    $level = $session['metadata']['level'] ?? '';

    if ( empty( $level ) ) {
        // Try to determine level from subscription metadata or price
        $level = fxm_stripe_get_level_from_subscription( $subscription_id );
    }

    // Get subscription details from Stripe
    $subscription     = fxm_stripe_get_subscription( $subscription_id );
    $subscription_end = $subscription ? $subscription->current_period_end : null;

    // Create subscription
    fxm_create_user_subscription(
        $user_id,
        [
            'subscription_id'       => $subscription_id,
            'subscription_status'   => 'active',
            'subscription_provider' => 'stripe',
            'customer_id'           => $customer_id,
            'membership_level'      => $level,
            'subscription_end'      => $subscription_end,
        ]
    );

    fxm_log(
        'Subscription created for user',
        [
            'user_id'         => $user_id,
            'subscription_id' => $subscription_id,
        ]
    );
}

/**
 * Handle customer.subscription.created
 */
function fxm_stripe_handle_subscription_created( $subscription ) {
    // This is often handled by checkout.session.completed
    // But handle it in case subscription was created directly

    $subscription_id = $subscription['id'] ?? '';
    $customer_id     = $subscription['customer'] ?? '';

    // Check if we already have this subscription
    $existing = fxm_get_user_by_subscription_id( $subscription_id );

    if ( $existing ) {
        // Already processed
        return;
    }

    // Find user by customer ID
    $user = fxm_get_user_by_customer_id( $customer_id, 'stripe' );

    if ( ! $user ) {
        fxm_log( 'No user found for subscription created', $subscription_id );
        return;
    }

    $level = $subscription['metadata']['level'] ?? '';

    if ( empty( $level ) ) {
        $level = fxm_stripe_get_level_from_price( $subscription['items']['data'][0]['price']['id'] ?? '' );
    }

    fxm_create_user_subscription(
        $user->ID,
        [
            'subscription_id'       => $subscription_id,
            'subscription_status'   => $subscription['status'],
            'subscription_provider' => 'stripe',
            'customer_id'           => $customer_id,
            'membership_level'      => $level,
            'subscription_end'      => $subscription['current_period_end'] ?? null,
        ]
    );
}

/**
 * Handle customer.subscription.updated
 */
function fxm_stripe_handle_subscription_updated( $subscription ) {
    $subscription_id = $subscription['id'] ?? '';

    $user = fxm_get_user_by_subscription_id( $subscription_id );

    if ( ! $user ) {
        fxm_log( 'No user found for subscription update', $subscription_id );
        return;
    }

    // Map Stripe status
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

    $status = $status_map[ $subscription['status'] ] ?? $subscription['status'];

    fxm_update_user_subscription(
        $user->ID,
        [
            'subscription_status' => $status,
            'subscription_end'    => $subscription['current_period_end'] ?? null,
        ]
    );
}

/**
 * Handle customer.subscription.deleted
 */
function fxm_stripe_handle_subscription_deleted( $subscription ) {
    $subscription_id = $subscription['id'] ?? '';

    $user = fxm_get_user_by_subscription_id( $subscription_id );

    if ( ! $user ) {
        return;
    }

    fxm_update_user_subscription(
        $user->ID,
        [
            'subscription_status' => 'canceled',
        ]
    );
}

/**
 * Handle invoice.payment_succeeded
 */
function fxm_stripe_handle_invoice_paid( $invoice ) {
    $subscription_id = $invoice['subscription'] ?? '';

    if ( empty( $subscription_id ) ) {
        return;
    }

    $user = fxm_get_user_by_subscription_id( $subscription_id );

    if ( ! $user ) {
        return;
    }

    // Update period end from invoice lines
    $period_end = null;

    if ( ! empty( $invoice['lines']['data'] ) ) {
        foreach ( $invoice['lines']['data'] as $line ) {
            if ( ! empty( $line['period']['end'] ) ) {
                $period_end = $line['period']['end'];
                break;
            }
        }
    }

    $update_data = [
        'subscription_status' => 'active',
    ];

    if ( $period_end ) {
        $update_data['subscription_end'] = $period_end;
    }

    fxm_update_user_subscription( $user->ID, $update_data );
}

/**
 * Handle invoice.payment_failed
 */
function fxm_stripe_handle_invoice_failed( $invoice ) {
    $subscription_id = $invoice['subscription'] ?? '';

    if ( empty( $subscription_id ) ) {
        return;
    }

    $user = fxm_get_user_by_subscription_id( $subscription_id );

    if ( ! $user ) {
        return;
    }

    fxm_update_user_subscription(
        $user->ID,
        [
            'subscription_status' => 'past_due',
        ]
    );
}

/**
 * Get membership level from Stripe subscription
 */
function fxm_stripe_get_level_from_subscription( $subscription_id ) {
    $subscription = fxm_stripe_get_subscription( $subscription_id );

    if ( ! $subscription ) {
        return '';
    }

    // Check subscription metadata
    if ( ! empty( $subscription->metadata['level'] ) ) {
        return $subscription->metadata['level'];
    }

    // Get from price
    $price_id = $subscription->items->data[0]->price->id ?? '';

    return fxm_stripe_get_level_from_price( $price_id );
}

/**
 * Get membership level from Stripe price ID
 */
function fxm_stripe_get_level_from_price( $price_id ) {
    if ( empty( $price_id ) ) {
        return '';
    }

    $levels = fxm_get_membership_levels();

    foreach ( $levels as $slug => $level ) {
        if ( ( $level['stripe_price_id'] ?? '' ) === $price_id ) {
            return $slug;
        }
    }

    return '';
}
