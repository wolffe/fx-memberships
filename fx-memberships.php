<?php
/**
 * Plugin Name: FX Memberships
 * Plugin URI: https://getbutterfly.com/
 * Description: Simple membership plugin with Stripe and PayPal integration using hosted checkout portals.
 * Version: 1.0.1
 * Requires PHP: 8.5
 * Requires CP: 2.5.0
 * Author: Ciprian Popescu
 * Author URI: https://getbutterfly.com/
 * License: GNU General Public License v3 or later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: fx-memberships
 * Domain Path: /languages/
 *
 * @author Ciprian Popescu <ciprian@getbutterfly.com>
 * @copyright Copyright (c) 2025, getButterfly
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Plugin constants
define( 'FXM_VERSION', '1.0.1' );
define( 'FXM_PLUGIN_FILE', __FILE__ );
define( 'FXM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'FXM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'FXM_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

// Minimum requirements
define( 'FXM_MIN_PHP_VERSION', '8.5' );
define( 'FXM_MIN_CP_VERSION', '2.5.0' );

/**
 * Check if requirements are met
 */
function fxm_requirements_met() {
    $php_version_ok = version_compare( PHP_VERSION, FXM_MIN_PHP_VERSION, '>=' );
    $cp_version_ok  = version_compare( get_bloginfo( 'version' ), FXM_MIN_CP_VERSION, '>=' );

    return $php_version_ok && $cp_version_ok;
}

/**
 * Display admin notice if requirements not met
 */
function fxm_requirements_notice() {
    $message = sprintf(
        /* translators: 1: required PHP version, 2: required ClassicPress version, 3: current PHP version, 4: current ClassicPress version */
        __( 'FX Memberships requires PHP %1$s+ and ClassicPress %2$s+. You are running PHP %3$s and ClassicPress %4$s.', 'fx-memberships' ),
        FXM_MIN_PHP_VERSION,
        FXM_MIN_CP_VERSION,
        PHP_VERSION,
        get_bloginfo( 'version' )
    );

    echo '<div class="notice notice-error"><p>' . esc_html( $message ) . '</p></div>';
}

/**
 * Initialize the plugin
 */
function fxm_init() {
    // Check requirements
    if ( ! fxm_requirements_met() ) {
        add_action( 'admin_notices', 'fxm_requirements_notice' );
        return;
    }

    // Load helpers first (needed by everything)
    require_once FXM_PLUGIN_DIR . 'includes/helpers.php';
    require_once FXM_PLUGIN_DIR . 'includes/user-meta.php';

    // Load Stripe includes if enabled (before core.php for function definitions)
    if ( fxm_is_stripe_enabled() ) {
        require_once FXM_PLUGIN_DIR . 'includes/stripe/stripe-api.php';
        require_once FXM_PLUGIN_DIR . 'includes/stripe/stripe-checkout.php';
        require_once FXM_PLUGIN_DIR . 'includes/stripe/stripe-webhooks.php';
        require_once FXM_PLUGIN_DIR . 'includes/stripe/stripe-portal.php';
    }

    // Load PayPal includes if enabled (before core.php for function definitions)
    if ( fxm_is_paypal_enabled() ) {
        require_once FXM_PLUGIN_DIR . 'includes/paypal/paypal-api.php';
        require_once FXM_PLUGIN_DIR . 'includes/paypal/paypal-checkout.php';
        require_once FXM_PLUGIN_DIR . 'includes/paypal/paypal-webhooks.php';
        require_once FXM_PLUGIN_DIR . 'includes/paypal/paypal-portal.php';
    }

    // Load core (after payment providers so placeholders only used when disabled)
    require_once FXM_PLUGIN_DIR . 'includes/core.php';

    // Load content restriction (after payment providers so placeholders only used when disabled)
    require_once FXM_PLUGIN_DIR . 'includes/content-restriction.php';

    // Load admin
    if ( is_admin() ) {
        require_once FXM_PLUGIN_DIR . 'admin/admin-menu.php';
        require_once FXM_PLUGIN_DIR . 'admin/settings-page.php';
        require_once FXM_PLUGIN_DIR . 'admin/help-tab.php';
        require_once FXM_PLUGIN_DIR . 'admin/membership-levels.php';
        require_once FXM_PLUGIN_DIR . 'admin/subscribers-page.php';
        require_once FXM_PLUGIN_DIR . 'admin/admin-ajax.php';
    }

    // Initialize core
    fxm_core_init();
}
add_action( 'plugins_loaded', 'fxm_init' );

/**
 * Activation hook
 */
function fxm_activate() {
    if ( ! fxm_requirements_met() ) {
        deactivate_plugins( FXM_PLUGIN_BASENAME );
        wp_die(
            sprintf(
                /* translators: 1: required PHP version, 2: required ClassicPress version */
                __( 'FX Memberships requires PHP %1$s+ and ClassicPress %2$s+.', 'fx-memberships' ),
                FXM_MIN_PHP_VERSION,
                FXM_MIN_CP_VERSION
            )
        );
    }

    // Load required files for activation
    require_once FXM_PLUGIN_DIR . 'includes/helpers.php';
    require_once FXM_PLUGIN_DIR . 'includes/core.php';

    fxm_activate_plugin();
}
register_activation_hook( __FILE__, 'fxm_activate' );

/**
 * Deactivation hook
 */
function fxm_deactivate() {
    flush_rewrite_rules();
    do_action( 'fxm_deactivated' );
}
register_deactivation_hook( __FILE__, 'fxm_deactivate' );
