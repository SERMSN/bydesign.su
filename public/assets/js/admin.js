(() => {
    'use strict';

    document.querySelectorAll('[data-confirm]').forEach((button) => {
        button.addEventListener('click', (event) => {
            const message = button.dataset.confirm || 'Вы уверены?';

            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('[data-video-type]').forEach((select) => {
        const form = select.closest('form');

        if (!form) {
            return;
        }

        const groups = Array.from(form.querySelectorAll('[data-video-field]'));

        const sync = () => {
            groups.forEach((group) => {
                group.hidden = group.dataset.videoField !== select.value;
            });
        };

        select.addEventListener('change', sync);
        sync();
    });
})();
