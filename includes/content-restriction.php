<?php
/**
 * FX Memberships - Content Restriction
 *
 * Shortcodes and content restriction logic.
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Register shortcodes
add_action( 'init', 'fxm_register_shortcodes' );

/**
 * Register all shortcodes
 */
function fxm_register_shortcodes() {
    add_shortcode( 'fxm_restricted', 'fxm_shortcode_restricted' );
    add_shortcode( 'fxm_if_member', 'fxm_shortcode_if_member' );
    add_shortcode( 'fxm_if_not_member', 'fxm_shortcode_if_not_member' );
    add_shortcode( 'fxm_subscribe_button', 'fxm_shortcode_subscribe_button' );
    add_shortcode( 'fxm_account', 'fxm_shortcode_account' );
    add_shortcode( 'fxm_portal_link', 'fxm_shortcode_portal_link' );
    add_shortcode( 'fxm_login_form', 'fxm_shortcode_login_form' );
}

/**
 * Check if user can access content at a specific level
 */
function fxm_can_access_content( $required_level = null, $user_id = null ) {
    if ( $user_id === null ) {
        $user_id = get_current_user_id();
    }

    // Admins always have access
    if ( user_can( $user_id, 'manage_options' ) ) {
        return true;
    }

    // Must have active subscription
    if ( ! fxm_user_has_active_subscription( $user_id ) ) {
        return false;
    }

    // If no specific level required, just need active subscription
    if ( empty( $required_level ) ) {
        return true;
    }

    // Check if user's level meets the requirement
    $user_level = fxm_get_user_membership_level( $user_id );

    if ( empty( $user_level ) ) {
        return false;
    }

    // If levels match, allow access
    if ( $user_level === $required_level ) {
        return true;
    }

    // Check level hierarchy (higher levels include lower)
    $levels               = fxm_get_membership_levels();
    $user_level_order     = $levels[ $user_level ]['order'] ?? 0;
    $required_level_order = $levels[ $required_level ]['order'] ?? 0;

    // Higher order = higher tier, gets access to lower tiers
    $can_access = $user_level_order >= $required_level_order;

    return apply_filters( 'fxm_can_access_content', $can_access, $user_id, $required_level );
}

/**
 * Get restricted content message
 */
function fxm_get_restricted_message( $level = null ) {
    $message = fxm_get_setting( 'default_restricted_message' );
    return apply_filters( 'fxm_restricted_message', $message, $level );
}

/**
 * Shortcode: Restricted content wrapper
 * Usage: [fxm_restricted level="premium" message="Custom message"]Content here[/fxm_restricted]
 */
function fxm_shortcode_restricted( $atts, $content = null ) {
    $atts = shortcode_atts(
        [
            'level'   => '',
            'message' => '',
        ],
        $atts,
        'fxm_restricted'
    );

    // Check access
    if ( fxm_can_access_content( $atts['level'] ) ) {
        return do_shortcode( $content );
    }

    // Build restricted message
    $message = ! empty( $atts['message'] ) ? $atts['message'] : fxm_get_restricted_message( $atts['level'] );

    $output  = '<div class="fxm-restricted-notice">';
    $output .= '<p>' . esc_html( $message ) . '</p>';

    // Add login link if not logged in
    if ( ! is_user_logged_in() ) {
        $output .= '<p><a href="' . esc_url( wp_login_url( get_permalink() ) ) . '" class="fxm-login-link">';
        $output .= esc_html__( 'Log in', 'fx-memberships' );
        $output .= '</a></p>';
    } else {
        // Add subscribe button for logged-in non-members
        $output .= fxm_shortcode_subscribe_button( [ 'level' => $atts['level'] ] );
    }

    $output .= '</div>';

    return $output;
}

/**
 * Shortcode: Show content only for members
 * Usage: [fxm_if_member level="premium"]Content for members[/fxm_if_member]
 */
function fxm_shortcode_if_member( $atts, $content = null ) {
    $atts = shortcode_atts(
        [
            'level' => '',
        ],
        $atts,
        'fxm_if_member'
    );

    if ( fxm_can_access_content( $atts['level'] ) ) {
        return do_shortcode( $content );
    }

    return '';
}

/**
 * Shortcode: Show content only for non-members
 * Usage: [fxm_if_not_member level="premium"]Content for non-members[/fxm_if_not_member]
 */
function fxm_shortcode_if_not_member( $atts, $content = null ) {
    $atts = shortcode_atts(
        [
            'level' => '',
        ],
        $atts,
        'fxm_if_not_member'
    );

    if ( ! fxm_can_access_content( $atts['level'] ) ) {
        return do_shortcode( $content );
    }

    return '';
}

/**
 * Shortcode: Subscribe button
 * Usage: [fxm_subscribe_button level="premium" provider="stripe" text="Subscribe Now"]
 */
function fxm_shortcode_subscribe_button( $atts ) {
    $atts = shortcode_atts(
        [
            'level'    => '',
            'provider' => '', // stripe, paypal, or empty for both
            'text'     => '',
            'class'    => '',
        ],
        $atts,
        'fxm_subscribe_button'
    );

    // Get level info
    $level = fxm_get_membership_level( $atts['level'] );

    if ( empty( $level ) ) {
        // If no specific level, get first available with a configured payment method
        $levels = fxm_get_membership_levels();

        if ( empty( $levels ) ) {
            return '<p class="fxm-error">' . esc_html__( 'No membership levels configured.', 'fx-memberships' ) . '</p>';
        }

        // Sort by order
        uasort(
            $levels,
            function ( $a, $b ) {
                return ( $a['order'] ?? 0 ) <=> ( $b['order'] ?? 0 );
            }
        );

        // Find first level with a configured payment method
        $stripe_enabled = fxm_is_stripe_enabled();
        $paypal_enabled = fxm_is_paypal_enabled();

        foreach ( $levels as $slug => $lvl ) {
            $has_stripe = $stripe_enabled && ! empty( $lvl['stripe_price_id'] );
            $has_paypal = $paypal_enabled && ! empty( $lvl['paypal_plan_id'] );

            if ( $has_stripe || $has_paypal ) {
                $atts['level'] = $slug;
                $level         = $lvl;
                break;
            }
        }

        // Fallback to first level if none configured
        if ( empty( $level ) ) {
            $atts['level'] = array_key_first( $levels );
            $level         = $levels[ $atts['level'] ];
        }
    }

    $output = '<div class="fxm-subscribe-buttons ' . esc_attr( $atts['class'] ) . '">';

    /* translators: %s: membership level name (e.g. "Premium") */
    $button_text = ! empty( $atts['text'] ) ? $atts['text'] : sprintf( __( 'Subscribe to %s', 'fx-memberships' ), $level['name'] );

    // Stripe button
    if ( ( empty( $atts['provider'] ) || $atts['provider'] === 'stripe' ) && fxm_is_stripe_enabled() && ! empty( $level['stripe_price_id'] ) ) {
        $stripe_url = fxm_stripe_get_checkout_url(
            $level['stripe_price_id'],
            get_current_user_id(),
            [
                'level' => $atts['level'],
            ]
        );

        if ( ! empty( $stripe_url ) ) {
            $output .= '<a href="' . esc_url( $stripe_url ) . '" class="fxm-button fxm-button-stripe">';
            $output .= esc_html( $button_text );
            if ( empty( $atts['provider'] ) ) {
                $output .= ' <span class="fxm-provider-badge">' . esc_html__( 'Card', 'fx-memberships' ) . '</span>';
            }
            $output .= '</a>';
        }
    }

    // PayPal button
    if ( ( empty( $atts['provider'] ) || $atts['provider'] === 'paypal' ) && fxm_is_paypal_enabled() && ! empty( $level['paypal_plan_id'] ) ) {
        $paypal_url = fxm_paypal_get_subscribe_url(
            $level['paypal_plan_id'],
            get_current_user_id(),
            [
                'level' => $atts['level'],
            ]
        );

        if ( ! empty( $paypal_url ) ) {
            $output .= '<a href="' . esc_url( $paypal_url ) . '" class="fxm-button fxm-button-paypal">';
            $output .= esc_html( $button_text );
            if ( empty( $atts['provider'] ) ) {
                $output .= ' <span class="fxm-provider-badge">' . esc_html__( 'PayPal', 'fx-memberships' ) . '</span>';
            }
            $output .= '</a>';
        }
    }

    // No buttons available
    if ( strpos( $output, 'fxm-button' ) === false ) {
        $output .= '<p class="fxm-notice">' . esc_html__( 'Payment methods are not configured.', 'fx-memberships' ) . '</p>';
    }

    $output .= '</div>';

    return $output;
}

/**
 * Shortcode: User account info
 * Usage: [fxm_account]
 */
function fxm_shortcode_account( $atts ) {
    if ( ! is_user_logged_in() ) {
        return fxm_shortcode_login_form( $atts );
    }

    $user_id      = get_current_user_id();
    $user         = wp_get_current_user();
    $subscription = fxm_get_user_subscription_data( $user_id );

    $output = '<div class="fxm-account">';

    // User info
    $output .= '<div class="fxm-account-header">';
    /* translators: %s: user's display name */
    $output .= '<h3>' . esc_html( sprintf( __( 'Welcome, %s', 'fx-memberships' ), $user->display_name ) ) . '</h3>';
    $output .= '</div>';

    // Subscription info
    $output .= '<div class="fxm-account-subscription">';
    $output .= '<h4>' . esc_html__( 'Subscription Status', 'fx-memberships' ) . '</h4>';

    if ( fxm_user_has_active_subscription( $user_id ) ) {
        $level      = fxm_get_membership_level( $subscription['membership_level'] );
        $level_name = $level['name'] ?? $subscription['membership_level'];

        $output .= '<div class="fxm-subscription-active">';
        $output .= '<p><strong>' . esc_html__( 'Status:', 'fx-memberships' ) . '</strong> ';
        $output .= '<span class="fxm-status fxm-status-' . esc_attr( $subscription['subscription_status'] ) . '">';
        $output .= esc_html( fxm_get_status_label( $subscription['subscription_status'] ) );
        $output .= '</span></p>';

        $output .= '<p><strong>' . esc_html__( 'Plan:', 'fx-memberships' ) . '</strong> ' . esc_html( $level_name ) . '</p>';

        if ( ! empty( $subscription['subscription_end'] ) ) {
            $output .= '<p><strong>' . esc_html__( 'Renews:', 'fx-memberships' ) . '</strong> ';
            $output .= esc_html( fxm_format_date( $subscription['subscription_end'], get_option( 'date_format' ) ) );
            $output .= '</p>';
        }

        // Portal link
        $output .= '<div class="fxm-account-actions">';
        $output .= fxm_shortcode_portal_link( [ 'text' => __( 'Manage Subscription', 'fx-memberships' ) ] );
        $output .= '</div>';

        $output .= '</div>';
    } else {
        $output .= '<div class="fxm-subscription-inactive">';
        $output .= '<p>' . esc_html__( 'You do not have an active subscription.', 'fx-memberships' ) . '</p>';

        // Show subscribe buttons
        $output .= fxm_shortcode_subscribe_button( [] );

        $output .= '</div>';
    }

    $output .= '</div>';

    // Logout link
    $output .= '<div class="fxm-account-footer">';
    $output .= '<a href="' . esc_url( wp_logout_url( home_url() ) ) . '" class="fxm-logout-link">';
    $output .= esc_html__( 'Log out', 'fx-memberships' );
    $output .= '</a>';
    $output .= '</div>';

    $output .= '</div>';

    return $output;
}

/**
 * Shortcode: Billing portal link
 * Usage: [fxm_portal_link text="Manage Billing" provider="stripe"]
 */
function fxm_shortcode_portal_link( $atts ) {
    $atts = shortcode_atts(
        [
            'text'     => __( 'Manage Billing', 'fx-memberships' ),
            'provider' => '',
            'class'    => '',
        ],
        $atts,
        'fxm_portal_link'
    );

    if ( ! is_user_logged_in() ) {
        return '';
    }

    $user_id      = get_current_user_id();
    $subscription = fxm_get_user_subscription_data( $user_id );

    if ( empty( $subscription['subscription_id'] ) ) {
        return '';
    }

    $provider   = ! empty( $atts['provider'] ) ? $atts['provider'] : ( $subscription['subscription_provider'] ?? '' );
    $portal_url = '';

    if ( $provider === 'stripe' && function_exists( 'fxm_stripe_get_portal_url' ) ) {
        $portal_url = fxm_stripe_get_portal_url( $subscription['customer_id'] );
    } elseif ( $provider === 'paypal' && function_exists( 'fxm_paypal_get_portal_url' ) ) {
        $portal_url = fxm_paypal_get_portal_url( $subscription['subscription_id'] );
    }

    if ( empty( $portal_url ) ) {
        return '';
    }

    return '<a href="' . esc_url( $portal_url ) . '" class="fxm-portal-link ' . esc_attr( $atts['class'] ) . '" target="_blank" rel="noopener">' . esc_html( $atts['text'] ) . '</a>';
}

/**
 * Shortcode: Login form
 * Usage: [fxm_login_form redirect="/account/"]
 */
function fxm_shortcode_login_form( $atts ) {
    if ( is_user_logged_in() ) {
        return '';
    }

    $atts = shortcode_atts(
        [
            'redirect' => '',
        ],
        $atts,
        'fxm_login_form'
    );

    $redirect = ! empty( $atts['redirect'] ) ? $atts['redirect'] : get_permalink();

    $args = [
        'echo'           => false,
        'redirect'       => $redirect,
        'form_id'        => 'fxm-login-form',
        'label_username' => __( 'Username or Email', 'fx-memberships' ),
        'label_password' => __( 'Password', 'fx-memberships' ),
        'label_remember' => __( 'Remember Me', 'fx-memberships' ),
        'label_log_in'   => __( 'Log In', 'fx-memberships' ),
    ];

    $output  = '<div class="fxm-login-form-wrapper">';
    $output .= wp_login_form( $args );

    // Registration link
    if ( get_option( 'users_can_register' ) ) {
        $output .= '<p class="fxm-register-link">';
        $output .= sprintf(
            /* translators: %s: registration URL */
            __( 'Don\'t have an account? <a href="%s">Register</a>', 'fx-memberships' ),
            esc_url( wp_registration_url() )
        );
        $output .= '</p>';
    }

    // Lost password link
    $output .= '<p class="fxm-lostpassword-link">';
    $output .= '<a href="' . esc_url( wp_lostpassword_url() ) . '">' . esc_html__( 'Forgot your password?', 'fx-memberships' ) . '</a>';
    $output .= '</p>';

    $output .= '</div>';

    return $output;
}

/**
 * Placeholder for Stripe checkout URL (defined in stripe-checkout.php)
 */
if ( ! function_exists( 'fxm_stripe_get_checkout_url' ) ) {
    function fxm_stripe_get_checkout_url( $price_id, $user_id = null, $args = [] ) {
        return '';
    }
}

/**
 * Placeholder for PayPal subscribe URL (defined in paypal-checkout.php)
 */
if ( ! function_exists( 'fxm_paypal_get_subscribe_url' ) ) {
    function fxm_paypal_get_subscribe_url( $plan_id, $user_id = null, $args = [] ) {
        return '';
    }
}
