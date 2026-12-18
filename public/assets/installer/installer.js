(() => {
    'use strict';

    const shellSelector = '[data-installer-shell]';
    const storageKey = 'fusiongen:installer:input';
    const passwordStorageKey = 'fusiongen:installer:password-input';
    let activeRequest = null;
    let schemaRequest = null;

    const body = () => document.body;

    const readStoredInput = () => {
        try {
            const parsed = JSON.parse(window.localStorage.getItem(storageKey) ?? '{}');

            return typeof parsed === 'object' && parsed !== null ? parsed : {};
        } catch (error) {
            return {};
        }
    };

    const writeStoredInput = (data) => {
        try {
            window.localStorage.setItem(storageKey, JSON.stringify(data));
        } catch (error) {
            // Storage may be unavailable (private browsing, quota, disabled). Persistence is a convenience, not a requirement.
        }
    };

    const clearStoredInput = () => {
        try {
            window.localStorage.removeItem(storageKey);
            window.sessionStorage.removeItem(passwordStorageKey);
        } catch (error) {
            // See readStoredInput/writeStoredInput.
        }
    };

    const readStoredPasswords = () => {
        try {
            const parsed = JSON.parse(window.sessionStorage.getItem(passwordStorageKey) ?? '{}');

            return typeof parsed === 'object' && parsed !== null ? parsed : {};
        } catch (error) {
            return {};
        }
    };

    const writeStoredPasswords = (data) => {
        try {
            window.sessionStorage.setItem(passwordStorageKey, JSON.stringify(data));
        } catch (error) {
            // Session storage may be unavailable. Password persistence remains optional.
        }
    };

    const clearStoredPasswords = (formKey) => {
        const stored = readStoredPasswords();
        delete stored[formKey];
        writeStoredPasswords(stored);
    };

    const formStorageKey = (form) => {
        const path = new URL(form.action, window.location.href).pathname;
        const mode = form.dataset.installerMode;

        return mode === 'fresh' || mode === 'upgrade' ? path + ':' + mode : path;
    };

    // Read a literal v2 assignment, never execute PHP or copy any other settings.
    const legacyAccountExpansion = (source) => {
        const tokens = (source.match(/\/\/[^\r\n]*|#[^\r\n]*|\/\*[\s\S]*?(?:\*\/|$)|'(?:\\[\s\S]|[^'\\])*'|"(?:\\[\s\S]|[^"\\])*"|\$[A-Za-z_]\w*|\d+|\S/g) ?? [])
            .filter(token => !/^(?:\/\/|#|\/\*)/.test(token));
        let expansion = null;
        for (let i = 0; i + 5 < tokens.length; ++i) {
            if (tokens[i] !== '$config' || tokens[i + 1] !== '['
                || !/^(?:'max_expansion'|"max_expansion")$/.test(tokens[i + 2])
                || tokens[i + 3] !== ']' || tokens[i + 4] !== '=') {
                continue;
            }
            const value = tokens[i + 5].match(/^(?:(['"])(0|[1-9]|1[01])\1|(0|[1-9]|1[01]))$/);
            if (!value || tokens[i + 6] !== ';') {
                return null;
            }
            const candidate = value[2] ?? value[3];
            if (expansion !== null && expansion !== candidate) {
                return null;
            }
            expansion = candidate;
        }

        return expansion;
    };

    const readLegacyExpansion = async (input) => {
        const reader = input.closest('[data-legacy-expansion-reader]');
        const status = reader?.querySelector('[data-legacy-expansion-status]');
        const select = document.querySelector('#account-max-expansion');
        const file = input.files?.[0];
        if (!(reader instanceof HTMLElement) || !(status instanceof HTMLElement)
            || !(select instanceof HTMLSelectElement) || !file) {
            return;
        }

        status.textContent = '';
        const previous = select.value;
        let value = null;
        try {
            if (file.size <= 256 * 1024) {
                value = legacyAccountExpansion(await file.text());
            }
        } catch {
            // A missing/unreadable config never blocks manual selection.
        }
        if (!input.isConnected || input.files?.[0] !== file) {
            return;
        }
        input.value = '';
        if (select.value !== previous) {
            return;
        }
        if (value === null || !Array.from(select.options).some(option => option.value === value)) {
            status.textContent = reader.dataset.readError ?? '';
            return;
        }

        select.value = value;
        select.dispatchEvent(new Event('change', {bubbles: true}));
        status.textContent = reader.dataset.readSuccess ?? '';
    };

    const isPersistableField = (field) => {
        if (!(field instanceof HTMLInputElement) && !(field instanceof HTMLSelectElement) && !(field instanceof HTMLTextAreaElement)) {
            return false;
        }

        return field.name !== '' && !(field instanceof HTMLInputElement && (field.type === 'password' || field.type === 'hidden'));
    };

    const storeFormValues = (form) => {
        if (!(form instanceof HTMLFormElement) || !form.matches('[data-installer-form]')) {
            return;
        }

        const values = {};
        const passwords = {};
        form.querySelectorAll('input, select, textarea').forEach((field) => {
            if (field instanceof HTMLInputElement && field.type === 'password' && field.name !== '') {
                passwords[field.name] = field.value;

                return;
            }
            if (!isPersistableField(field)) {
                return;
            }
            values[field.name] = field instanceof HTMLInputElement && field.type === 'checkbox'
                ? (field.checked ? field.value : '')
                : field.value;
        });

        const stored = readStoredInput();
        stored[formStorageKey(form)] = values;
        writeStoredInput(stored);

        const storedPasswords = readStoredPasswords();
        storedPasswords[formStorageKey(form)] = passwords;
        writeStoredPasswords(storedPasswords);
    };

    const restoreFormValues = (form) => {
        if (!(form instanceof HTMLFormElement) || !form.matches('[data-installer-form]')) {
            return;
        }

        const values = readStoredInput()[formStorageKey(form)];
        const passwords = readStoredPasswords()[formStorageKey(form)];

        form.querySelectorAll('input, select, textarea').forEach((field) => {
            if (
                field instanceof HTMLInputElement
                && field.type === 'password'
                && typeof passwords === 'object'
                && passwords !== null
                && Object.prototype.hasOwnProperty.call(passwords, field.name)
            ) {
                field.value = passwords[field.name];

                return;
            }
            if (typeof values !== 'object' || values === null) {
                return;
            }
            if (!isPersistableField(field) || !Object.prototype.hasOwnProperty.call(values, field.name)) {
                return;
            }

            if (field instanceof HTMLInputElement && field.type === 'checkbox') {
                field.checked = values[field.name] !== '';

                return;
            }

            field.value = values[field.name];
        });
    };

    const restoreAllForms = () => {
        document.querySelectorAll('[data-installer-form]').forEach(restoreFormValues);
    };

    const passwordValues = (form) => {
        const values = new Map();
        form.querySelectorAll('input[type="password"][name]').forEach((field) => {
            if (field instanceof HTMLInputElement) {
                values.set(field.name, field.value);
            }
        });

        return values;
    };

    const restorePasswordValues = (values) => {
        if (!(values instanceof Map) || values.size === 0) {
            return;
        }

        document.querySelectorAll('[data-installer-form] input[type="password"][name]').forEach((field) => {
            if (field instanceof HTMLInputElement && values.has(field.name)) {
                field.value = values.get(field.name);
            }
        });
    };

    const feedback = () => document.querySelector('[data-ajax-feedback]');

    const hideFeedback = () => {
        const element = feedback();
        if (element === null) {
            return;
        }

        element.textContent = '';
        element.classList.add('d-none');
    };

    const showFeedback = (status = null) => {
        const element = feedback();
        if (element === null) {
            return;
        }

        const code = Number.isInteger(status) && status >= 100 ? ` (HTTP ${status})` : '';
        element.textContent = (body().dataset.ajaxError ?? '') + code;
        element.classList.remove('d-none');
        element.focus();
    };

    const setButtonLoading = (button, loading) => {
        if (!(button instanceof HTMLButtonElement)) {
            return;
        }

        const label = button.querySelector('[data-button-label]');
        const spinner = button.querySelector('[data-button-spinner]');

        if (loading) {
            if (label !== null) {
                label.dataset.originalLabel = label.textContent ?? '';
                label.textContent = body().dataset.workingLabel ?? '';
            }
            spinner?.classList.remove('d-none');
            button.disabled = true;

            return;
        }

        if (label !== null && label.dataset.originalLabel !== undefined) {
            label.textContent = label.dataset.originalLabel;
            delete label.dataset.originalLabel;
        }
        spinner?.classList.add('d-none');
        button.disabled = false;
    };

    const updatePage = (html, responseUrl, pushHistory) => {
        const parser = new DOMParser();
        const nextDocument = parser.parseFromString(html, 'text/html');
        const nextShell = nextDocument.querySelector(shellSelector);

        if (nextShell === null) {
            return false;
        }

        const currentShell = document.querySelector(shellSelector);
        if (currentShell === null) {
            window.location.assign(responseUrl);

            return true;
        }

        currentShell.replaceWith(document.importNode(nextShell, true));
        document.title = nextDocument.title;
        document.documentElement.lang = nextDocument.documentElement.lang;
        restoreAllForms();

        if (nextDocument.body !== null) {
            body().dataset.ajaxError = nextDocument.body.dataset.ajaxError ?? '';
            body().dataset.workingLabel = nextDocument.body.dataset.workingLabel ?? '';
        }

        const destination = new URL(responseUrl, window.location.href);
        if (pushHistory && destination.href !== window.location.href) {
            window.history.pushState({}, '', destination.href);
        }

        const alert = document.querySelector('[data-installer-alert]');
        const focusTarget = alert ?? document.querySelector('#installer-content h1');
        if (focusTarget instanceof HTMLElement) {
            focusTarget.focus({preventScroll: true});
        }

        window.scrollTo({top: 0, behavior: 'smooth'});

        return true;
    };

    const requestPage = async (url, options = {}, pushHistory = true, passwords = null, passwordFormKey = null) => {
        const destination = new URL(url, window.location.href);
        if (destination.origin !== window.location.origin) {
            window.location.assign(destination.href);

            return;
        }

        activeRequest?.abort();
        const requestController = new AbortController();
        activeRequest = requestController;
        hideFeedback();
        body().setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(destination.href, {
                ...options,
                credentials: 'same-origin',
                redirect: 'follow',
                signal: requestController.signal,
                headers: {
                    Accept: 'text/html',
                    'X-Requested-With': 'XMLHttpRequest',
                    ...(options.headers ?? {}),
                },
            });
            if (activeRequest !== requestController) return;
            if (!response.headers.get('content-type')?.includes('text/html')) {
                showFeedback(response.status);
                return;
            }
            const html = await response.text();
            if (activeRequest !== requestController) return;
            const updated = updatePage(html, response.url, pushHistory);

            if (updated && !response.redirected && !response.ok) {
                restorePasswordValues(passwords);
            }
            if (updated && response.ok && typeof passwordFormKey === 'string') {
                clearStoredPasswords(passwordFormKey);
            }

            if (!updated) {
                if (response.ok && response.redirected) {
                    // Leaving the installer shell entirely only happens once the final step redirects to the live site.
                    clearStoredInput();
                    window.location.assign(response.url);

                    return;
                }

                // Keep the form and its input intact. Never inject an exception page,
                // proxy response or raw PHP diagnostic into the installer document.
                showFeedback(response.status);
            }
        } catch (error) {
            if (activeRequest === requestController && !requestController.signal.aborted) {
                showFeedback();
            }
        } finally {
            if (activeRequest === requestController) {
                body().removeAttribute('aria-busy');
                activeRequest = null;
            }
        }
    };

    const setSchemaLoading = (button, loading) => {
        if (!(button instanceof HTMLButtonElement)) {
            return;
        }

        const spinner = button.querySelector('[data-auth-schema-spinner]');
        spinner?.classList.toggle('d-none', !loading);
        button.disabled = loading;
    };

    const renderSchemaCandidates = (root, payload, failed = false) => {
        const result = root.querySelector('[data-auth-schema-result]');
        if (!(result instanceof HTMLElement)) {
            return;
        }

        result.replaceChildren();
        result.classList.remove('d-none', 'alert-success', 'alert-warning', 'alert-danger');
        result.classList.add(failed ? 'alert-danger' : 'alert-warning');

        const message = document.createElement('p');
        message.className = 'mb-0';
        message.textContent = typeof payload.message === 'string'
            ? payload.message
            : (root.dataset.error ?? '');
        result.append(message);

        const candidates = Array.isArray(payload.candidates) ? payload.candidates : [];
        if (!failed && candidates.some((candidate) => candidate?.compatible === true)) {
            result.classList.replace('alert-warning', 'alert-success');
        }
        if (candidates.length > 0) {
            const list = document.createElement('div');
            list.className = 'installer-schema-candidates';
            candidates.forEach((candidate) => {
                if (
                    typeof candidate !== 'object'
                    || candidate === null
                    || typeof candidate.slug !== 'string'
                    || typeof candidate.label !== 'string'
                ) {
                    return;
                }

                const item = document.createElement(candidate.compatible === true ? 'button' : 'span');
                item.className = 'installer-schema-candidate';
                item.title = typeof candidate.detail === 'string' ? candidate.detail : '';
                if (item instanceof HTMLButtonElement) {
                    item.type = 'button';
                    item.dataset.emulatorSuggestion = candidate.slug;
                    const selected = root
                        .closest('[data-installer-form]')
                        ?.querySelector('#realm-emulator');
                    item.setAttribute(
                        'aria-pressed',
                        selected instanceof HTMLSelectElement && selected.value === candidate.slug
                            ? 'true'
                            : 'false',
                    );
                }

                const label = document.createElement('span');
                label.textContent = candidate.label;
                item.append(label);

                if (Number.isInteger(candidate.coverage)) {
                    const coverage = document.createElement('small');
                    coverage.textContent = `${candidate.coverage}%`;
                    item.append(coverage);
                }
                list.append(item);
            });
            result.append(list);
        }

        result.focus({preventScroll: true});
    };

    const detectAuthenticationSchema = async (button) => {
        const root = button.closest('[data-auth-schema-assistant]');
        const form = button.closest('[data-installer-form]');
        const csrf = form?.querySelector('[data-installer-csrf]');
        if (
            !(root instanceof HTMLElement)
            || !(form instanceof HTMLFormElement)
            || !(csrf instanceof HTMLInputElement)
            || typeof root.dataset.detectionUrl !== 'string'
        ) {
            return;
        }

        const destination = new URL(root.dataset.detectionUrl, window.location.href);
        if (destination.origin !== window.location.origin) {
            renderSchemaCandidates(root, {message: root.dataset.error, candidates: []}, true);

            return;
        }

        schemaRequest?.abort();
        const requestController = new AbortController();
        schemaRequest = requestController;
        setSchemaLoading(button, true);

        try {
            const data = new FormData();
            data.set(csrf.name, csrf.value);
            const response = await fetch(destination.href, {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
                redirect: 'error',
                signal: requestController.signal,
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const payload = await response.json();
            if (typeof payload.csrfHash === 'string' && payload.csrfHash !== '') {
                csrf.value = payload.csrfHash;
            }
            renderSchemaCandidates(root, payload, !response.ok || payload.status !== 'success');
        } catch (error) {
            if (!(error instanceof DOMException && error.name === 'AbortError')) {
                renderSchemaCandidates(root, {message: root.dataset.error, candidates: []}, true);
            }
        } finally {
            if (schemaRequest === requestController) {
                schemaRequest = null;
                setSchemaLoading(button, false);
            }
        }
    };

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (form instanceof HTMLFormElement && form.matches('[data-language-form]')) {
            event.preventDefault();
            const data = new FormData(form);
            const locale = data.get('lang');
            const destination = new URL(form.action, window.location.href);
            if (typeof locale === 'string') {
                destination.searchParams.set('lang', locale);
            }
            requestPage(destination.href);

            return;
        }

        if (!(form instanceof HTMLFormElement) || !form.matches('[data-installer-form]')) {
            return;
        }

        event.preventDefault();
        form.classList.add('was-validated');
        if (!form.checkValidity()) {
            form.reportValidity();

            return;
        }

        const submitter = event.submitter instanceof HTMLButtonElement
            ? event.submitter
            : form.querySelector('button[type="submit"]');
        const formData = new FormData(form);
        const passwords = passwordValues(form);
        const passwordFormKey = formStorageKey(form);
        if (event.submitter?.name) {
            formData.set(event.submitter.name, event.submitter.value);
        }

        setButtonLoading(submitter, true);
        requestPage(form.action, {
            method: form.method.toUpperCase(),
            body: formData,
        }, true, passwords, passwordFormKey).finally(() => setButtonLoading(submitter, false));
    });

    document.addEventListener('click', (event) => {
        if (
            event.defaultPrevented
            || event.button !== 0
            || event.metaKey
            || event.ctrlKey
            || event.shiftKey
            || event.altKey
        ) {
            return;
        }

        const target = event.target;
        const detector = target instanceof Element
            ? target.closest('[data-auth-schema-detect]')
            : null;
        if (detector instanceof HTMLButtonElement) {
            event.preventDefault();
            detectAuthenticationSchema(detector);

            return;
        }

        const suggestion = target instanceof Element
            ? target.closest('[data-emulator-suggestion]')
            : null;
        if (suggestion instanceof HTMLButtonElement) {
            event.preventDefault();
            const select = document.querySelector('#realm-emulator');
            if (select instanceof HTMLSelectElement) {
                select.value = suggestion.dataset.emulatorSuggestion ?? '';
                select.dispatchEvent(new Event('change', {bubbles: true}));
                suggestion.parentElement?.querySelectorAll('[data-emulator-suggestion]').forEach((candidate) => {
                    candidate.setAttribute('aria-pressed', candidate === suggestion ? 'true' : 'false');
                });
                select.focus();
            }

            return;
        }

        const link = target instanceof Element
            ? target.closest('a[data-installer-link]')
            : null;
        if (!(link instanceof HTMLAnchorElement)) {
            return;
        }

        event.preventDefault();
        requestPage(link.href);
    });

    document.addEventListener('change', (event) => {
        const select = event.target;
        if (!(select instanceof HTMLSelectElement) || !select.matches('[data-language-select]')) {
            return;
        }

        select.form?.requestSubmit();
    });

    window.addEventListener('popstate', () => {
        requestPage(window.location.href, {method: 'GET'}, false);
    });

    document.addEventListener('input', (event) => {
        const field = event.target;
        const form = field instanceof Element ? field.closest('[data-installer-form]') : null;
        if (form instanceof HTMLFormElement) {
            storeFormValues(form);
        }
    });

    document.addEventListener('change', (event) => {
        const field = event.target;
        if (field instanceof HTMLInputElement && field.matches('[data-legacy-expansion-file]')) {
            void readLegacyExpansion(field);
            return;
        }
        const form = field instanceof Element ? field.closest('[data-installer-form]') : null;
        if (form instanceof HTMLFormElement) {
            storeFormValues(form);
        }
    });

    restoreAllForms();
})();
