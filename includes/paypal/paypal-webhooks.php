<?php
/**
 * FX Memberships - PayPal Webhooks
 *
 * Handle incoming PayPal webhook events.
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handle PayPal webhook
 */
function fxm_paypal_webhook_handler( WP_REST_Request $request ) {
    $payload = $request->get_body();
    $headers = $request->get_headers();

    // Log webhook receipt
    fxm_log( 'PayPal webhook received' );

    // Verify webhook signature
    $webhook_id = fxm_get_setting( 'paypal_webhook_id', '' );

    if ( ! empty( $webhook_id ) ) {
        $verification_data = [
            'auth_algo'         => $headers['paypal_auth_algo'][0] ?? '',
            'cert_url'          => $headers['paypal_cert_url'][0] ?? '',
            'transmission_id'   => $headers['paypal_transmission_id'][0] ?? '',
            'transmission_sig'  => $headers['paypal_transmission_sig'][0] ?? '',
            'transmission_time' => $headers['paypal_transmission_time'][0] ?? '',
            'webhook_id'        => $webhook_id,
            'webhook_event'     => json_decode( $payload, true ),
        ];

        if ( ! fxm_paypal_verify_webhook_signature( $verification_data ) ) {
            fxm_log( 'PayPal webhook signature verification failed' );
            return new WP_REST_Response( [ 'error' => 'Invalid signature' ], 400 );
        }
    }

    // Parse event
    $event = json_decode( $payload, true );

    if ( json_last_error() !== JSON_ERROR_NONE ) {
        return new WP_REST_Response( [ 'error' => 'Invalid JSON' ], 400 );
    }

    $event_type = $event['event_type'] ?? '';
    $resource   = $event['resource'] ?? [];

    fxm_log( 'PayPal webhook event', $event_type );

    // Handle event types
    switch ( $event_type ) {
        case 'BILLING.SUBSCRIPTION.CREATED':
            fxm_paypal_handle_subscription_created( $resource );
            break;

        case 'BILLING.SUBSCRIPTION.ACTIVATED':
            fxm_paypal_handle_subscription_activated( $resource );
            break;

        case 'BILLING.SUBSCRIPTION.UPDATED':
            fxm_paypal_handle_subscription_updated( $resource );
            break;

        case 'BILLING.SUBSCRIPTION.SUSPENDED':
            fxm_paypal_handle_subscription_suspended( $resource );
            break;

        case 'BILLING.SUBSCRIPTION.CANCELLED':
            fxm_paypal_handle_subscription_cancelled( $resource );
            break;

        case 'BILLING.SUBSCRIPTION.EXPIRED':
            fxm_paypal_handle_subscription_expired( $resource );
            break;

        case 'PAYMENT.SALE.COMPLETED':
            fxm_paypal_handle_payment_completed( $resource );
            break;

        default:
            // Unhandled event type - just acknowledge
            break;
    }

    // Fire action for custom handling
    do_action( 'fxm_paypal_webhook_' . strtolower( str_replace( '.', '_', $event_type ) ), $resource, $event );
    do_action( 'fxm_paypal_webhook', $event_type, $resource, $event );

    return new WP_REST_Response( [ 'received' => true ], 200 );
}

/**
 * Verify PayPal webhook signature
 */
function fxm_paypal_verify_webhook_signature( $data ) {
    if ( empty( $data['auth_algo'] ) || empty( $data['transmission_id'] ) ) {
        return false;
    }

    $result = fxm_paypal_api_request( '/v1/notifications/verify-webhook-signature', 'POST', $data );

    if ( is_wp_error( $result ) ) {
        fxm_log( 'PayPal webhook verification request failed', $result->get_error_message() );
        return false;
    }

    return ( $result['verification_status'] ?? '' ) === 'SUCCESS';
}

/**
 * Handle BILLING.SUBSCRIPTION.CREATED
 */
function fxm_paypal_handle_subscription_created( $subscription ) {
    $subscription_id = $subscription['id'] ?? '';
    $custom_id       = $subscription['custom_id'] ?? '';

    fxm_log( 'PayPal subscription created', $subscription_id );

    // Subscription is created but not yet active
    // We'll wait for ACTIVATED event to create the user subscription
}

/**
 * Handle BILLING.SUBSCRIPTION.ACTIVATED
 */
function fxm_paypal_handle_subscription_activated( $subscription ) {
    $subscription_id  = $subscription['id'] ?? '';
    $custom_id        = $subscription['custom_id'] ?? '';
    $plan_id          = $subscription['plan_id'] ?? '';
    $subscriber_email = $subscription['subscriber']['email_address'] ?? '';

    if ( empty( $subscription_id ) ) {
        fxm_log( 'No subscription ID in PayPal activation' );
        return;
    }

    // Check if we already have this subscription
    $existing = fxm_get_user_by_subscription_id( $subscription_id );

    if ( $existing ) {
        // Just update status
        fxm_update_user_subscription(
            $existing->ID,
            [
                'subscription_status' => 'active',
            ]
        );
        return;
    }

    // Find or create user
    $user_id = null;

    // Try custom_id first (WordPress user ID)
    if ( ! empty( $custom_id ) && is_numeric( $custom_id ) ) {
        $user = get_userdata( intval( $custom_id ) );

        if ( $user ) {
            $user_id = $user->ID;
        }
    }

    // Try by email
    if ( ! $user_id && ! empty( $subscriber_email ) ) {
        $user = get_user_by( 'email', $subscriber_email );

        if ( $user ) {
            $user_id = $user->ID;
        }
    }

    // Create new user if needed
    if ( ! $user_id && ! empty( $subscriber_email ) ) {
        $subscriber_name = '';

        if ( ! empty( $subscription['subscriber']['name'] ) ) {
            $name            = $subscription['subscriber']['name'];
            $subscriber_name = trim( ( $name['given_name'] ?? '' ) . ' ' . ( $name['surname'] ?? '' ) );
        }

        $result = fxm_create_user_from_checkout(
            [
                'email'      => $subscriber_email,
                'name'       => $subscriber_name,
                'first_name' => $subscription['subscriber']['name']['given_name'] ?? '',
                'last_name'  => $subscription['subscriber']['name']['surname'] ?? '',
            ]
        );

        if ( ! is_wp_error( $result ) ) {
            $user_id = $result;
        } else {
            fxm_log( 'Failed to create user from PayPal', $result->get_error_message() );
            return;
        }
    }

    if ( ! $user_id ) {
        fxm_log( 'Could not find or create user for PayPal subscription' );
        return;
    }

    // Get membership level from plan ID
    $level = fxm_paypal_get_level_from_plan( $plan_id );

    // Get billing info for period end
    $period_end = null;

    if ( ! empty( $subscription['billing_info']['next_billing_time'] ) ) {
        $period_end = strtotime( $subscription['billing_info']['next_billing_time'] );
    }

    // Create subscription
    fxm_create_user_subscription(
        $user_id,
        [
            'subscription_id'       => $subscription_id,
            'subscription_status'   => 'active',
            'subscription_provider' => 'paypal',
            'customer_id'           => $subscription['subscriber']['payer_id'] ?? '',
            'membership_level'      => $level,
            'subscription_end'      => $period_end,
        ]
    );

    fxm_log(
        'PayPal subscription activated for user',
        [
            'user_id'         => $user_id,
            'subscription_id' => $subscription_id,
        ]
    );
}

/**
 * Handle BILLING.SUBSCRIPTION.UPDATED
 */
function fxm_paypal_handle_subscription_updated( $subscription ) {
    $subscription_id = $subscription['id'] ?? '';

    $user = fxm_get_user_by_subscription_id( $subscription_id );

    if ( ! $user ) {
        fxm_log( 'No user found for PayPal subscription update', $subscription_id );
        return;
    }

    // Map PayPal status
    $status_map = [
        'APPROVAL_PENDING' => 'incomplete',
        'APPROVED'         => 'incomplete',
        'ACTIVE'           => 'active',
        'SUSPENDED'        => 'paused',
        'CANCELLED'        => 'canceled',
        'EXPIRED'          => 'expired',
    ];

    $paypal_status = $subscription['status'] ?? 'ACTIVE';
    $status        = $status_map[ $paypal_status ] ?? strtolower( $paypal_status );

    // Get billing info for period end
    $period_end = null;

    if ( ! empty( $subscription['billing_info']['next_billing_time'] ) ) {
        $period_end = strtotime( $subscription['billing_info']['next_billing_time'] );
    }

    $update_data = [
        'subscription_status' => $status,
    ];

    if ( $period_end ) {
        $update_data['subscription_end'] = $period_end;
    }

    fxm_update_user_subscription( $user->ID, $update_data );
}

/**
 * Handle BILLING.SUBSCRIPTION.SUSPENDED
 */
function fxm_paypal_handle_subscription_suspended( $subscription ) {
    $subscription_id = $subscription['id'] ?? '';

    $user = fxm_get_user_by_subscription_id( $subscription_id );

    if ( ! $user ) {
        return;
    }

    fxm_update_user_subscription(
        $user->ID,
        [
            'subscription_status' => 'paused',
        ]
    );
}

/**
 * Handle BILLING.SUBSCRIPTION.CANCELLED
 */
function fxm_paypal_handle_subscription_cancelled( $subscription ) {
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
 * Handle BILLING.SUBSCRIPTION.EXPIRED
 */
function fxm_paypal_handle_subscription_expired( $subscription ) {
    $subscription_id = $subscription['id'] ?? '';

    $user = fxm_get_user_by_subscription_id( $subscription_id );

    if ( ! $user ) {
        return;
    }

    fxm_update_user_subscription(
        $user->ID,
        [
            'subscription_status' => 'expired',
        ]
    );
}

/**
 * Handle PAYMENT.SALE.COMPLETED
 */
function fxm_paypal_handle_payment_completed( $sale ) {
    $billing_agreement_id = $sale['billing_agreement_id'] ?? '';

    if ( empty( $billing_agreement_id ) ) {
        return;
    }

    $user = fxm_get_user_by_subscription_id( $billing_agreement_id );

    if ( ! $user ) {
        return;
    }

    // Refresh subscription to get updated billing info
    fxm_paypal_verify_subscription( $billing_agreement_id );
}

/**
 * Get membership level from PayPal plan ID
 */
function fxm_paypal_get_level_from_plan( $plan_id ) {
    if ( empty( $plan_id ) ) {
        return '';
    }

    $levels = fxm_get_membership_levels();

    foreach ( $levels as $slug => $level ) {
        if ( ( $level['paypal_plan_id'] ?? '' ) === $plan_id ) {
            return $slug;
        }
    }

    return '';
}
