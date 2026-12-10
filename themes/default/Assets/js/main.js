'use strict';

window.jQuery(($) => {
    $('.loader').fadeOut();
    $('#preloder').delay(400).fadeOut('slow');

    const voteReminder = document.querySelector('[data-vote-reminder]');
    if (voteReminder !== null) {
        const dialog = voteReminder.querySelector('[role="dialog"]');
        const dismiss = () => {
            voteReminder.hidden = true;
            document.body.classList.remove('has-vote-reminder');
        };

        document.body.classList.add('has-vote-reminder');
        voteReminder.querySelectorAll('[data-vote-reminder-dismiss]').forEach((button) => {
            button.addEventListener('click', dismiss);
        });
        voteReminder.addEventListener('click', (event) => {
            if (event.target === voteReminder) {
                dismiss();
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && ! voteReminder.hidden) {
                dismiss();
            }
        });
        if (dialog instanceof HTMLElement) {
            dialog.focus({ preventScroll: true });
        }
    }

    if (typeof $.fn.magnificPopup === 'function') {
        $('.video-play').magnificPopup({
            disableOn: 700,
            type: 'iframe',
            mainClass: 'mfp-fade',
            removalDelay: 160,
            preloader: true,
            fixedContentPos: false,
        });
    }

    if (typeof window.bootstrap === 'undefined') {
        return;
    }

    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((element) => {
        new window.bootstrap.Tooltip(element);
    });
});

(() => {
    const endpoint = document.body?.dataset.mailQueueUrl || '';
    const csrfName = document.body?.dataset.csrfName || '';
    const csrfHash = document.body?.dataset.csrfHash || '';
    if (endpoint === '' || csrfName === '' || csrfHash === '') {
        return;
    }

    window.setTimeout(() => {
        const body = new URLSearchParams();
        body.set(csrfName, csrfHash);
        window.fetch(endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            keepalive: true,
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body,
        }).then((response) => {
            if (!response.ok) throw new Error('mail_queue_failed');
            return response.json();
        })
            .then((result) => {
                if (!result || typeof result.csrfHash !== 'string') throw new Error('invalid_response');
                document.body.dataset.csrfHash = result.csrfHash;
                document.querySelectorAll('input[type="hidden"]').forEach((input) => {
                    if (input instanceof HTMLInputElement && input.name === csrfName) {
                        input.value = result.csrfHash;
                    }
                });
            })
            .catch(() => {
                const notice = document.createElement('p');
                notice.className = 'alert alert-warning';
                notice.setAttribute('role', 'alert');
                notice.textContent = document.body.dataset.backgroundError || '';
                (document.querySelector('main') || document.body).prepend(notice);
            });
    }, 250);
})();
