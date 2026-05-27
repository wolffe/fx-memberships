<?php
/**
 * FX Memberships - Help tab
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Render Help tab content
 */
function fxm_render_help_tab() {
    $webhook_urls = [
        'stripe' => rest_url( 'fxm/v1/stripe/webhook' ),
        'paypal' => rest_url( 'fxm/v1/paypal/webhook' ),
    ];
    $levels_url      = admin_url( 'admin.php?page=fxm-levels' );
    $subscribers_url = admin_url( 'admin.php?page=fxm-subscribers' );
    $settings_url    = admin_url( 'admin.php?page=fxm-settings' );
    ?>
    <div class="fxm-help">

        <section class="fxm-help-section">
            <h2><?php echo esc_html__( 'What this plugin does', 'fx-memberships' ); ?></h2>
            <p><?php echo esc_html__( 'FX Memberships lets you sell recurring memberships on your ClassicPress site. Payments are handled entirely on Stripe or PayPal — your site never stores card details.', 'fx-memberships' ); ?></p>
            <p><?php echo esc_html__( 'Your site creates checkout links, receives webhook updates, stores each member’s subscription status, and shows or hides content based on that status. Members manage billing, invoices, and cancellations in Stripe’s or PayPal’s hosted customer area.', 'fx-memberships' ); ?></p>
        </section>

        <section class="fxm-help-section">
            <h2><?php echo esc_html__( 'Quick start checklist', 'fx-memberships' ); ?></h2>
            <ol class="fxm-help-checklist">
                <li><?php echo esc_html__( 'Create products and prices (Stripe) or subscription plans (PayPal) in your payment provider dashboard.', 'fx-memberships' ); ?></li>
                <li><?php
                echo wp_kses_post(
                    sprintf(
                        /* translators: %s: admin menu link */
                        __( 'Add membership levels under %s and paste each Price ID or Plan ID.', 'fx-memberships' ),
                        '<a href="' . esc_url( $levels_url ) . '">' . esc_html__( 'Memberships → Levels', 'fx-memberships' ) . '</a>'
                    )
                );
                ?></li>
                <li><?php
                echo wp_kses_post(
                    sprintf(
                        /* translators: 1: Stripe settings link, 2: PayPal settings link */
                        __( 'Enter API credentials on the %1$s and %2$s tabs.', 'fx-memberships' ),
                        '<a href="' . esc_url( $settings_url . '&tab=stripe' ) . '">Stripe</a>',
                        '<a href="' . esc_url( $settings_url . '&tab=paypal' ) . '">PayPal</a>'
                    )
                );
                ?></li>
                <li><?php
                echo wp_kses_post(
                    sprintf(
                        /* translators: %s: webhooks tab link */
                        __( 'Copy webhook URLs from the %s tab into Stripe and PayPal, enable the listed events, and save the signing secret / webhook ID back in settings.', 'fx-memberships' ),
                        '<a href="' . esc_url( $settings_url . '&tab=webhooks' ) . '">' . esc_html__( 'Webhooks', 'fx-memberships' ) . '</a>'
                    )
                );
                ?></li>
                <li><?php echo esc_html__( 'Choose Success, Cancel, and Account pages under General settings (pages are created automatically on first activation if missing).', 'fx-memberships' ); ?></li>
                <li><?php echo esc_html__( 'Add shortcodes to your pages or posts (see below).', 'fx-memberships' ); ?></li>
                <li><?php echo esc_html__( 'Run a test checkout in Test/Sandbox mode before going live.', 'fx-memberships' ); ?></li>
            </ol>
        </section>

        <section class="fxm-help-section">
            <h2><?php echo esc_html__( 'How checkout works (for site owners)', 'fx-memberships' ); ?></h2>
            <ol>
                <li><?php echo esc_html__( 'A visitor clicks a subscribe button on your site.', 'fx-memberships' ); ?></li>
                <li><?php echo esc_html__( 'The plugin creates a checkout session with Stripe or PayPal only at that moment (not when the page loads).', 'fx-memberships' ); ?></li>
                <li><?php echo esc_html__( 'The visitor completes payment on the provider’s hosted page.', 'fx-memberships' ); ?></li>
                <li><?php echo esc_html__( 'Stripe or PayPal sends a webhook to your site confirming the subscription.', 'fx-memberships' ); ?></li>
                <li><?php echo esc_html__( 'The plugin links the subscription to a ClassicPress user and grants access to member content.', 'fx-memberships' ); ?></li>
            </ol>
            <p class="description"><?php echo esc_html__( 'If checkout succeeds but access is not granted, webhooks are almost always misconfigured. Check the Webhooks tab and the troubleshooting section below.', 'fx-memberships' ); ?></p>
        </section>

        <section class="fxm-help-section">
            <h2><?php echo esc_html__( 'For your members', 'fx-memberships' ); ?></h2>
            <ul>
                <li><?php echo esc_html__( 'Subscribe using the button on your pricing or restricted-content pages.', 'fx-memberships' ); ?></li>
                <li><?php echo esc_html__( 'View status on the Account page (use the [fxm_account] shortcode).', 'fx-memberships' ); ?></li>
                <li><?php echo esc_html__( 'Update payment method, view invoices, upgrade, or cancel in Stripe’s Billing Portal or PayPal’s autopay area — not on your ClassicPress site.', 'fx-memberships' ); ?></li>
            </ul>
        </section>

        <section class="fxm-help-section">
            <h2><?php echo esc_html__( 'Stripe setup', 'fx-memberships' ); ?></h2>
            <ol>
                <li><?php echo esc_html__( 'In the Stripe Dashboard, create a Product with a recurring Price.', 'fx-memberships' ); ?></li>
                <li><?php echo esc_html__( 'Copy the Price ID (starts with price_) into your membership level.', 'fx-memberships' ); ?></li>
                <li><?php echo esc_html__( 'Under Developers → API keys, copy the Secret key for Test or Live mode into plugin settings.', 'fx-memberships' ); ?></li>
                <li><?php echo esc_html__( 'Under Settings → Billing → Customer portal, configure what subscribers can manage (cancel, update payment method, etc.).', 'fx-memberships' ); ?></li>
                <li><?php echo esc_html__( 'Create a webhook pointing to the Stripe URL below; enable the events listed on the Webhooks tab; paste the signing secret into Stripe settings.', 'fx-memberships' ); ?></li>
            </ol>
            <p><strong><?php echo esc_html__( 'Webhook URL:', 'fx-memberships' ); ?></strong> <code class="fxm-webhook-url"><?php echo esc_html( $webhook_urls['stripe'] ); ?></code></p>
            <p class="description"><?php echo esc_html__( 'Use Test mode and test card numbers until everything works, then switch to Live keys and a Live webhook.', 'fx-memberships' ); ?></p>
        </section>

        <section class="fxm-help-section">
            <h2><?php echo esc_html__( 'PayPal setup', 'fx-memberships' ); ?></h2>
            <ol>
                <li><?php echo esc_html__( 'In the PayPal Developer Dashboard, create a REST API app and copy Client ID and Secret.', 'fx-memberships' ); ?></li>
                <li><?php echo esc_html__( 'In PayPal, create a Subscription Plan and copy the Plan ID into your membership level.', 'fx-memberships' ); ?></li>
                <li><?php echo esc_html__( 'Create a webhook pointing to the PayPal URL below; enable subscription events; copy the Webhook ID into plugin settings.', 'fx-memberships' ); ?></li>
            </ol>
            <p><strong><?php echo esc_html__( 'Webhook URL:', 'fx-memberships' ); ?></strong> <code class="fxm-webhook-url"><?php echo esc_html( $webhook_urls['paypal'] ); ?></code></p>
            <p class="description"><?php echo esc_html__( 'PayPal has no portal session API like Stripe. Manage Subscription sends members to PayPal’s autopay page.', 'fx-memberships' ); ?></p>
        </section>

        <section class="fxm-help-section">
            <h2><?php echo esc_html__( 'Membership levels', 'fx-memberships' ); ?></h2>
            <p><?php
            echo wp_kses_post(
                sprintf(
                    /* translators: %s: admin menu link */
                    __( 'Configure levels under %s. Each level needs:', 'fx-memberships' ),
                    '<a href="' . esc_url( $levels_url ) . '">' . esc_html__( 'Memberships → Levels', 'fx-memberships' ) . '</a>'
                )
            );
            ?></p>
            <ul>
                <li><?php echo esc_html__( 'A unique slug (used in shortcodes).', 'fx-memberships' ); ?></li>
                <li><?php echo esc_html__( 'Stripe Price ID and/or PayPal Plan ID from your provider dashboard.', 'fx-memberships' ); ?></li>
                <li><?php echo esc_html__( 'Optional capabilities (comma-separated) for fine-grained access if you extend the plugin.', 'fx-memberships' ); ?></li>
                <li><?php echo esc_html__( 'Order — higher order levels include access to lower-tier restricted content.', 'fx-memberships' ); ?></li>
            </ul>
        </section>

        <section class="fxm-help-section">
            <h2><?php echo esc_html__( 'Shortcodes', 'fx-memberships' ); ?></h2>
            <table class="widefat striped fxm-help-table">
                <thead>
                    <tr>
                        <th><?php echo esc_html__( 'Shortcode', 'fx-memberships' ); ?></th>
                        <th><?php echo esc_html__( 'Purpose', 'fx-memberships' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><code>[fxm_subscribe_button level="premium"]</code></td>
                        <td><?php echo esc_html__( 'Subscribe button(s) for a level. Omit level to use the first configured level. Add provider="stripe" or provider="paypal" for one provider only.', 'fx-memberships' ); ?></td>
                    </tr>
                    <tr>
                        <td><code>[fxm_restricted level="premium"]…[/fxm_restricted]</code></td>
                        <td><?php echo esc_html__( 'Hide wrapped content from non-members. Shows subscribe button or login link when denied.', 'fx-memberships' ); ?></td>
                    </tr>
                    <tr>
                        <td><code>[fxm_if_member level="premium"]…[/fxm_if_member]</code></td>
                        <td><?php echo esc_html__( 'Show content only to members with access to the level.', 'fx-memberships' ); ?></td>
                    </tr>
                    <tr>
                        <td><code>[fxm_if_not_member]…[/fxm_if_not_member]</code></td>
                        <td><?php echo esc_html__( 'Show content only to visitors without membership access.', 'fx-memberships' ); ?></td>
                    </tr>
                    <tr>
                        <td><code>[fxm_account]</code></td>
                        <td><?php echo esc_html__( 'Member account summary, subscription status, portal link, or subscribe buttons.', 'fx-memberships' ); ?></td>
                    </tr>
                    <tr>
                        <td><code>[fxm_portal_link text="Manage Billing"]</code></td>
                        <td><?php echo esc_html__( 'Link or button to the hosted billing portal (Stripe session created on click).', 'fx-memberships' ); ?></td>
                    </tr>
                    <tr>
                        <td><code>[fxm_login_form]</code></td>
                        <td><?php echo esc_html__( 'Login form for guests.', 'fx-memberships' ); ?></td>
                    </tr>
                </tbody>
            </table>
        </section>

        <section class="fxm-help-section">
            <h2><?php echo esc_html__( 'Admin: subscribers', 'fx-memberships' ); ?></h2>
            <p><?php
            echo wp_kses_post(
                sprintf(
                    /* translators: %s: admin menu link */
                    __( 'The %s page lists users with subscription data stored by the plugin.', 'fx-memberships' ),
                    '<a href="' . esc_url( $subscribers_url ) . '">' . esc_html__( 'Subscribers', 'fx-memberships' ) . '</a>'
                )
            );
            ?></p>
            <ul>
                <li><strong><?php echo esc_html__( 'Sync', 'fx-memberships' ); ?></strong> — <?php echo esc_html__( 'Pulls the latest status from Stripe or PayPal for that user.', 'fx-memberships' ); ?></li>
                <li><strong><?php echo esc_html__( 'Export CSV', 'fx-memberships' ); ?></strong> — <?php echo esc_html__( 'Download subscriber data for reporting.', 'fx-memberships' ); ?></li>
            </ul>
            <p class="description"><?php echo esc_html__( 'Cancel or change plans in the payment provider dashboard or via the member’s hosted portal — not from this admin screen.', 'fx-memberships' ); ?></p>
        </section>

        <section class="fxm-help-section">
            <h2><?php echo esc_html__( 'Requirements', 'fx-memberships' ); ?></h2>
            <ul>
                <li><?php echo esc_html__( 'ClassicPress 2.5.0 or newer', 'fx-memberships' ); ?></li>
                <li><?php echo esc_html__( 'PHP 8.5 or newer', 'fx-memberships' ); ?></li>
                <li><?php echo esc_html__( 'HTTPS (SSL) on your site — required for webhooks and secure checkout redirects', 'fx-memberships' ); ?></li>
                <li><?php echo esc_html__( 'Stripe PHP library in vendor/stripe-php/ (included with the plugin)', 'fx-memberships' ); ?></li>
            </ul>
        </section>

        <section class="fxm-help-section">
            <h2><?php echo esc_html__( 'Security notes', 'fx-memberships' ); ?></h2>
            <ul>
                <li><?php echo esc_html__( 'Only Secret keys are stored — no card data passes through your server.', 'fx-memberships' ); ?></li>
                <li><?php echo esc_html__( 'Webhooks are rejected unless the Stripe signing secret or PayPal webhook ID is configured.', 'fx-memberships' ); ?></li>
                <li><?php echo esc_html__( 'Keep API keys out of version control and restrict admin access to Memberships settings.', 'fx-memberships' ); ?></li>
            </ul>
        </section>

        <section class="fxm-help-section">
            <h2><?php echo esc_html__( 'Troubleshooting', 'fx-memberships' ); ?></h2>
            <table class="widefat striped fxm-help-table">
                <thead>
                    <tr>
                        <th><?php echo esc_html__( 'Problem', 'fx-memberships' ); ?></th>
                        <th><?php echo esc_html__( 'What to check', 'fx-memberships' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><?php echo esc_html__( 'Payment works but member has no access', 'fx-memberships' ); ?></td>
                        <td><?php echo esc_html__( 'Webhook URL, signing secret/webhook ID, enabled events, and HTTPS. Use provider dashboard webhook logs for failed deliveries.', 'fx-memberships' ); ?></td>
                    </tr>
                    <tr>
                        <td><?php echo esc_html__( 'Subscribe button does nothing', 'fx-memberships' ); ?></td>
                        <td><?php echo esc_html__( 'Level has a Price/Plan ID; provider is enabled; secret key or PayPal credentials are saved. Check browser console for errors.', 'fx-memberships' ); ?></td>
                    </tr>
                    <tr>
                        <td><?php echo esc_html__( 'Portal link missing or fails', 'fx-memberships' ); ?></td>
                        <td><?php echo esc_html__( 'User must be logged in with an active subscription. Stripe: customer ID must exist. Enable Customer Portal in Stripe Dashboard.', 'fx-memberships' ); ?></td>
                    </tr>
                    <tr>
                        <td><?php echo esc_html__( 'Wrong membership level assigned', 'fx-memberships' ); ?></td>
                        <td><?php echo esc_html__( 'Price ID or Plan ID on the level must match the product sold. Metadata is set during checkout for logged-in users.', 'fx-memberships' ); ?></td>
                    </tr>
                    <tr>
                        <td><?php echo esc_html__( 'Debug logging', 'fx-memberships' ); ?></td>
                        <td><?php echo esc_html__( 'Enable WP_DEBUG in wp-config.php. Messages are written to the PHP error log with the [FX Memberships] prefix.', 'fx-memberships' ); ?></td>
                    </tr>
                </tbody>
            </table>
        </section>

        <section class="fxm-help-section fxm-help-technical">
            <h2><?php echo esc_html__( 'Technical reference', 'fx-memberships' ); ?></h2>

            <h3><?php echo esc_html__( 'Architecture', 'fx-memberships' ); ?></h3>
            <p><?php echo esc_html__( 'Hosted checkout only: Checkout Sessions (Stripe) and Subscriptions API (PayPal). No Stripe.js, Payment Elements, or on-site card forms. Subscription state is cached in user meta; providers remain the source of truth.', 'fx-memberships' ); ?></p>

            <h3><?php echo esc_html__( 'REST endpoints', 'fx-memberships' ); ?></h3>
            <ul>
                <li><code>POST <?php echo esc_html( $webhook_urls['stripe'] ); ?></code> — <?php echo esc_html__( 'Stripe webhooks (public, signature verified).', 'fx-memberships' ); ?></li>
                <li><code>POST <?php echo esc_html( $webhook_urls['paypal'] ); ?></code> — <?php echo esc_html__( 'PayPal webhooks (public, signature verified).', 'fx-memberships' ); ?></li>
                <li><code>GET <?php echo esc_html( rest_url( 'fxm/v1/subscription/status' ) ); ?></code> — <?php echo esc_html__( 'Current user subscription status (logged-in, REST nonce).', 'fx-memberships' ); ?></li>
            </ul>

            <h3><?php echo esc_html__( 'Frontend AJAX', 'fx-memberships' ); ?></h3>
            <ul>
                <li><code>fxm_checkout</code> — <?php echo esc_html__( 'Creates checkout URL on button click (logged-in and guest).', 'fx-memberships' ); ?></li>
                <li><code>fxm_stripe_portal</code> — <?php echo esc_html__( 'Creates Stripe Billing Portal session (logged-in only).', 'fx-memberships' ); ?></li>
            </ul>

            <h3><?php echo esc_html__( 'User meta keys', 'fx-memberships' ); ?></h3>
            <p><code>_fxm_subscription_id</code>, <code>_fxm_subscription_status</code>, <code>_fxm_subscription_provider</code>, <code>_fxm_customer_id</code>, <code>_fxm_membership_level</code>, <code>_fxm_subscription_start</code>, <code>_fxm_subscription_end</code>, <code>_fxm_subscription_updated</code></p>

            <h3><?php echo esc_html__( 'Hooks for developers', 'fx-memberships' ); ?></h3>
            <p><?php echo esc_html__( 'Actions:', 'fx-memberships' ); ?> <code>fxm_subscription_created</code>, <code>fxm_subscription_updated</code>, <code>fxm_subscription_status_changed</code>, <code>fxm_subscription_activated</code>, <code>fxm_subscription_canceled</code>, <code>fxm_subscription_expired</code>, <code>fxm_user_created_from_checkout</code>, <code>fxm_stripe_webhook</code>, <code>fxm_paypal_webhook</code></p>
            <p><?php echo esc_html__( 'Filters:', 'fx-memberships' ); ?> <code>fxm_can_access_content</code>, <code>fxm_restricted_message</code>, <code>fxm_membership_levels</code>, <code>fxm_active_subscription_statuses</code>, <code>fxm_level_capabilities</code>, <code>fxm_checkout_success_url</code>, <code>fxm_checkout_cancel_url</code></p>

            <h3><?php echo esc_html__( 'Stripe API version', 'fx-memberships' ); ?></h3>
            <p><?php echo esc_html__( 'The plugin pins Stripe API version 2025-11-17.clover to match the bundled stripe-php SDK.', 'fx-memberships' ); ?></p>
        </section>

    </div>
    <?php
}
