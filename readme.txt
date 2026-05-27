=== FX Memberships ===
Contributors: butterflymedia
Tags: memberships, subscriptions, stripe, paypal, content restriction
Requires at least: 2.0
Tested up to: 2.5.0
Requires PHP: 8.5
Stable tag: 1.0.1
License: GNU General Public License v3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Simple membership plugin with Stripe and PayPal integration using hosted checkout portals.

== Description ==

FX Memberships is a lightweight membership plugin that leverages Stripe and PayPal's hosted checkout experiences. Instead of handling payments directly, users are redirected to Stripe Checkout or PayPal's subscription flow, then webhooks update subscription status automatically.

= Key Features =

* **Stripe Checkout Integration** - Redirect users to Stripe's hosted checkout
* **PayPal Subscriptions** - Support for PayPal recurring payments
* **Content Restriction** - Shortcodes to restrict content by membership level
* **User Account Management** - Built-in account page shortcode
* **Customer Portal Integration** - Links to Stripe/PayPal billing management
* **Webhook Handling** - Automatic status updates via webhooks
* **Multiple Membership Levels** - Define unlimited membership tiers
* **Capability-Based Access** - Fine-grained content access control

= How It Works =

1. Configure your Stripe and/or PayPal API credentials
2. Create membership levels with corresponding Price/Plan IDs
3. Add subscribe buttons using shortcodes
4. Users checkout via Stripe/PayPal hosted pages
5. Webhooks automatically update subscription status
6. Restrict content using shortcodes

= Shortcodes =

* `[fxm_restricted level="premium"]Content here[/fxm_restricted]` - Restrict content
* `[fxm_subscribe_button level="premium"]` - Show subscribe button(s)
* `[fxm_account]` - User account information
* `[fxm_portal_link]` - Link to billing management portal
* `[fxm_if_member level="premium"]Content[/fxm_if_member]` - Show content to members
* `[fxm_if_not_member]Content[/fxm_if_not_member]` - Show content to non-members
* `[fxm_login_form]` - Login form for non-logged users

= Requirements =

* ClassicPress 2.5.0 or higher
* PHP 8.5 or higher
* Stripe PHP library (included in vendor folder)
* SSL certificate (required for webhooks)

== Installation ==

1. Upload the `fx-memberships` folder to the `/wp-content/plugins/` directory
2. Download the Stripe PHP library and place it in `/vendor/stripe-php/`
3. Activate the plugin through the 'Plugins' menu
4. Go to Memberships → Settings to configure your API keys
5. Create membership levels under Memberships → Levels
6. Configure webhooks in your Stripe/PayPal dashboards

= Stripe Setup =

1. Get your API keys from the Stripe Dashboard
2. Enter them in Memberships → Settings → Stripe
3. Create a webhook pointing to your site's webhook URL (shown in Settings → Webhooks)
4. Enable the required webhook events
5. Copy the webhook signing secret to settings

= PayPal Setup =

1. Create a REST API app in the PayPal Developer Dashboard
2. Enter the Client ID and Secret in Memberships → Settings → PayPal
3. Create subscription plans in PayPal Dashboard
4. Configure webhooks pointing to your site's webhook URL
5. Add the Webhook ID to settings

== Frequently Asked Questions ==

= Do I need PCI compliance? =

No! Because you use Stripe Checkout and PayPal's hosted pages, card data never touches your server.

= Can users manage their own subscriptions? =

Yes, users can access their Stripe or PayPal billing portal to update payment methods, cancel, or modify their subscriptions.

= Does this work with ClassicPress? =

Yes, this plugin is specifically designed for ClassicPress 2.5.0 and higher.

= Where do I get the Stripe PHP library? =

Download it from https://github.com/stripe/stripe-php and place the contents in the `/vendor/stripe-php/` folder within the plugin directory.

== Changelog ==

= 1.0.1 =
* Defer checkout and portal API calls until user click
* Require webhook signature verification when providers are enabled
* Remove unused code and Stripe publishable key settings
* Align Stripe API version with bundled SDK
* Bump minimum PHP to 8.5 and align local phpcs with CPCS

= 1.0.0 =
* Initial release
* Stripe Checkout integration
* PayPal Subscriptions integration
* Content restriction shortcodes
* Admin interface for settings and subscribers
* Webhook handling for both providers

== Upgrade Notice ==

= 1.0.1 =
Maintenance release: on-click checkout, required webhook verification, dead code removal, PHP 8.5.

= 1.0.0 =
Initial release of FX Memberships.
