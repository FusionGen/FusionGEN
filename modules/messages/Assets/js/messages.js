'use strict';

const updateCharacterCount = (textarea) => {
    const output = textarea.parentElement?.querySelector('[data-remaining-characters]');
    if (!(output instanceof HTMLElement)) {
        return;
    }

    const maximum = Number.parseInt(textarea.maxLength.toString(), 10);
    output.textContent = Math.max(0, maximum - textarea.value.length).toString();
};

document.querySelectorAll('[data-character-count]').forEach((element) => {
    if (!(element instanceof HTMLTextAreaElement)) {
        return;
    }
    updateCharacterCount(element);
    element.addEventListener('input', () => updateCharacterCount(element));
});

const recipient = document.getElementById('messages-recipient');
if (recipient instanceof HTMLInputElement) {
    const container = recipient.parentElement?.querySelector('.messages-recipient-results');
    const list = document.getElementById('messages-recipient-results');
    const empty = container?.querySelector('[data-no-recipients]');
    const status = document.getElementById('messages-recipient-status');
    let timeout = 0;
    let request = null;

    const closeResults = () => {
        if (container instanceof HTMLElement) {
            container.hidden = true;
        }
    };

    const showRecipients = (recipients) => {
        if (!(container instanceof HTMLElement) || !(list instanceof HTMLUListElement)) {
            return;
        }
        list.replaceChildren();
        recipients.forEach((account) => {
            if (typeof account.nickname !== 'string') {
                return;
            }
            const item = document.createElement('li');
            const button = document.createElement('button');
            button.type = 'button';
            button.role = 'option';
            button.textContent = account.nickname;
            button.addEventListener('click', () => {
                recipient.value = account.nickname;
                closeResults();
                recipient.focus();
            });
            item.append(button);
            list.append(item);
        });
        if (empty instanceof HTMLElement) {
            empty.hidden = list.childElementCount !== 0;
        }
        container.hidden = false;
    };

    recipient.addEventListener('input', () => {
        window.clearTimeout(timeout);
        request?.abort();
        if (status instanceof HTMLElement) status.textContent = '';
        const query = recipient.value.trim();
        if (query.length < 2) {
            closeResults();
            return;
        }

        timeout = window.setTimeout(async () => {
            const endpoint = recipient.dataset.recipientsUrl;
            if (!endpoint) {
                return;
            }
            const controller = new AbortController();
            request = controller;
            try {
                const url = new URL(endpoint, window.location.origin);
                url.searchParams.set('query', query);
                const response = await fetch(url, {
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    signal: controller.signal,
                });
                if (request !== controller || controller.signal.aborted) return;
                if (!response.ok) {
                    throw new Error('recipient_search_failed');
                }
                const result = await response.json();
                if (request !== controller || controller.signal.aborted) return;
                if (!result || !Array.isArray(result.recipients)) throw new Error('invalid_response');
                showRecipients(result.recipients);
            } catch (error) {
                if (request === controller && !controller.signal.aborted) {
                    closeResults();
                    if (status instanceof HTMLElement) status.textContent = recipient.dataset.searchFailed || '';
                }
            }
        }, 250);
    });

    recipient.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeResults();
        }
    });
    document.addEventListener('click', (event) => {
        if (!recipient.parentElement?.contains(event.target)) {
            closeResults();
        }
    });
}

document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirmed === 'true') {
        return;
    }
    event.preventDefault();

    let confirmed = false;
    if (window.Swal && typeof window.Swal.fire === 'function') {
        const result = await window.Swal.fire({
            text: form.dataset.confirm,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#c84c4c',
        });
        confirmed = result.isConfirmed === true;
    } else {
        confirmed = window.confirm(form.dataset.confirm);
    }
    if (confirmed) {
        form.dataset.confirmed = 'true';
        form.requestSubmit();
    }
});
