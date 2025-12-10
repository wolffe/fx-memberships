<?php
/**
 * FX Memberships - PayPal Checkout
 *
 * Generate PayPal subscription URLs.
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Get PayPal Subscribe URL for a plan
 */
function fxm_paypal_get_subscribe_url( $plan_id, $user_id = null, $args = [] ) {
    if ( empty( $plan_id ) ) {
        return '';
    }

    $defaults = [
        'level'      => '',
        'return_url' => '',
        'cancel_url' => '',
    ];

    $args = wp_parse_args( $args, $defaults );

    // Build return/cancel URLs
    $return_url = ! empty( $args['return_url'] ) ? $args['return_url'] : fxm_get_success_url( $args['level'] );
    $cancel_url = ! empty( $args['cancel_url'] ) ? $args['cancel_url'] : fxm_get_cancel_url( $args['level'] );

    // Build subscription data
    $subscription_data = [
        'plan_id'             => $plan_id,
        'application_context' => [
            'brand_name'          => get_bloginfo( 'name' ),
            'locale'              => str_replace( '_', '-', get_locale() ),
            'shipping_preference' => 'NO_SHIPPING',
            'user_action'         => 'SUBSCRIBE_NOW',
            'return_url'          => $return_url,
            'cancel_url'          => $cancel_url,
        ],
    ];

    // Add custom ID if user is logged in
    if ( $user_id === null ) {
        $user_id = get_current_user_id();
    }

    if ( $user_id > 0 ) {
        $user = get_userdata( $user_id );

        if ( $user ) {
            $subscription_data['custom_id'] = (string) $user_id;

            // Pre-fill subscriber info
            $subscription_data['subscriber'] = [
                'email_address' => $user->user_email,
            ];

            if ( ! empty( $user->first_name ) || ! empty( $user->last_name ) ) {
                $subscription_data['subscriber']['name'] = [
                    'given_name' => $user->first_name,
                    'surname'    => $user->last_name,
                ];
            }
        }
    }

    // Create subscription via API
    $result = fxm_paypal_api_request( '/v1/billing/subscriptions', 'POST', $subscription_data );

    if ( is_wp_error( $result ) ) {
        fxm_log( 'PayPal subscription creation failed', $result->get_error_message() );
        return '';
    }

    // Find approve link
    $approve_url = '';

    if ( ! empty( $result['links'] ) ) {
        foreach ( $result['links'] as $link ) {
            if ( $link['rel'] === 'approve' ) {
                $approve_url = $link['href'];
                break;
            }
        }
    }

    if ( empty( $approve_url ) ) {
        fxm_log( 'PayPal subscription missing approve link', $result );
        return '';
    }

    return $approve_url;
}

/**
 * Get PayPal subscription button link (simpler alternative)
 *
 * This generates a direct link using hosted buttons.
 * Create the button in PayPal Dashboard first.
 */
function fxm_paypal_get_button_url( $plan_id, $user_id = null ) {
    if ( empty( $plan_id ) ) {
        return '';
    }

    $mode     = fxm_get_paypal_mode();
    $base_url = ( $mode === 'live' )
        ? 'https://www.paypal.com/webapps/billing/plans/subscribe'
        : 'https://www.sandbox.paypal.com/webapps/billing/plans/subscribe';

    $params = [
        'plan_id' => $plan_id,
    ];

    // Add custom ID if user is logged in
    if ( $user_id === null ) {
        $user_id = get_current_user_id();
    }

    if ( $user_id > 0 ) {
        $user = get_userdata( $user_id );

        if ( $user ) {
            // Note: PayPal button links have limited customization
            // The custom_id must be set via API subscription creation
        }
    }

    return add_query_arg( $params, $base_url );
}
