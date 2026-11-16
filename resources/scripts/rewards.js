(function () {
    'use strict';

    var copiedLabel = (window.wpaffRewards && window.wpaffRewards.copied) || 'Copiado';
    var live;

    function announce(text) {
        if (!live) {
            live = document.createElement('span');
            live.className = 'rewards-panel__live';
            live.setAttribute('aria-live', 'polite');
            document.body.appendChild(live);
        }

        live.textContent = '';
        setTimeout(function () { live.textContent = text; }, 30);
    }

    function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text);
        }

        // Sitios sin HTTPS: copia clasica con un campo temporal.
        return new Promise(function (resolve, reject) {
            var area = document.createElement('textarea');
            area.value = text;
            area.setAttribute('readonly', '');
            area.style.position = 'fixed';
            area.style.opacity = '0';
            document.body.appendChild(area);
            area.select();

            try {
                document.execCommand('copy') ? resolve() : reject();
            } catch (e) {
                reject(e);
            }

            document.body.removeChild(area);
        });
    }

    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-rewards-copy]');

        if (!button) {
            return;
        }

        var source = document.getElementById(button.getAttribute('data-rewards-copy'));

        if (!source) {
            return;
        }

        event.preventDefault();

        var text = (source.value || source.textContent || '').trim();

        copyText(text).then(function () {
            button.classList.add('is-copied');
            announce(copiedLabel);

            clearTimeout(button._rewardsTimer);
            button._rewardsTimer = setTimeout(function () {
                button.classList.remove('is-copied');
            }, 1800);
        }, function () {
            var range = document.createRange();
            range.selectNodeContents(source);
            var selection = window.getSelection();
            selection.removeAllRanges();
            selection.addRange(range);
        });
    });

    // Confirmar antes de cambiar el codigo: el anterior deja de funcionar.
    document.addEventListener('submit', function (event) {
        var form = event.target;
        var message = form.getAttribute && form.getAttribute('data-rewards-confirm');

        if (message && !window.confirm(message)) {
            event.preventDefault();
        }
    });

    // El codigo nuevo se escribe en mayusculas y sin espacios.
    document.addEventListener('input', function (event) {
        if (!event.target.matches || !event.target.matches('.rewards-panel__code-input')) {
            return;
        }

        var field = event.target;
        var pos = field.selectionStart;
        field.value = field.value.toUpperCase().replace(/\s+/g, '-').replace(/[^A-Z0-9\-]/g, '');
        field.setSelectionRange(pos, pos);
    });
})();
