/**
 * FX Memberships - Frontend Scripts
 */
(function () {
    'use strict';

    function postAjax(action, data) {
        var body = new FormData();
        body.append('action', action);
        body.append('nonce', fxmFrontend.nonce);

        Object.keys(data).forEach(function (key) {
            body.append(key, data[key]);
        });

        return fetch(fxmFrontend.ajaxUrl, {
            method: 'POST',
            body: body,
            credentials: 'same-origin'
        }).then(function (response) {
            return response.json();
        });
    }

    function redirectFromResponse(result, button) {
        if (result.success && result.data && result.data.url) {
            if (typeof gtag === 'function' && button && button.classList.contains('fxm-button')) {
                var provider = button.classList.contains('fxm-button-stripe') ? 'stripe' : 'paypal';
                gtag('event', 'begin_checkout', { payment_provider: provider });
            }
            window.location.href = result.data.url;
            return;
        }

        if (button) {
            button.classList.remove('fxm-loading');
        }

        var message = (result.data && result.data.message) ? result.data.message : 'Request failed.';
        window.alert(message);
    }

    document.addEventListener('click', function (e) {
        var button = e.target.closest('.fxm-button');

        if (button) {
            e.preventDefault();
            button.classList.add('fxm-loading');

            postAjax('fxm_checkout', {
                level: button.getAttribute('data-level') || '',
                provider: button.getAttribute('data-provider') || ''
            }).then(function (result) {
                redirectFromResponse(result, button);
            }).catch(function () {
                button.classList.remove('fxm-loading');
            });

            return;
        }

        var portal = e.target.closest('.fxm-portal-stripe');

        if (portal) {
            e.preventDefault();
            portal.classList.add('fxm-loading');

            postAjax('fxm_stripe_portal', {}).then(function (result) {
                redirectFromResponse(result, portal);
            }).catch(function () {
                portal.classList.remove('fxm-loading');
            });
        }
    });
})();
