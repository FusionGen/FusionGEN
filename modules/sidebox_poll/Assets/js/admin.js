'use strict';

const updatePollCsrf = (payload) => {
    if (
        typeof payload?.csrfName !== 'string'
        || typeof payload?.csrfHash !== 'string'
        || payload.csrfName.length === 0
        || payload.csrfHash.length === 0
    ) {
        return;
    }
    document.querySelectorAll('input[type="hidden"]').forEach((input) => {
        if (input instanceof HTMLInputElement && input.name === payload.csrfName) {
            input.value = payload.csrfHash;
        }
    });
};

const pollAdminError = async (message) => {
    if (typeof window.FusionGenAdmin?.alert === 'function') {
        await window.FusionGenAdmin.alert('error', message);

        return;
    }
    window.alert(message);
};

const submitPollForm = async (form) => {
    const target = new URL(form.action, window.location.origin);
    if (target.origin !== window.location.origin) {
        throw new Error('Cross-origin poll request blocked.');
    }
    const controller = new AbortController();
    const timeout = window.setTimeout(() => controller.abort(), 7500);
    try {
        const response = await fetch(target.href, {
            body: new FormData(form),
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            method: 'POST',
            signal: controller.signal,
        });
        const payload = await response.json();
        updatePollCsrf(payload);
        if (!response.ok || payload?.status !== 'success') {
            await pollAdminError(typeof payload?.message === 'string' && payload.message.trim() !== ''
                ? payload.message : form.dataset.failed || '');
            return;
        }

        if (typeof payload.redirect !== 'string' || payload.redirect.length === 0) {
            throw new Error('Poll redirect URL is missing.');
        }
        const redirect = new URL(payload.redirect, window.location.origin);
        if (redirect.origin !== window.location.origin) {
            throw new Error('Cross-origin poll redirect blocked.');
        }
        if (typeof window.FusionGenAdmin?.navigate === 'function') {
            await window.FusionGenAdmin.navigate(redirect.href);
            await window.FusionGenAdmin.alert(
                'success',
                typeof payload.message === 'string' ? payload.message : '',
            );

            return;
        }
        window.location.assign(redirect.href);
    } finally {
        window.clearTimeout(timeout);
    }
};

document.querySelectorAll('[data-poll-admin-create]').forEach((form) => {
    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    const tabs = form.querySelector('[data-language-tabs]');
    const add = form.querySelector('[data-add-answer]');
    const answerContainers = Array.from(form.querySelectorAll('[data-poll-answers]'))
        .filter((container) => container instanceof HTMLElement);
    if (
        !(tabs instanceof HTMLElement)
        || !(add instanceof HTMLButtonElement)
        || answerContainers.length === 0
    ) {
        return;
    }

    const answerCount = () => answerContainers[0].querySelectorAll('[data-answer-row]').length;
    const usedIndexes = Array.from(form.querySelectorAll('[data-answer-index]'))
        .map((element) => Number.parseInt(element.getAttribute('data-answer-index') ?? '', 10))
        .filter(Number.isSafeInteger);
    let nextIndex = usedIndexes.length === 0 ? 0 : Math.max(...usedIndexes) + 1;

    const createAnswerRow = (container, locale, index) => {
        const row = document.createElement('div');
        const label = document.createElement('label');
        const caption = document.createElement('span');
        const input = document.createElement('input');
        const removeButton = document.createElement('button');

        row.className = 'sidebox-poll-admin__answer';
        row.dataset.answerRow = '';
        row.dataset.answerIndex = String(index);
        label.className = 'form-group admin-field';
        caption.textContent = tabs.dataset.answerLabel ?? '';
        input.name = `answers[${locale}][]`;
        input.type = 'text';
        input.maxLength = 50;
        input.required = locale === 'en';
        removeButton.type = 'button';
        removeButton.dataset.removeAnswer = '';
        removeButton.dataset.answerIndex = String(index);
        removeButton.textContent = tabs.dataset.removeLabel ?? '';
        label.append(caption, input);
        row.append(label, removeButton);
        container.append(row);

        return input;
    };

    form.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }
        const removeButton = target.closest('[data-remove-answer]');
        if (!(removeButton instanceof HTMLButtonElement) || answerCount() <= 2) {
            return;
        }
        const index = removeButton.dataset.answerIndex ?? '';
        answerContainers.forEach((container) => {
            Array.from(container.querySelectorAll('[data-answer-row]'))
                .find((row) => row.getAttribute('data-answer-index') === index)
                ?.remove();
        });
        add.disabled = false;
    });
    add.addEventListener('click', () => {
        if (answerCount() >= 10) {
            add.disabled = true;
            return;
        }

        const index = nextIndex;
        nextIndex += 1;
        let focusTarget = null;
        answerContainers.forEach((container) => {
            const locale = container.dataset.locale ?? '';
            if (!/^[a-z]{2}$/.test(locale)) {
                return;
            }
            const input = createAnswerRow(container, locale, index);
            if (container.closest('.tab-pane')?.classList.contains('active')) {
                focusTarget = input;
            }
        });
        focusTarget?.focus();
        add.disabled = answerCount() >= 10;
    });
});

document.querySelectorAll(
    '[data-poll-admin-create]',
).forEach((form) => {
    if (!(form instanceof HTMLFormElement)) {
        return;
    }
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const submitter = event.submitter;
        if (submitter instanceof HTMLButtonElement) {
            submitter.disabled = true;
        }
        try {
            await submitPollForm(form);
        } catch {
            pollAdminError(form.dataset.failed ?? '');
        } finally {
            if (submitter instanceof HTMLButtonElement) {
                submitter.disabled = false;
            }
        }
    });
});
