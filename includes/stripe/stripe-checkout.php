<?php
/**
 * FX Memberships - Stripe Checkout
 *
 * Generate Stripe Checkout session URLs.
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Get Stripe Checkout URL for a price
 */
function fxm_stripe_get_checkout_url( $price_id, $user_id = null, $args = [] ) {
    if ( ! fxm_stripe_init() ) {
        return '';
    }

    if ( empty( $price_id ) ) {
        return '';
    }

    $defaults = [
        'level'       => '',
        'success_url' => '',
        'cancel_url'  => '',
    ];

    $args = wp_parse_args( $args, $defaults );

    // Build success/cancel URLs
    $success_url = ! empty( $args['success_url'] ) ? $args['success_url'] : fxm_get_success_url( $args['level'] );
    $cancel_url  = ! empty( $args['cancel_url'] ) ? $args['cancel_url'] : fxm_get_cancel_url( $args['level'] );

    // Add session ID placeholder for success URL
    if ( strpos( $success_url, '{CHECKOUT_SESSION_ID}' ) === false ) {
        $success_url = add_query_arg( 'session_id', '{CHECKOUT_SESSION_ID}', $success_url );
    }

    // Build checkout session params
    $session_params = [
        'mode'                  => 'subscription',
        'line_items'            => [
            [
                'price'    => $price_id,
                'quantity' => 1,
            ],
        ],
        'success_url'           => $success_url,
        'cancel_url'            => $cancel_url,
        'allow_promotion_codes' => true,
    ];

    // Add metadata
    $metadata = [
        'level'  => $args['level'],
        'source' => 'fx_memberships',
    ];

    // If user is logged in, add their info
    if ( $user_id === null ) {
        $user_id = get_current_user_id();
    }

    if ( $user_id > 0 ) {
        $user = get_userdata( $user_id );

        if ( $user ) {
            // Try to get or create customer
            $customer_id = fxm_stripe_get_or_create_customer( $user_id );

            if ( $customer_id ) {
                $session_params['customer'] = $customer_id;
            } else {
                $session_params['customer_email'] = $user->user_email;
            }

            // Add client reference ID for linking
            $session_params['client_reference_id'] = (string) $user_id;
            $metadata['wp_user_id']                = $user_id;
        }
    }

    $session_params['subscription_data'] = [
        'metadata' => $metadata,
    ];

    try {
        $session = \Stripe\Checkout\Session::create( $session_params );
        return $session->url;
    } catch ( \Exception $e ) {
        fxm_log( 'Stripe Checkout session creation failed', $e->getMessage() );
        return '';
    }
}

/**
 * Get Stripe Checkout URL using Payment Links (simpler alternative)
 *
 * This uses pre-created Payment Links from the Stripe Dashboard
 * instead of creating Checkout Sessions via API.
 */
function fxm_stripe_get_payment_link_url( $payment_link_id, $user_id = null ) {
    if ( empty( $payment_link_id ) ) {
        return '';
    }

    // Payment links are in format: https://buy.stripe.com/xxxxx
    $url = 'https://buy.stripe.com/' . $payment_link_id;

    // Add client reference ID if user is logged in
    if ( $user_id === null ) {
        $user_id = get_current_user_id();
    }

    if ( $user_id > 0 ) {
        $user = get_userdata( $user_id );

        if ( $user ) {
            $url = add_query_arg(
                [
                    'client_reference_id' => $user_id,
                    'prefilled_email'     => urlencode( $user->user_email ),
                ],
                $url
            );
        }
    }

    return $url;
}
