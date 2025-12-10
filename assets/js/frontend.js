/**
 * FX Memberships - Frontend Scripts
 */
(function () {
    'use strict';

    // Handle subscribe button clicks (for tracking/analytics)
    document.addEventListener('click', function (e) {
        var button = e.target.closest('.fxm-button');

        if (button) {
            // Add loading state
            button.classList.add('fxm-loading');

            // Track click if analytics available
            if (typeof gtag === 'function') {
                var provider = button.classList.contains('fxm-button-stripe') ? 'stripe' : 'paypal';
                gtag('event', 'begin_checkout', {
                    'payment_provider': provider
                });
            }
        }
    });

    // Check subscription status on page load (if logged in)
    function checkSubscriptionStatus() {
        if (!fxmFrontend.restUrl) {
            return;
        }

        fetch(fxmFrontend.restUrl + 'subscription/status', {
            method: 'GET',
            headers: {
                'X-WP-Nonce': fxmFrontend.nonce
            }
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('Not logged in or error');
                }
                return response.json();
            })
            .then(function (data) {
                // Dispatch custom event with subscription data
                document.dispatchEvent(new CustomEvent('fxm:subscription_status', {
                    detail: data
                }));
            })
            .catch(function (error) {
                // User not logged in or error - ignore
            });
    }

    // Initialize
    document.addEventListener('DOMContentLoaded', function () {
        // Optional: Check status on load
        // checkSubscriptionStatus();
    });
})();

