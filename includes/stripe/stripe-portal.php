<?php
/**
 * FX Memberships - Stripe Customer Portal
 *
 * Generate Stripe Customer Portal URLs.
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Get Stripe Customer Portal URL
 */
function fxm_stripe_get_portal_url( $customer_id, $return_url = null ) {
    if ( ! fxm_stripe_init() ) {
        return '';
    }

    if ( empty( $customer_id ) ) {
        return '';
    }

    if ( $return_url === null ) {
        $return_url = fxm_get_account_url();
    }

    try {
        $session = \Stripe\BillingPortal\Session::create(
            [
                'customer'   => $customer_id,
                'return_url' => $return_url,
            ]
        );

        return $session->url;
    } catch ( \Exception $e ) {
        fxm_log( 'Stripe Portal session creation failed', $e->getMessage() );
        return '';
    }
}

/**
 * Handle portal redirect (AJAX endpoint)
 */
add_action(
    'wp_ajax_fxm_stripe_portal',
    function () {
        if ( ! wp_verify_nonce( sanitize_text_field( $_POST['nonce'] ?? '' ), 'fxm_frontend' ) ) {
            wp_send_json_error( [ 'message' => __( 'Security check failed.', 'fx-memberships' ) ] );
        }

        $user_id = get_current_user_id();

        if ( $user_id <= 0 ) {
            wp_send_json_error( [ 'message' => __( 'You must be logged in.', 'fx-memberships' ) ] );
        }

        $subscription = fxm_get_user_subscription_data( $user_id );

        if ( $subscription['subscription_provider'] !== 'stripe' || empty( $subscription['customer_id'] ) ) {
            wp_send_json_error( [ 'message' => __( 'Could not create portal session.', 'fx-memberships' ) ] );
        }

        $portal_url = fxm_stripe_get_portal_url( $subscription['customer_id'] );

        if ( empty( $portal_url ) ) {
            wp_send_json_error( [ 'message' => __( 'Could not create portal session.', 'fx-memberships' ) ] );
        }

        wp_send_json_success( [ 'url' => $portal_url ] );
    }
);
