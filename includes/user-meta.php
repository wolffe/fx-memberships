<?php
/**
 * FX Memberships - User Meta Functions
 *
 * Functions for managing user subscription data.
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Meta key prefix
define( 'FXM_META_PREFIX', '_fxm_' );

/**
 * Check if user has an active subscription
 */
function fxm_user_has_active_subscription( $user_id = null ) {
    if ( $user_id === null ) {
        $user_id = get_current_user_id();
    }

    if ( $user_id <= 0 ) {
        return false;
    }

    $status          = fxm_get_subscription_status( $user_id );
    $active_statuses = apply_filters( 'fxm_active_subscription_statuses', [ 'active', 'trialing' ] );

    return in_array( $status, $active_statuses, true );
}

/**
 * Get user's subscription status
 */
function fxm_get_subscription_status( $user_id = null ) {
    if ( $user_id === null ) {
        $user_id = get_current_user_id();
    }

    if ( $user_id <= 0 ) {
        return '';
    }

    return get_user_meta( $user_id, FXM_META_PREFIX . 'subscription_status', true );
}

/**
 * Get user's membership level
 */
function fxm_get_user_membership_level( $user_id = null ) {
    if ( $user_id === null ) {
        $user_id = get_current_user_id();
    }

    if ( $user_id <= 0 ) {
        return '';
    }

    return get_user_meta( $user_id, FXM_META_PREFIX . 'membership_level', true );
}

/**
 * Check if user has a specific capability/access level
 */
function fxm_user_has_capability( $capability, $user_id = null ) {
    if ( $user_id === null ) {
        $user_id = get_current_user_id();
    }

    if ( ! fxm_user_has_active_subscription( $user_id ) ) {
        return false;
    }

    $level_slug = fxm_get_user_membership_level( $user_id );

    if ( empty( $level_slug ) ) {
        return false;
    }

    $level = fxm_get_membership_level( $level_slug );

    if ( empty( $level ) || empty( $level['capabilities'] ) ) {
        return false;
    }

    $capabilities = apply_filters( 'fxm_level_capabilities', $level['capabilities'], $level_slug );

    return in_array( $capability, $capabilities, true );
}

/**
 * Get all subscription data for a user
 */
function fxm_get_user_subscription_data( $user_id = null ) {
    if ( $user_id === null ) {
        $user_id = get_current_user_id();
    }

    if ( $user_id <= 0 ) {
        return [];
    }

    return [
        'subscription_id'       => get_user_meta( $user_id, FXM_META_PREFIX . 'subscription_id', true ),
        'subscription_status'   => get_user_meta( $user_id, FXM_META_PREFIX . 'subscription_status', true ),
        'subscription_provider' => get_user_meta( $user_id, FXM_META_PREFIX . 'subscription_provider', true ),
        'customer_id'           => get_user_meta( $user_id, FXM_META_PREFIX . 'customer_id', true ),
        'membership_level'      => get_user_meta( $user_id, FXM_META_PREFIX . 'membership_level', true ),
        'subscription_start'    => get_user_meta( $user_id, FXM_META_PREFIX . 'subscription_start', true ),
        'subscription_end'      => get_user_meta( $user_id, FXM_META_PREFIX . 'subscription_end', true ),
        'subscription_updated'  => get_user_meta( $user_id, FXM_META_PREFIX . 'subscription_updated', true ),
    ];
}

/**
 * Update user subscription data
 */
function fxm_update_user_subscription( $user_id, $data ) {
    if ( $user_id <= 0 ) {
        return false;
    }

    $allowed_keys = [
        'subscription_id',
        'subscription_status',
        'subscription_provider',
        'customer_id',
        'membership_level',
        'subscription_start',
        'subscription_end',
    ];

    $old_data = fxm_get_user_subscription_data( $user_id );

    foreach ( $data as $key => $value ) {
        if ( in_array( $key, $allowed_keys, true ) ) {
            update_user_meta( $user_id, FXM_META_PREFIX . $key, $value );
        }
    }

    // Always update the timestamp
    update_user_meta( $user_id, FXM_META_PREFIX . 'subscription_updated', time() );

    // Fire action for subscription update
    do_action( 'fxm_subscription_updated', $user_id, $data, $old_data );

    // Fire specific status change actions
    if ( isset( $data['subscription_status'] ) ) {
        $old_status = $old_data['subscription_status'] ?? '';
        $new_status = $data['subscription_status'];

        if ( $old_status !== $new_status ) {
            do_action( 'fxm_subscription_status_changed', $user_id, $new_status, $old_status );

            if ( $new_status === 'active' && $old_status !== 'active' ) {
                do_action( 'fxm_subscription_activated', $user_id, $data );
            }

            if ( $new_status === 'canceled' ) {
                do_action( 'fxm_subscription_canceled', $user_id, $data );
            }

            if ( $new_status === 'expired' ) {
                do_action( 'fxm_subscription_expired', $user_id, $data );
            }
        }
    }

    return true;
}

/**
 * Create new subscription for user
 */
function fxm_create_user_subscription( $user_id, $data ) {
    $data['subscription_start'] = $data['subscription_start'] ?? time();

    fxm_update_user_subscription( $user_id, $data );

    do_action( 'fxm_subscription_created', $user_id, $data );

    return true;
}

/**
 * Cancel user subscription (updates meta only, does not cancel with provider)
 */
function fxm_cancel_user_subscription( $user_id ) {
    return fxm_update_user_subscription(
        $user_id,
        [
            'subscription_status' => 'canceled',
        ]
    );
}

/**
 * Delete all subscription data for user
 */
function fxm_delete_user_subscription_data( $user_id ) {
    $meta_keys = [
        'subscription_id',
        'subscription_status',
        'subscription_provider',
        'customer_id',
        'membership_level',
        'subscription_start',
        'subscription_end',
        'subscription_updated',
    ];

    foreach ( $meta_keys as $key ) {
        delete_user_meta( $user_id, FXM_META_PREFIX . $key );
    }

    return true;
}

/**
 * Get user by subscription ID
 */
function fxm_get_user_by_subscription_id( $subscription_id ) {
    if ( empty( $subscription_id ) ) {
        return null;
    }

    $users = get_users(
        [
            'meta_key'   => FXM_META_PREFIX . 'subscription_id',
            'meta_value' => $subscription_id,
            'number'     => 1,
        ]
    );

    return ! empty( $users ) ? $users[0] : null;
}

/**
 * Get user by customer ID and provider
 */
function fxm_get_user_by_customer_id( $customer_id, $provider = '' ) {
    if ( empty( $customer_id ) ) {
        return null;
    }

    $meta_query = [
        [
            'key'   => FXM_META_PREFIX . 'customer_id',
            'value' => $customer_id,
        ],
    ];

    if ( ! empty( $provider ) ) {
        $meta_query[] = [
            'key'   => FXM_META_PREFIX . 'subscription_provider',
            'value' => $provider,
        ];
    }

    $users = get_users(
        [
            'meta_query' => $meta_query,
            'number'     => 1,
        ]
    );

    return ! empty( $users ) ? $users[0] : null;
}

/**
 * Get all subscribers
 */
function fxm_get_subscribers( $args = [] ) {
    $defaults = [
        'status'   => '',
        'level'    => '',
        'provider' => '',
        'number'   => 20,
        'offset'   => 0,
        'orderby'  => 'ID',
        'order'    => 'DESC',
    ];

    $args = wp_parse_args( $args, $defaults );

    $meta_query = [
        [
            'key'     => FXM_META_PREFIX . 'subscription_id',
            'compare' => 'EXISTS',
        ],
    ];

    if ( ! empty( $args['status'] ) ) {
        $meta_query[] = [
            'key'   => FXM_META_PREFIX . 'subscription_status',
            'value' => $args['status'],
        ];
    }

    if ( ! empty( $args['level'] ) ) {
        $meta_query[] = [
            'key'   => FXM_META_PREFIX . 'membership_level',
            'value' => $args['level'],
        ];
    }

    if ( ! empty( $args['provider'] ) ) {
        $meta_query[] = [
            'key'   => FXM_META_PREFIX . 'subscription_provider',
            'value' => $args['provider'],
        ];
    }

    return get_users(
        [
            'meta_query' => $meta_query,
            'number'     => $args['number'],
            'offset'     => $args['offset'],
            'orderby'    => $args['orderby'],
            'order'      => $args['order'],
        ]
    );
}

/**
 * Count subscribers
 */
function fxm_count_subscribers( $args = [] ) {
    $args['number']      = -1;
    $args['fields']      = 'ID';
    $args['count_total'] = true;

    $defaults = [
        'status'   => '',
        'level'    => '',
        'provider' => '',
    ];

    $args = wp_parse_args( $args, $defaults );

    $meta_query = [
        [
            'key'     => FXM_META_PREFIX . 'subscription_id',
            'compare' => 'EXISTS',
        ],
    ];

    if ( ! empty( $args['status'] ) ) {
        $meta_query[] = [
            'key'   => FXM_META_PREFIX . 'subscription_status',
            'value' => $args['status'],
        ];
    }

    if ( ! empty( $args['level'] ) ) {
        $meta_query[] = [
            'key'   => FXM_META_PREFIX . 'membership_level',
            'value' => $args['level'],
        ];
    }

    if ( ! empty( $args['provider'] ) ) {
        $meta_query[] = [
            'key'   => FXM_META_PREFIX . 'subscription_provider',
            'value' => $args['provider'],
        ];
    }

    $query = new WP_User_Query(
        [
            'meta_query'  => $meta_query,
            'count_total' => true,
            'fields'      => 'ID',
        ]
    );

    return $query->get_total();
}

/**
 * Create user from checkout data
 */
function fxm_create_user_from_checkout( $data ) {
    $email = sanitize_email( $data['email'] ?? '' );

    if ( empty( $email ) || ! is_email( $email ) ) {
        return new WP_Error( 'invalid_email', __( 'Invalid email address.', 'fx-memberships' ) );
    }

    // Check if user exists
    $existing_user = get_user_by( 'email', $email );

    if ( $existing_user ) {
        return $existing_user->ID;
    }

    // Generate username from email
    $username          = fxm_sanitize_slug( strstr( $email, '@', true ) );
    $original_username = $username;
    $counter           = 1;

    while ( username_exists( $username ) ) {
        $username = $original_username . $counter;
        ++$counter;
    }

    // Generate password
    $password = wp_generate_password( 16, true, true );

    // Create user
    $user_id = wp_insert_user(
        [
            'user_login'   => $username,
            'user_email'   => $email,
            'user_pass'    => $password,
            'display_name' => $data['name'] ?? $username,
            'first_name'   => $data['first_name'] ?? '',
            'last_name'    => $data['last_name'] ?? '',
            'role'         => 'subscriber',
        ]
    );

    if ( is_wp_error( $user_id ) ) {
        return $user_id;
    }

    // Send new user notification
    wp_new_user_notification( $user_id, null, 'user' );

    do_action( 'fxm_user_created_from_checkout', $user_id, $data );

    return $user_id;
}
