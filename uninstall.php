<?php
/**
 * FX Memberships - Uninstall
 *
 * Removes all plugin data when the plugin is deleted.
 */

// Exit if not called from WordPress uninstall
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Option to preserve data on uninstall
$preserve_data = get_option( 'fxm_preserve_data_on_uninstall', false );

if ( $preserve_data ) {
    return;
}

// Delete options
delete_option( 'fxm_settings' );
delete_option( 'fxm_membership_levels' );
delete_option( 'fxm_version' );
delete_option( 'fxm_preserve_data_on_uninstall' );

// Delete transients
delete_transient( 'fxm_paypal_access_token' );

// Delete user meta for all users
$meta_keys = [
    '_fxm_subscription_id',
    '_fxm_subscription_status',
    '_fxm_subscription_provider',
    '_fxm_customer_id',
    '_fxm_membership_level',
    '_fxm_subscription_start',
    '_fxm_subscription_end',
    '_fxm_subscription_updated',
];

global $wpdb;

foreach ( $meta_keys as $meta_key ) {
    $wpdb->delete(
        $wpdb->usermeta,
        [ 'meta_key' => $meta_key ],
        [ '%s' ]
    );
}

// Note: We don't delete the pages created by the plugin
// as they may contain custom content the user wants to keep.
