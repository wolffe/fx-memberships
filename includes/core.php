<?php
/**
 * FX Memberships - Core Functions
 *
 * Activation, deactivation, and core initialization.
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Initialize core functionality
 */
function fxm_core_init() {
    // Load text domain
    load_plugin_textdomain( 'fx-memberships', false, dirname( FXM_PLUGIN_BASENAME ) . '/languages' );

    // Register REST API endpoints
    add_action( 'rest_api_init', 'fxm_register_rest_routes' );

    // Enqueue frontend assets
    add_action( 'wp_enqueue_scripts', 'fxm_enqueue_frontend_assets' );

    // Frontend AJAX: checkout URL on click
    add_action( 'wp_ajax_fxm_checkout', 'fxm_ajax_checkout' );
    add_action( 'wp_ajax_nopriv_fxm_checkout', 'fxm_ajax_checkout' );

    // Run upgrade checks
    fxm_maybe_upgrade();
}

/**
 * Plugin activation
 */
function fxm_activate_plugin() {
    // Set default settings if not exists
    if ( get_option( 'fxm_settings' ) === false ) {
        add_option( 'fxm_settings', fxm_get_default_settings() );
    }

    // Set default membership levels if not exists
    if ( get_option( 'fxm_membership_levels' ) === false ) {
        $default_levels = [
            'basic'   => [
                'name'            => __( 'Basic', 'fx-memberships' ),
                'description'     => __( 'Access to basic member content.', 'fx-memberships' ),
                'stripe_price_id' => '',
                'paypal_plan_id'  => '',
                'capabilities'    => [ 'basic_content' ],
                'order'           => 1,
            ],
            'premium' => [
                'name'            => __( 'Premium', 'fx-memberships' ),
                'description'     => __( 'Access to all premium content and downloads.', 'fx-memberships' ),
                'stripe_price_id' => '',
                'paypal_plan_id'  => '',
                'capabilities'    => [ 'basic_content', 'premium_content', 'downloads' ],
                'order'           => 2,
            ],
        ];
        add_option( 'fxm_membership_levels', $default_levels );
    }

    // Store version
    update_option( 'fxm_version', FXM_VERSION );

    // Create default pages
    fxm_create_default_pages();

    // Flush rewrite rules
    flush_rewrite_rules();

    do_action( 'fxm_activated' );
}

/**
 * Create default pages
 */
function fxm_create_default_pages() {
    $settings      = fxm_get_settings();
    $pages_created = false;

    // Success page
    if ( empty( $settings['success_page_id'] ) || get_post( $settings['success_page_id'] ) === null ) {
        $page_id = wp_insert_post(
            [
                'post_title'   => __( 'Membership Success', 'fx-memberships' ),
                'post_content' => __( 'Thank you for subscribing! Your membership is now active.', 'fx-memberships' ) . "\n\n[fxm_account]",
                'post_status'  => 'publish',
                'post_type'    => 'page',
            ]
        );

        if ( $page_id > 0 ) {
            $settings['success_page_id'] = $page_id;
            $pages_created               = true;
        }
    }

    // Cancel page
    if ( empty( $settings['cancel_page_id'] ) || get_post( $settings['cancel_page_id'] ) === null ) {
        $page_id = wp_insert_post(
            [
                'post_title'   => __( 'Membership Canceled', 'fx-memberships' ),
                'post_content' => __( 'Your checkout was canceled. No charges were made.', 'fx-memberships' ),
                'post_status'  => 'publish',
                'post_type'    => 'page',
            ]
        );

        if ( $page_id > 0 ) {
            $settings['cancel_page_id'] = $page_id;
            $pages_created              = true;
        }
    }

    // Account page
    if ( empty( $settings['account_page_id'] ) || get_post( $settings['account_page_id'] ) === null ) {
        $page_id = wp_insert_post(
            [
                'post_title'   => __( 'My Account', 'fx-memberships' ),
                'post_content' => '[fxm_account]',
                'post_status'  => 'publish',
                'post_type'    => 'page',
            ]
        );

        if ( $page_id > 0 ) {
            $settings['account_page_id'] = $page_id;
            $pages_created               = true;
        }
    }

    if ( $pages_created ) {
        fxm_update_settings( $settings );
    }
}

/**
 * Check and run upgrades
 */
function fxm_maybe_upgrade() {
    $installed_version = get_option( 'fxm_version', '0.0.0' );

    if ( version_compare( $installed_version, FXM_VERSION, '<' ) ) {
        do_action( 'fxm_upgraded', $installed_version, FXM_VERSION );
        update_option( 'fxm_version', FXM_VERSION );
    }
}

/**
 * Register REST API routes
 */
function fxm_register_rest_routes() {
    // Stripe webhook endpoint
    register_rest_route(
        'fxm/v1',
        '/stripe/webhook',
        [
            'methods'             => 'POST',
            'callback'            => 'fxm_stripe_webhook_handler',
            'permission_callback' => '__return_true',
        ]
    );

    // PayPal webhook endpoint
    register_rest_route(
        'fxm/v1',
        '/paypal/webhook',
        [
            'methods'             => 'POST',
            'callback'            => 'fxm_paypal_webhook_handler',
            'permission_callback' => '__return_true',
        ]
    );

    // Status check endpoint (authenticated)
    register_rest_route(
        'fxm/v1',
        '/subscription/status',
        [
            'methods'             => 'GET',
            'callback'            => 'fxm_rest_get_subscription_status',
            'permission_callback' => function () {
                return is_user_logged_in();
            },
        ]
    );
}

/**
 * AJAX: Create checkout URL on click (Stripe or PayPal)
 */
function fxm_ajax_checkout() {
    if ( ! wp_verify_nonce( sanitize_text_field( $_POST['nonce'] ?? '' ), 'fxm_frontend' ) ) {
        wp_send_json_error( [ 'message' => __( 'Security check failed.', 'fx-memberships' ) ] );
    }

    $provider   = sanitize_key( $_POST['provider'] ?? '' );
    $level_slug = sanitize_key( $_POST['level'] ?? '' );
    $level      = fxm_get_membership_level( $level_slug );

    if ( empty( $level ) ) {
        wp_send_json_error( [ 'message' => __( 'Invalid membership level.', 'fx-memberships' ) ] );
    }

    $user_id = get_current_user_id();
    $url     = '';

    if ( $provider === 'stripe' && function_exists( 'fxm_stripe_get_checkout_url' ) && ! empty( $level['stripe_price_id'] ) ) {
        $url = fxm_stripe_get_checkout_url(
            $level['stripe_price_id'],
            $user_id,
            [
                'level' => $level_slug,
            ]
        );
    } elseif ( $provider === 'paypal' && function_exists( 'fxm_paypal_get_subscribe_url' ) && ! empty( $level['paypal_plan_id'] ) ) {
        $url = fxm_paypal_get_subscribe_url(
            $level['paypal_plan_id'],
            $user_id,
            [
                'level' => $level_slug,
            ]
        );
    }

    if ( empty( $url ) ) {
        wp_send_json_error( [ 'message' => __( 'Could not create checkout session.', 'fx-memberships' ) ] );
    }

    wp_send_json_success( [ 'url' => $url ] );
}

/**
 * REST endpoint: Get current user subscription status
 */
function fxm_rest_get_subscription_status( WP_REST_Request $request ) {
    $user_id = get_current_user_id();

    return new WP_REST_Response(
        [
            'status' => fxm_get_subscription_status( $user_id ),
            'level'  => fxm_get_user_membership_level( $user_id ),
            'active' => fxm_user_has_active_subscription( $user_id ),
        ],
        200
    );
}

/**
 * Placeholder webhook handlers (defined in respective files)
 */
if ( ! function_exists( 'fxm_stripe_webhook_handler' ) ) {
    function fxm_stripe_webhook_handler( WP_REST_Request $request ) {
        return new WP_REST_Response( [ 'error' => 'Stripe not enabled' ], 400 );
    }
}

if ( ! function_exists( 'fxm_paypal_webhook_handler' ) ) {
    function fxm_paypal_webhook_handler( WP_REST_Request $request ) {
        return new WP_REST_Response( [ 'error' => 'PayPal not enabled' ], 400 );
    }
}

/**
 * Enqueue frontend assets
 */
function fxm_enqueue_frontend_assets() {
    wp_enqueue_style(
        'fxm-frontend',
        FXM_PLUGIN_URL . 'assets/css/frontend.css',
        [],
        FXM_VERSION
    );

    wp_enqueue_script(
        'fxm-frontend',
        FXM_PLUGIN_URL . 'assets/js/frontend.js',
        [],
        FXM_VERSION,
        true
    );

    wp_localize_script(
        'fxm-frontend',
        'fxmFrontend',
        [
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'restUrl' => rest_url( 'fxm/v1/' ),
            'nonce'   => wp_create_nonce( 'fxm_frontend' ),
        ]
    );
}
