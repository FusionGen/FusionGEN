'use strict';

document.querySelectorAll('[data-news-comments]').forEach((container) => {
    if (!(container instanceof HTMLElement)) {
        return;
    }

    const content = container.querySelector('[data-news-comments-content]');
    const toggle = container.querySelector('[data-news-comments-toggle]');
    const url = container.dataset.commentsUrl || '';
    if (!(content instanceof HTMLElement) || !(toggle instanceof HTMLAnchorElement) || url === '') {
        return;
    }

    let loading = false;
    const load = async () => {
        if (loading) {
            return false;
        }
        loading = true;
        try {
            const response = await fetch(url, {
                cache: 'no-store',
                credentials: 'same-origin',
                headers: {'X-Requested-With': 'XMLHttpRequest'},
            });
            if (!response.ok) {
                return false;
            }
            const parsed = new DOMParser().parseFromString(await response.text(), 'text/html');
            content.replaceChildren(...parsed.body.childNodes);
            content.hidden = false;
            return true;
        } catch {
            return false;
        } finally {
            loading = false;
        }
    };

    toggle.addEventListener('click', async (event) => {
        event.preventDefault();
        if (!content.hidden && content.childNodes.length > 0) {
            content.hidden = true;
            return;
        }
        if (content.childNodes.length > 0) {
            content.hidden = false;
            return;
        }
        if (!await load()) {
            window.location.assign(toggle.href);
        }
    });

    content.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }
        event.preventDefault();
        const submit = form.querySelector('button[type="submit"]');
        if (submit instanceof HTMLButtonElement) {
            submit.disabled = true;
        }
        try {
            const response = await fetch(form.action, {
                body: new FormData(form, event.submitter),
                credentials: 'same-origin',
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                method: 'POST',
            });
            if (response.ok) {
                await load();
                return;
            }
            const parsed = new DOMParser().parseFromString(await response.text(), 'text/html');
            const errors = parsed.querySelector('.news-comment-errors, [role="alert"]');
            if (errors instanceof HTMLElement) {
                form.before(errors);
            }
        } catch {
            form.submit();
        } finally {
            if (submit instanceof HTMLButtonElement) {
                submit.disabled = false;
            }
        }
    });
});
