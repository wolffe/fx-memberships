/**
 * FX Memberships - Admin Scripts
 */
(function () {
    'use strict';

    // Copy URL button
    document.addEventListener('click', function (e) {
        if (e.target.classList.contains('fxm-copy-url')) {
            var url = e.target.getAttribute('data-url');

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(function () {
                    var originalText = e.target.textContent;
                    e.target.textContent = fxmAdmin.strings.saved || 'Copied!';

                    setTimeout(function () {
                        e.target.textContent = originalText;
                    }, 2000);
                });
            } else {
                // Fallback for older browsers
                var textarea = document.createElement('textarea');
                textarea.value = url;
                textarea.style.position = 'fixed';
                textarea.style.opacity = '0';
                document.body.appendChild(textarea);
                textarea.select();

                try {
                    document.execCommand('copy');
                    var originalText = e.target.textContent;
                    e.target.textContent = fxmAdmin.strings.saved || 'Copied!';

                    setTimeout(function () {
                        e.target.textContent = originalText;
                    }, 2000);
                } catch (err) {
                    console.error('Copy failed:', err);
                }

                document.body.removeChild(textarea);
            }
        }
    });

    // Auto-generate slug from name
    var nameInput = document.getElementById('level_name');
    var slugInput = document.getElementById('level_slug');

    if (nameInput && slugInput && !slugInput.readOnly) {
        nameInput.addEventListener('blur', function () {
            if (slugInput.value === '') {
                slugInput.value = nameInput.value
                    .toLowerCase()
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/^-|-$/g, '');
            }
        });
    }

    // Confirm delete actions
    document.querySelectorAll('.fxm-confirm-delete').forEach(function (el) {
        el.addEventListener('click', function (e) {
            if (!confirm(fxmAdmin.strings.confirmDelete || 'Are you sure?')) {
                e.preventDefault();
            }
        });
    });

    // AJAX sync subscription
    document.querySelectorAll('.fxm-sync-subscription').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();

            var userId = this.getAttribute('data-user-id');
            var originalText = this.textContent;

            this.textContent = fxmAdmin.strings.saving || 'Syncing...';
            this.disabled = true;

            var formData = new FormData();
            formData.append('action', 'fxm_sync_subscription');
            formData.append('nonce', fxmAdmin.nonce);
            formData.append('user_id', userId);

            fetch(fxmAdmin.ajaxUrl, {
                method: 'POST',
                body: formData
            })
                .then(function (response) {
                    return response.json();
                })
                .then(function (data) {
                    if (data.success) {
                        alert(data.data.message || 'Synced!');
                        location.reload();
                    } else {
                        alert(data.data.message || fxmAdmin.strings.error || 'An error occurred.');
                    }
                })
                .catch(function (error) {
                    console.error('Sync error:', error);
                    alert(fxmAdmin.strings.error || 'An error occurred.');
                })
                .finally(function () {
                    btn.textContent = originalText;
                    btn.disabled = false;
                });
        });
    });
})();

