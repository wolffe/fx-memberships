<?php
/**
 * FX Memberships - Admin AJAX Handlers
 *
 * AJAX endpoints for admin functionality.
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Sync subscription status
add_action( 'wp_ajax_fxm_sync_subscription', 'fxm_ajax_sync_subscription' );

// Manual status update
add_action( 'wp_ajax_fxm_update_subscription_status', 'fxm_ajax_update_subscription_status' );

/**
 * AJAX: Sync subscription status with provider
 */
function fxm_ajax_sync_subscription() {
    // Verify nonce
    if ( ! wp_verify_nonce( sanitize_text_field( $_POST['nonce'] ?? '' ), 'fxm_admin' ) ) {
        fxm_json_error( __( 'Security check failed.', 'fx-memberships' ) );
    }

    // Check permissions
    if ( ! current_user_can( 'manage_options' ) ) {
        fxm_json_error( __( 'Permission denied.', 'fx-memberships' ) );
    }

    $user_id = absint( $_POST['user_id'] ?? 0 );

    if ( $user_id <= 0 ) {
        fxm_json_error( __( 'Invalid user ID.', 'fx-memberships' ) );
    }

    $subscription = fxm_get_user_subscription_data( $user_id );

    if ( empty( $subscription['subscription_id'] ) ) {
        fxm_json_error( __( 'No subscription found for this user.', 'fx-memberships' ) );
    }

    $provider = $subscription['subscription_provider'];
    $result   = false;

    if ( $provider === 'stripe' && function_exists( 'fxm_stripe_verify_subscription' ) ) {
        $result = fxm_stripe_verify_subscription( $subscription['subscription_id'] );
    } elseif ( $provider === 'paypal' && function_exists( 'fxm_paypal_verify_subscription' ) ) {
        $result = fxm_paypal_verify_subscription( $subscription['subscription_id'] );
    }

    if ( $result === false ) {
        fxm_json_error( __( 'Could not sync with payment provider.', 'fx-memberships' ) );
    }

    fxm_json_success( fxm_get_user_subscription_data( $user_id ), __( 'Subscription synced successfully.', 'fx-memberships' ) );
}

/**
 * AJAX: Update subscription status manually
 */
function fxm_ajax_update_subscription_status() {
    // Verify nonce
    if ( ! wp_verify_nonce( sanitize_text_field( $_POST['nonce'] ?? '' ), 'fxm_admin' ) ) {
        fxm_json_error( __( 'Security check failed.', 'fx-memberships' ) );
    }

    // Check permissions
    if ( ! current_user_can( 'manage_options' ) ) {
        fxm_json_error( __( 'Permission denied.', 'fx-memberships' ) );
    }

    $user_id = absint( $_POST['user_id'] ?? 0 );
    $status  = sanitize_key( $_POST['status'] ?? '' );

    if ( $user_id <= 0 ) {
        fxm_json_error( __( 'Invalid user ID.', 'fx-memberships' ) );
    }

    $valid_statuses = array_keys( fxm_get_subscription_statuses() );

    if ( ! in_array( $status, $valid_statuses, true ) ) {
        fxm_json_error( __( 'Invalid status.', 'fx-memberships' ) );
    }

    fxm_update_user_subscription(
        $user_id,
        [
            'subscription_status' => $status,
        ]
    );

    fxm_json_success( null, __( 'Status updated successfully.', 'fx-memberships' ) );
}
