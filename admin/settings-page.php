<?php
/**
 * FX Memberships - Settings Page
 *
 * Main plugin settings admin page.
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Render settings page
 */
function fxm_render_settings_page() {
    // Check permissions
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( __( 'You do not have permission to access this page.', 'fx-memberships' ) );
    }

    if ( fxm_is_stripe_enabled() && empty( fxm_get_setting( 'stripe_webhook_secret' ) ) ) {
        fxm_admin_notice( __( 'Stripe is enabled but the webhook signing secret is not configured. Webhooks will be rejected until it is set.', 'fx-memberships' ), 'warning' );
    }

    if ( fxm_is_paypal_enabled() && empty( fxm_get_setting( 'paypal_webhook_id' ) ) ) {
        fxm_admin_notice( __( 'PayPal is enabled but the webhook ID is not configured. Webhooks will be rejected until it is set.', 'fx-memberships' ), 'warning' );
    }

    // Handle form submission
    if ( $_SERVER['REQUEST_METHOD'] === 'POST' && isset( $_POST['fxm_settings_nonce'] ) ) {
        if ( ! wp_verify_nonce( sanitize_text_field( $_POST['fxm_settings_nonce'] ), 'fxm_settings_save' ) ) {
            fxm_admin_notice( __( 'Security check failed.', 'fx-memberships' ), 'error' );
        } else {
            $tab      = isset( $_POST['fxm_tab'] ) ? sanitize_key( $_POST['fxm_tab'] ) : 'general';
            $settings = fxm_get_settings();

            switch ( $tab ) {
                case 'stripe':
                    $settings['stripe_enabled']       = isset( $_POST['stripe_enabled'] );
                    $settings['stripe_mode']          = sanitize_key( $_POST['stripe_mode'] ?? 'test' );
                    $settings['stripe_test_secret_key'] = sanitize_text_field( $_POST['stripe_test_secret_key'] ?? '' );
                    $settings['stripe_live_secret_key'] = sanitize_text_field( $_POST['stripe_live_secret_key'] ?? '' );
                    $settings['stripe_webhook_secret']  = sanitize_text_field( $_POST['stripe_webhook_secret'] ?? '' );
                    break;

                case 'paypal':
                    $settings['paypal_enabled']           = isset( $_POST['paypal_enabled'] );
                    $settings['paypal_mode']              = sanitize_key( $_POST['paypal_mode'] ?? 'sandbox' );
                    $settings['paypal_sandbox_client_id'] = sanitize_text_field( $_POST['paypal_sandbox_client_id'] ?? '' );
                    $settings['paypal_sandbox_secret']    = sanitize_text_field( $_POST['paypal_sandbox_secret'] ?? '' );
                    $settings['paypal_live_client_id']    = sanitize_text_field( $_POST['paypal_live_client_id'] ?? '' );
                    $settings['paypal_live_secret']       = sanitize_text_field( $_POST['paypal_live_secret'] ?? '' );
                    $settings['paypal_webhook_id']        = sanitize_text_field( $_POST['paypal_webhook_id'] ?? '' );
                    break;

                default:
                    $settings['default_restricted_message'] = sanitize_textarea_field( $_POST['default_restricted_message'] ?? '' );
                    $settings['success_page_id']            = absint( $_POST['success_page_id'] ?? 0 );
                    $settings['cancel_page_id']             = absint( $_POST['cancel_page_id'] ?? 0 );
                    $settings['account_page_id']            = absint( $_POST['account_page_id'] ?? 0 );
                    break;
            }

            fxm_update_settings( $settings );
            fxm_admin_notice( __( 'Settings saved successfully.', 'fx-memberships' ), 'success' );
        }
    }

    $tabs = [
        'general'  => __( 'General', 'fx-memberships' ),
        'stripe'   => __( 'Stripe', 'fx-memberships' ),
        'paypal'   => __( 'PayPal', 'fx-memberships' ),
        'webhooks' => __( 'Webhooks', 'fx-memberships' ),
        'help'     => __( 'Help', 'fx-memberships' ),
    ];

    $current_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'general';
    $settings    = fxm_get_settings();

    ?>
    <div class="wrap fxm-admin-wrap">
        <h1><?php echo esc_html__( 'FX Memberships Settings', 'fx-memberships' ); ?></h1>
        
        <nav class="nav-tab-wrapper">
            <?php foreach ( $tabs as $tab_slug => $tab_label ) { ?>
                <?php
                $url    = admin_url( 'admin.php?page=fxm-settings&tab=' . $tab_slug );
                $active = ( $current_tab === $tab_slug ) ? ' nav-tab-active' : '';
                ?>
                <a href="<?php echo esc_url( $url ); ?>" class="nav-tab<?php echo esc_attr( $active ); ?>">
                    <?php echo esc_html( $tab_label ); ?>
                </a>
            <?php } ?>
        </nav>
        
        <div class="fxm-admin-content">
            <?php if ( $current_tab === 'help' ) { ?>
                <?php fxm_render_help_tab(); ?>
            <?php } else { ?>
            <form method="post" action="">
                <?php wp_nonce_field( 'fxm_settings_save', 'fxm_settings_nonce' ); ?>
                <input type="hidden" name="fxm_tab" value="<?php echo esc_attr( $current_tab ); ?>">
                
                <?php
                switch ( $current_tab ) {
                    case 'stripe':
                        fxm_render_stripe_settings( $settings );
                        break;
                    case 'paypal':
                        fxm_render_paypal_settings( $settings );
                        break;
                    case 'webhooks':
                        fxm_render_webhooks_settings( $settings );
                        break;
                    default:
                        fxm_render_general_settings( $settings );
                        break;
                }
                ?>
                
                <?php if ( $current_tab !== 'webhooks' ) { ?>
                    <p class="submit">
                        <button type="submit" class="button button-primary">
                            <?php echo esc_html__( 'Save Settings', 'fx-memberships' ); ?>
                        </button>
                    </p>
                <?php } ?>
            </form>
            <?php } ?>
        </div>
    </div>
    <?php
}

/**
 * Render general settings
 */
function fxm_render_general_settings( $settings ) {
    $pages = get_pages( [ 'post_status' => 'publish' ] );
    ?>
    <table class="form-table">
        <tr>
            <th scope="row">
                <label for="default_restricted_message"><?php echo esc_html__( 'Restricted Content Message', 'fx-memberships' ); ?></label>
            </th>
            <td>
                <textarea 
                    id="default_restricted_message" 
                    name="default_restricted_message" 
                    rows="3" 
                    class="large-text"
                ><?php echo esc_textarea( $settings['default_restricted_message'] ); ?></textarea>
                <p class="description"><?php echo esc_html__( 'Message shown when non-members try to view restricted content.', 'fx-memberships' ); ?></p>
            </td>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="success_page_id"><?php echo esc_html__( 'Success Page', 'fx-memberships' ); ?></label>
            </th>
            <td>
                <select id="success_page_id" name="success_page_id">
                    <option value="0"><?php echo esc_html__( '— Select —', 'fx-memberships' ); ?></option>
                    <?php foreach ( $pages as $page ) { ?>
                        <option value="<?php echo esc_attr( $page->ID ); ?>" <?php selected( $settings['success_page_id'], $page->ID ); ?>>
                            <?php echo esc_html( $page->post_title ); ?>
                        </option>
                    <?php } ?>
                </select>
                <p class="description"><?php echo esc_html__( 'Page shown after successful checkout.', 'fx-memberships' ); ?></p>
            </td>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="cancel_page_id"><?php echo esc_html__( 'Cancel Page', 'fx-memberships' ); ?></label>
            </th>
            <td>
                <select id="cancel_page_id" name="cancel_page_id">
                    <option value="0"><?php echo esc_html__( '— Select —', 'fx-memberships' ); ?></option>
                    <?php foreach ( $pages as $page ) { ?>
                        <option value="<?php echo esc_attr( $page->ID ); ?>" <?php selected( $settings['cancel_page_id'], $page->ID ); ?>>
                            <?php echo esc_html( $page->post_title ); ?>
                        </option>
                    <?php } ?>
                </select>
                <p class="description"><?php echo esc_html__( 'Page shown when checkout is canceled.', 'fx-memberships' ); ?></p>
            </td>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="account_page_id"><?php echo esc_html__( 'Account Page', 'fx-memberships' ); ?></label>
            </th>
            <td>
                <select id="account_page_id" name="account_page_id">
                    <option value="0"><?php echo esc_html__( '— Select —', 'fx-memberships' ); ?></option>
                    <?php foreach ( $pages as $page ) { ?>
                        <option value="<?php echo esc_attr( $page->ID ); ?>" <?php selected( $settings['account_page_id'], $page->ID ); ?>>
                            <?php echo esc_html( $page->post_title ); ?>
                        </option>
                    <?php } ?>
                </select>
                <p class="description"><?php echo esc_html__( 'Page where users can view their subscription status.', 'fx-memberships' ); ?></p>
            </td>
        </tr>
    </table>
    <?php
}

/**
 * Render Stripe settings
 */
function fxm_render_stripe_settings( $settings ) {
    ?>
    <table class="form-table">
        <tr>
            <th scope="row"><?php echo esc_html__( 'Enable Stripe', 'fx-memberships' ); ?></th>
            <td>
                <label>
                    <input type="checkbox" name="stripe_enabled" value="1" <?php checked( $settings['stripe_enabled'] ); ?>>
                    <?php echo esc_html__( 'Enable Stripe payments', 'fx-memberships' ); ?>
                </label>
            </td>
        </tr>
        
        <tr>
            <th scope="row"><?php echo esc_html__( 'Mode', 'fx-memberships' ); ?></th>
            <td>
                <label>
                    <input type="radio" name="stripe_mode" value="test" <?php checked( $settings['stripe_mode'], 'test' ); ?>>
                    <?php echo esc_html__( 'Test', 'fx-memberships' ); ?>
                </label>
                <label style="margin-left: 20px;">
                    <input type="radio" name="stripe_mode" value="live" <?php checked( $settings['stripe_mode'], 'live' ); ?>>
                    <?php echo esc_html__( 'Live', 'fx-memberships' ); ?>
                </label>
            </td>
        </tr>
        
        <tr>
            <th colspan="2">
                <h3><?php echo esc_html__( 'Test API Keys', 'fx-memberships' ); ?></h3>
            </th>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="stripe_test_secret_key"><?php echo esc_html__( 'Test Secret Key', 'fx-memberships' ); ?></label>
            </th>
            <td>
                <input type="password" id="stripe_test_secret_key" name="stripe_test_secret_key" value="<?php echo esc_attr( $settings['stripe_test_secret_key'] ); ?>" class="regular-text">
            </td>
        </tr>
        
        <tr>
            <th colspan="2">
                <h3><?php echo esc_html__( 'Live API Keys', 'fx-memberships' ); ?></h3>
            </th>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="stripe_live_secret_key"><?php echo esc_html__( 'Live Secret Key', 'fx-memberships' ); ?></label>
            </th>
            <td>
                <input type="password" id="stripe_live_secret_key" name="stripe_live_secret_key" value="<?php echo esc_attr( $settings['stripe_live_secret_key'] ); ?>" class="regular-text">
            </td>
        </tr>
        
        <tr>
            <th colspan="2">
                <h3><?php echo esc_html__( 'Webhook Configuration', 'fx-memberships' ); ?></h3>
            </th>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="stripe_webhook_secret"><?php echo esc_html__( 'Webhook Signing Secret', 'fx-memberships' ); ?></label>
            </th>
            <td>
                <input type="password" id="stripe_webhook_secret" name="stripe_webhook_secret" value="<?php echo esc_attr( $settings['stripe_webhook_secret'] ); ?>" class="regular-text">
                <p class="description"><?php echo esc_html__( 'Found in your Stripe Dashboard under Developers → Webhooks.', 'fx-memberships' ); ?></p>
            </td>
        </tr>
    </table>
    <?php
}

/**
 * Render PayPal settings
 */
function fxm_render_paypal_settings( $settings ) {
    ?>
    <table class="form-table">
        <tr>
            <th scope="row"><?php echo esc_html__( 'Enable PayPal', 'fx-memberships' ); ?></th>
            <td>
                <label>
                    <input type="checkbox" name="paypal_enabled" value="1" <?php checked( $settings['paypal_enabled'] ); ?>>
                    <?php echo esc_html__( 'Enable PayPal payments', 'fx-memberships' ); ?>
                </label>
            </td>
        </tr>
        
        <tr>
            <th scope="row"><?php echo esc_html__( 'Mode', 'fx-memberships' ); ?></th>
            <td>
                <label>
                    <input type="radio" name="paypal_mode" value="sandbox" <?php checked( $settings['paypal_mode'], 'sandbox' ); ?>>
                    <?php echo esc_html__( 'Sandbox', 'fx-memberships' ); ?>
                </label>
                <label style="margin-left: 20px;">
                    <input type="radio" name="paypal_mode" value="live" <?php checked( $settings['paypal_mode'], 'live' ); ?>>
                    <?php echo esc_html__( 'Live', 'fx-memberships' ); ?>
                </label>
            </td>
        </tr>
        
        <tr>
            <th colspan="2">
                <h3><?php echo esc_html__( 'Sandbox Credentials', 'fx-memberships' ); ?></h3>
            </th>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="paypal_sandbox_client_id"><?php echo esc_html__( 'Sandbox Client ID', 'fx-memberships' ); ?></label>
            </th>
            <td>
                <input type="text" id="paypal_sandbox_client_id" name="paypal_sandbox_client_id" value="<?php echo esc_attr( $settings['paypal_sandbox_client_id'] ); ?>" class="regular-text">
            </td>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="paypal_sandbox_secret"><?php echo esc_html__( 'Sandbox Secret', 'fx-memberships' ); ?></label>
            </th>
            <td>
                <input type="password" id="paypal_sandbox_secret" name="paypal_sandbox_secret" value="<?php echo esc_attr( $settings['paypal_sandbox_secret'] ); ?>" class="regular-text">
            </td>
        </tr>
        
        <tr>
            <th colspan="2">
                <h3><?php echo esc_html__( 'Live Credentials', 'fx-memberships' ); ?></h3>
            </th>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="paypal_live_client_id"><?php echo esc_html__( 'Live Client ID', 'fx-memberships' ); ?></label>
            </th>
            <td>
                <input type="text" id="paypal_live_client_id" name="paypal_live_client_id" value="<?php echo esc_attr( $settings['paypal_live_client_id'] ); ?>" class="regular-text">
            </td>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="paypal_live_secret"><?php echo esc_html__( 'Live Secret', 'fx-memberships' ); ?></label>
            </th>
            <td>
                <input type="password" id="paypal_live_secret" name="paypal_live_secret" value="<?php echo esc_attr( $settings['paypal_live_secret'] ); ?>" class="regular-text">
            </td>
        </tr>
        
        <tr>
            <th colspan="2">
                <h3><?php echo esc_html__( 'Webhook Configuration', 'fx-memberships' ); ?></h3>
            </th>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="paypal_webhook_id"><?php echo esc_html__( 'Webhook ID', 'fx-memberships' ); ?></label>
            </th>
            <td>
                <input type="text" id="paypal_webhook_id" name="paypal_webhook_id" value="<?php echo esc_attr( $settings['paypal_webhook_id'] ); ?>" class="regular-text">
                <p class="description"><?php echo esc_html__( 'Found in your PayPal Developer Dashboard under Webhooks.', 'fx-memberships' ); ?></p>
            </td>
        </tr>
    </table>
    <?php
}

/**
 * Render webhooks info
 */
function fxm_render_webhooks_settings( $settings ) {
    $webhook_urls = [
        'stripe' => rest_url( 'fxm/v1/stripe/webhook' ),
        'paypal' => rest_url( 'fxm/v1/paypal/webhook' ),
    ];
    ?>
    <div class="fxm-webhooks-info">
        <h2><?php echo esc_html__( 'Webhook URLs', 'fx-memberships' ); ?></h2>
        <p><?php echo esc_html__( 'Configure these URLs in your payment provider dashboards to receive subscription updates.', 'fx-memberships' ); ?></p>
        
        <table class="form-table">
            <tr>
                <th scope="row"><?php echo esc_html__( 'Stripe Webhook URL', 'fx-memberships' ); ?></th>
                <td>
                    <code class="fxm-webhook-url"><?php echo esc_html( $webhook_urls['stripe'] ); ?></code>
                    <button type="button" class="button button-secondary fxm-copy-url" data-url="<?php echo esc_attr( $webhook_urls['stripe'] ); ?>">
                        <?php echo esc_html__( 'Copy', 'fx-memberships' ); ?>
                    </button>
                </td>
            </tr>
            
            <tr>
                <th scope="row"><?php echo esc_html__( 'PayPal Webhook URL', 'fx-memberships' ); ?></th>
                <td>
                    <code class="fxm-webhook-url"><?php echo esc_html( $webhook_urls['paypal'] ); ?></code>
                    <button type="button" class="button button-secondary fxm-copy-url" data-url="<?php echo esc_attr( $webhook_urls['paypal'] ); ?>">
                        <?php echo esc_html__( 'Copy', 'fx-memberships' ); ?>
                    </button>
                </td>
            </tr>
        </table>
        
        <h3><?php echo esc_html__( 'Stripe Webhook Events', 'fx-memberships' ); ?></h3>
        <p><?php echo esc_html__( 'Enable these events in your Stripe webhook configuration:', 'fx-memberships' ); ?></p>
        <ul class="fxm-webhook-events">
            <li><code>checkout.session.completed</code></li>
            <li><code>customer.subscription.created</code></li>
            <li><code>customer.subscription.updated</code></li>
            <li><code>customer.subscription.deleted</code></li>
            <li><code>invoice.payment_succeeded</code></li>
            <li><code>invoice.payment_failed</code></li>
        </ul>
        
        <h3><?php echo esc_html__( 'PayPal Webhook Events', 'fx-memberships' ); ?></h3>
        <p><?php echo esc_html__( 'Enable these events in your PayPal webhook configuration:', 'fx-memberships' ); ?></p>
        <ul class="fxm-webhook-events">
            <li><code>BILLING.SUBSCRIPTION.CREATED</code></li>
            <li><code>BILLING.SUBSCRIPTION.ACTIVATED</code></li>
            <li><code>BILLING.SUBSCRIPTION.UPDATED</code></li>
            <li><code>BILLING.SUBSCRIPTION.SUSPENDED</code></li>
            <li><code>BILLING.SUBSCRIPTION.CANCELLED</code></li>
            <li><code>BILLING.SUBSCRIPTION.EXPIRED</code></li>
        </ul>
    </div>
    <?php
}

