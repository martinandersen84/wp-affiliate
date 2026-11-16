(function () {
    'use strict';

    var label = (window.wpaffRewards && window.wpaffRewards.copied) || 'Copiado';

    function copy(field) {
        var value = field.value || field.textContent || '';

        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(value);
        }

        return new Promise(function (resolve, reject) {
            try {
                field.focus();
                field.select();
                document.execCommand('copy') ? resolve() : reject();
            } catch (e) {
                reject(e);
            }
        });
    }

    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-rewards-copy]');

        if (!button) {
            return;
        }

        var field = document.getElementById(button.getAttribute('data-rewards-copy'));

        if (!field) {
            return;
        }

        event.preventDefault();

        copy(field).then(function () {
            if (!button.dataset.label) {
                button.dataset.label = button.textContent;
            }

            button.textContent = label;
            button.classList.add('is-copied');

            clearTimeout(button._rewardsTimer);
            button._rewardsTimer = setTimeout(function () {
                button.textContent = button.dataset.label;
                button.classList.remove('is-copied');
            }, 1600);
        }, function () {
            field.focus();
            field.select();
        });
    });
})();
