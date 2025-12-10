<?php
/**
 * FX Memberships - Admin Menu
 *
 * Register admin menu and pages.
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Register admin menu
add_action( 'admin_menu', 'fxm_register_admin_menu' );

// Enqueue admin assets
add_action( 'admin_enqueue_scripts', 'fxm_enqueue_admin_assets' );

/**
 * Register admin menu
 */
function fxm_register_admin_menu() {
    // Main menu
    add_menu_page(
        __( 'FX Memberships', 'fx-memberships' ),
        __( 'Memberships', 'fx-memberships' ),
        'manage_options',
        'fxm-settings',
        'fxm_render_settings_page',
        'dashicons-groups',
        30
    );

    // Settings submenu (same as main)
    add_submenu_page(
        'fxm-settings',
        __( 'Settings', 'fx-memberships' ),
        __( 'Settings', 'fx-memberships' ),
        'manage_options',
        'fxm-settings',
        'fxm_render_settings_page'
    );

    // Membership Levels
    add_submenu_page(
        'fxm-settings',
        __( 'Membership Levels', 'fx-memberships' ),
        __( 'Levels', 'fx-memberships' ),
        'manage_options',
        'fxm-levels',
        'fxm_render_levels_page'
    );

    // Subscribers
    add_submenu_page(
        'fxm-settings',
        __( 'Subscribers', 'fx-memberships' ),
        __( 'Subscribers', 'fx-memberships' ),
        'manage_options',
        'fxm-subscribers',
        'fxm_render_subscribers_page'
    );
}

/**
 * Enqueue admin assets
 */
function fxm_enqueue_admin_assets( $hook ) {
    // Only on our pages
    if ( strpos( $hook, 'fxm-' ) === false ) {
        return;
    }

    wp_enqueue_style(
        'fxm-admin',
        FXM_PLUGIN_URL . 'assets/css/admin.css',
        [],
        FXM_VERSION
    );

    wp_enqueue_script(
        'fxm-admin',
        FXM_PLUGIN_URL . 'assets/js/admin.js',
        [],
        FXM_VERSION,
        true
    );

    wp_localize_script(
        'fxm-admin',
        'fxmAdmin',
        [
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'fxm_admin' ),
            'strings' => [
                'confirmDelete' => __( 'Are you sure you want to delete this?', 'fx-memberships' ),
                'saving'        => __( 'Saving...', 'fx-memberships' ),
                'saved'         => __( 'Saved!', 'fx-memberships' ),
                'error'         => __( 'An error occurred.', 'fx-memberships' ),
            ],
        ]
    );
}

/**
 * Get current admin tab
 */
function fxm_get_current_tab( $default_tab = 'general' ) {
    return isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : $default_tab;
}

/**
 * Render admin tabs
 */
function fxm_render_admin_tabs( $tabs, $current_tab, $page = 'fxm-settings' ) {
    echo '<nav class="nav-tab-wrapper">';

    foreach ( $tabs as $tab_slug => $tab_label ) {
        $url    = admin_url( 'admin.php?page=' . $page . '&tab=' . $tab_slug );
        $active = ( $current_tab === $tab_slug ) ? ' nav-tab-active' : '';

        echo '<a href="' . esc_url( $url ) . '" class="nav-tab' . esc_attr( $active ) . '">';
        echo esc_html( $tab_label );
        echo '</a>';
    }

    echo '</nav>';
}

/**
 * Render admin notice
 */
function fxm_admin_notice( $message, $type = 'success' ) {
    echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible">';
    echo '<p>' . esc_html( $message ) . '</p>';
    echo '</div>';
}

/**
 * Get webhook URLs for display
 */
function fxm_get_webhook_urls() {
    return [
        'stripe' => rest_url( 'fxm/v1/stripe/webhook' ),
        'paypal' => rest_url( 'fxm/v1/paypal/webhook' ),
    ];
}
