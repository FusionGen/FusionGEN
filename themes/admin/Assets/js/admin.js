'use strict';

window.FusionGenAdmin = window.FusionGenAdmin || {};
window.FusionGenAdmin.alert = async (type, message, title = '') => {
    if (typeof window.Swal?.fire !== 'function') {
        window.alert(message);

        return;
    }

    await window.Swal.fire({
        title,
        text: message,
        icon: type,
        buttonsStyling: false,
        customClass: {
            popup: 'fusiongen-swal',
            confirmButton: 'btn btn-primary fusiongen-swal__confirm',
        },
    });
};
window.FusionGenAdmin.confirmAction = async (form, action = '') => {
    if (!(form instanceof HTMLFormElement) || typeof window.Swal?.fire !== 'function') {
        return false;
    }

    const body = document.body;
    const result = await window.Swal.fire({
        title: form.dataset.confirmTitle || body.dataset.actionConfirmTitle || '',
        text: form.dataset.confirmText || form.dataset.confirm || body.dataset.actionConfirmText || '',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: form.dataset.confirmButton || body.dataset.actionConfirmButton || '',
        cancelButtonText: form.dataset.cancelButton || body.dataset.actionCancelButton || '',
        buttonsStyling: false,
        customClass: {
            popup: 'fusiongen-swal',
            actions: 'fusiongen-swal__actions',
            confirmButton: action === 'delete'
                ? 'btn btn-danger fusiongen-swal__confirm'
                : 'btn btn-primary fusiongen-swal__confirm',
            cancelButton: 'btn btn-secondary fusiongen-swal__cancel',
        },
        focusCancel: true,
        reverseButtons: true,
    });

    return result.isConfirmed === true;
};

window.FusionGenAdmin.updateCsrf = (name, hash) => {
    if (typeof name !== 'string' || typeof hash !== 'string' || name === '' || hash === '') {
        return;
    }
    document.body.dataset.csrfName = name;
    document.body.dataset.csrfHash = hash;
    document.querySelectorAll('input[type="hidden"]').forEach((input) => {
        if (input instanceof HTMLInputElement && input.name === name) {
            input.value = hash;
        }
    });
};

window.FusionGenAdmin.navigate = async (value, historyMode = 'replace') => {
    const url = new URL(value, window.location.href);
    if (url.origin !== window.location.origin) {
        throw new Error(document.body.dataset.actionFailed || '');
    }
    const response = await window.fetch(url.href, {
        credentials: 'same-origin',
        headers: {
            Accept: 'text/html',
            'X-Requested-With': 'XMLHttpRequest',
        },
    });
    if (!response.ok) {
        throw new Error(document.body.dataset.actionFailed || '');
    }
    const page = new window.DOMParser().parseFromString(await response.text(), 'text/html');
    const currentWorkspace = document.querySelector('.admin-workspace');
    const nextWorkspace = page.querySelector('.admin-workspace');
    if (!(currentWorkspace instanceof HTMLElement) || !(nextWorkspace instanceof HTMLElement)) {
        throw new Error(document.body.dataset.actionFailed || '');
    }
    nextWorkspace.querySelectorAll('.admin-status').forEach((notice) => notice.remove());
    currentWorkspace.replaceWith(document.importNode(nextWorkspace, true));
    document.title = page.title;
    const nextBody = page.body;
    window.FusionGenAdmin.updateCsrf(
        nextBody?.dataset.csrfName || '',
        nextBody?.dataset.csrfHash || '',
    );
    if (historyMode === 'push') {
        window.history.pushState(null, '', response.url);
    } else {
        window.history.replaceState(null, '', response.url);
    }
    document.dispatchEvent(new CustomEvent('fusiongen:admin-content-updated'));

    return page;
};

window.FusionGenAdmin.responseMessage = (page, selector, fallback = '') => {
    if (!(page instanceof Document)) {
        return fallback;
    }
    const node = page.querySelector(selector);

    return node instanceof HTMLElement && node.textContent.trim() !== ''
        ? node.textContent.trim()
        : fallback;
};

document.addEventListener('DOMContentLoaded', () => {
    const body = document.body;
    const root = document.documentElement;
    const toggle = document.querySelector('.admin-menu-toggle');
    const collapse = document.querySelector('.admin-sidebar-collapse');
    const navigation = document.querySelector('#sidebar-left');
    const mobile = window.matchMedia('(max-width: 767px)');

    const storage = {
        get(key) {
            try {
                return window.localStorage.getItem(key);
            } catch (error) {
                return null;
            }
        },
        set(key, value) {
            try {
                window.localStorage.setItem(key, value);
            } catch (error) {
                // The interface remains fully usable when storage is unavailable.
            }
        },
    };

    if (toggle instanceof HTMLButtonElement && navigation instanceof HTMLElement) {
        const label = toggle.querySelector('.admin-menu-label');
        const closeMobileNavigation = () => {
            body.classList.remove('admin-navigation-open');
            root.classList.remove('sidebar-left-opened');
            toggle.setAttribute('aria-expanded', 'false');
            toggle.setAttribute('aria-label', toggle.dataset.openLabel || '');
            if (label instanceof HTMLElement) {
                label.textContent = toggle.dataset.openLabel || '';
            }
        };

        toggle.addEventListener('click', () => {
            const open = !root.classList.contains('sidebar-left-opened');
            body.classList.toggle('admin-navigation-open', open);
            root.classList.toggle('sidebar-left-opened', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open
                ? (toggle.dataset.closeLabel || '')
                : (toggle.dataset.openLabel || ''));
            if (label instanceof HTMLElement) {
                label.textContent = open
                    ? (toggle.dataset.closeLabel || '')
                    : (toggle.dataset.openLabel || '');
            }
        });
        navigation.querySelectorAll('a:not([data-admin-nav-toggle])').forEach((link) => {
            link.addEventListener('click', closeMobileNavigation);
        });

        const handleBreakpoint = (event) => {
            if (!event.matches) {
                closeMobileNavigation();
            }
        };
        if (typeof mobile.addEventListener === 'function') {
            mobile.addEventListener('change', handleBreakpoint);
        } else {
            mobile.addListener(handleBreakpoint);
        }

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closeMobileNavigation();
            }
        });
    }

    if (collapse instanceof HTMLButtonElement && navigation instanceof HTMLElement) {
        const accessibleLabel = collapse.querySelector('.sr-only');
        let preferredCollapsed = storage.get('fusiongen-admin-sidebar-collapsed') === 'yes';
        const applyCollapsedState = (collapsed) => {
            root.classList.toggle('sidebar-left-collapsed', collapsed);
            collapse.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            if (accessibleLabel instanceof HTMLElement) {
                accessibleLabel.textContent = collapsed
                    ? (collapse.dataset.openLabel || '')
                    : (collapse.dataset.closeLabel || '');
            }
        };

        const applyPreferredState = () => {
            applyCollapsedState(!mobile.matches && preferredCollapsed);
        };

        applyPreferredState();
        collapse.addEventListener('click', () => {
            preferredCollapsed = !root.classList.contains('sidebar-left-collapsed');
            applyCollapsedState(preferredCollapsed);
            storage.set(
                'fusiongen-admin-sidebar-collapsed',
                preferredCollapsed ? 'yes' : 'no',
            );
        });
        if (typeof mobile.addEventListener === 'function') {
            mobile.addEventListener('change', applyPreferredState);
        } else {
            mobile.addListener(applyPreferredState);
        }
    }

    const finder = document.querySelector('.acp-find input');
    if (finder && navigation) {
        const sections = navigation.querySelectorAll('ul.nav-main > li');
        const filterMenu = () => {
            const query = finder.value.trim().toLocaleLowerCase();
            const matches = (item) => item.textContent.toLocaleLowerCase().includes(query);
            sections.forEach((section) => {
                const heading = section.querySelector('a');
                const group = section.querySelector('.admin-section');
                const all = matches(heading);
                section.hidden = !all && !matches(section);
                if (group) {
                    const open = query ? !section.hidden : section.classList.contains('nav-expanded');
                    heading.setAttribute('aria-expanded', String(open));
                    group.hidden = !open;
                    for (const item of group.children) item.hidden = !all && !matches(item);
                }
            });
            const empty = navigation.querySelector('[data-nav-empty]');
            if (empty) empty.hidden = Array.from(sections).some(section => !section.hidden);
            navigation.querySelector('.nano-content').scrollTop = 0;
        };
        const revealResults = () => {
            if (mobile.matches && !root.classList.contains('sidebar-left-opened')) {
                toggle?.click();
            } else if (!mobile.matches && root.classList.contains('sidebar-left-collapsed')) {
                collapse?.click();
            }
        };
        finder.addEventListener('focus', () => {
            if (finder.value.trim()) revealResults();
        });
        finder.addEventListener('input', () => {
            if (finder.value.trim()) revealResults();
            filterMenu();
        });
        document.addEventListener('keydown', (event) => {
            if (!event.defaultPrevented && (event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
                event.preventDefault();
                revealResults();
                finder.focus();
                finder.select();
            }
            if (event.target !== finder) return;
            if (event.key === 'Escape') {
                finder.value = '';
                filterMenu();
                finder.blur();
                if (mobile.matches && root.classList.contains('sidebar-left-opened')) toggle?.click();
            } else if (event.key === 'Enter' || event.key === 'ArrowDown') {
                const link = Array.from(navigation.querySelectorAll('a[href]:not([data-admin-nav-toggle])'))
                    .find((element) => !element.closest('[hidden]'));
                if (link) {
                    event.preventDefault();
                    if (event.key === 'Enter') link.click();
                    else link.focus();
                }
            }
        });
    }

    document.querySelectorAll('[data-admin-nav-toggle]').forEach((sectionToggle) => {
        if (!(sectionToggle instanceof HTMLAnchorElement)) {
            return;
        }
        const section = sectionToggle.closest('.admin-nav-section');
        const sectionId = sectionToggle.getAttribute('aria-controls');
        const children = sectionId === null ? null : document.getElementById(sectionId);
        if (!(section instanceof HTMLElement) || !(children instanceof HTMLElement)) {
            return;
        }

        sectionToggle.addEventListener('click', (event) => {
            event.preventDefault();
            if (!mobile.matches && root.classList.contains('sidebar-left-collapsed')) collapse?.click();
            const open = sectionToggle.getAttribute('aria-expanded') !== 'true';
            section.classList.toggle('nav-expanded', open);
            sectionToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            children.hidden = !open;
        });
    });

    const accountToggle = document.querySelector('[data-admin-account-toggle]');
    const accountMenu = document.querySelector('#admin-user-menu');
    if (accountToggle instanceof HTMLButtonElement && accountMenu instanceof HTMLElement) {
        const setAccountMenu = (open) => {
            accountToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            accountToggle.classList.toggle('show', open);
            accountMenu.hidden = !open;
            accountMenu.classList.toggle('show', open);
        };

        accountToggle.addEventListener('click', () => {
            setAccountMenu(accountToggle.getAttribute('aria-expanded') !== 'true');
        });
        document.addEventListener('click', (event) => {
            if (event.target instanceof Node && !accountToggle.parentElement?.contains(event.target)) {
                setAccountMenu(false);
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                setAccountMenu(false);
                accountToggle.focus();
            }
        });
    }

    const sidebarContent = navigation?.querySelector('.nano-content');
    if (sidebarContent instanceof HTMLElement) {
        const previousPosition = Number.parseInt(
            storage.get('fusiongen-admin-sidebar-scroll') || '',
            10,
        );
        if (Number.isSafeInteger(previousPosition) && previousPosition >= 0) {
            sidebarContent.scrollTop = previousPosition;
        }

        let scrollTimer = 0;
        sidebarContent.addEventListener('scroll', () => {
            window.clearTimeout(scrollTimer);
            scrollTimer = window.setTimeout(() => {
                storage.set(
                    'fusiongen-admin-sidebar-scroll',
                    String(sidebarContent.scrollTop),
                );
            }, 150);
        }, { passive: true });
    }

    document.querySelectorAll('[data-visitor-chart]').forEach((chart) => {
        const selector = chart.querySelector('[data-visitor-chart-selector]');
        if (!(selector instanceof HTMLSelectElement)) {
            return;
        }
        const showSelected = () => {
            chart.querySelectorAll('[data-visitor-chart-panel]').forEach((panel) => {
                if (panel instanceof HTMLElement) {
                    panel.hidden = panel.dataset.visitorChartPanel !== selector.value;
                }
            });
        };
        selector.addEventListener('change', showSelected);
        showSelected();
    });

    const confirmedActions = new Set([
        'clear',
        'close',
        'complete',
        'delete',
        'install',
        'purge',
        'refund',
        'reset',
        'restore',
        'unban',
    ]);
    document.querySelectorAll('input[type="checkbox"][name="confirm"]').forEach((confirmation) => {
        if (confirmation instanceof HTMLInputElement) {
            confirmation.type = 'hidden';
            confirmation.required = false;
        }
    });
    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }
        const confirmation = form.querySelector('input[name="confirm"]');
        if (
            !(confirmation instanceof HTMLInputElement)
            || !confirmedActions.has(confirmation.value)
            || form.dataset.actionConfirmed === 'yes'
            || form.dataset.confirmManaged === 'module'
        ) {
            return;
        }

        event.preventDefault();
        const submitter = event.submitter;
        if (await window.FusionGenAdmin.confirmAction(form, confirmation.value)) {
            form.dataset.actionConfirmed = 'yes';
            form.requestSubmit(submitter instanceof HTMLElement ? submitter : undefined);
        }
    });

    const managedFormSelector = [
        '[data-admin-update-check]',
        '[data-gm-ajax]',
        '[data-poll-admin-create]',
        '[data-spotlight-move]',
        '[data-store-ajax]',
    ].join(',');
    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (
            !(form instanceof HTMLFormElement)
            || form.method.toUpperCase() !== 'POST'
            || form.matches(managedFormSelector)
            || form.dataset.ajax === 'off'
        ) {
            return;
        }
        const confirmation = form.querySelector('input[name="confirm"]');
        if (
            confirmation instanceof HTMLInputElement
            && confirmedActions.has(confirmation.value)
            && form.dataset.actionConfirmed !== 'yes'
        ) {
            return;
        }
        // Named controls such as input[name="action"] can shadow form.action.
        const action = new URL(form.getAttribute('action') || window.location.href, window.location.href);
        if (action.origin !== window.location.origin) {
            return;
        }

        event.preventDefault();
        if (form.dataset.ajaxSubmitting === 'yes') {
            return;
        }
        form.dataset.ajaxSubmitting = 'yes';
        const submitter = event.submitter;
        if (submitter instanceof HTMLButtonElement || submitter instanceof HTMLInputElement) {
            submitter.disabled = true;
        }

        const loadingTitle = form.dataset.loadingTitle || '';
        if (loadingTitle !== '' && typeof window.Swal?.fire === 'function') {
            void window.Swal.fire({
                title: loadingTitle,
                text: form.dataset.loadingText || '',
                allowEscapeKey: false,
                allowOutsideClick: false,
                showConfirmButton: false,
                buttonsStyling: false,
                customClass: {
                    popup: 'fusiongen-swal',
                },
                didOpen: () => window.Swal.showLoading(),
            });
        }

        try {
            const payload = new FormData(form);
            if (
                (submitter instanceof HTMLButtonElement || submitter instanceof HTMLInputElement)
                && submitter.name !== ''
            ) {
                payload.append(submitter.name, submitter.value);
            }
            const response = await window.fetch(action.href, {
                method: 'POST',
                body: payload,
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json, text/html',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const csrf = response.headers.get('X-CSRF-Token');
            if (csrf) {
                window.FusionGenAdmin.updateCsrf(document.body.dataset.csrfName || '', csrf);
            }
            const contentType = response.headers.get('content-type') || '';
            if (contentType.includes('application/json')) {
                const payload = await response.json();
                window.FusionGenAdmin.updateCsrf(payload.csrfName, payload.csrfHash);
                const message = typeof payload.message === 'string'
                    ? payload.message
                    : (typeof payload.error === 'string' ? payload.error : '');
                if (!response.ok || (payload.ok !== true && payload.status !== 'success')) {
                    throw new Error(message || document.body.dataset.actionFailed || '');
                }
                if (typeof payload.redirect === 'string' && payload.redirect !== '') {
                    await window.FusionGenAdmin.navigate(payload.redirect);
                }
                await window.FusionGenAdmin.alert(
                    'success',
                    message || document.body.dataset.actionSucceeded || '',
                );

                return;
            }

            if (!contentType.includes('text/html')) {
                throw new Error(document.body.dataset.actionFailed || '');
            }
            const page = new window.DOMParser().parseFromString(await response.text(), 'text/html');
            const errorMessage = window.FusionGenAdmin.responseMessage(page, '.admin-alert[role="alert"]');
            if (!response.ok || errorMessage !== '') {
                window.FusionGenAdmin.updateCsrf(
                    page.body?.dataset.csrfName || '',
                    page.body?.dataset.csrfHash || '',
                );
                throw new Error(errorMessage || document.body.dataset.actionFailed || '');
            }
            const successMessage = window.FusionGenAdmin.responseMessage(
                page,
                '.admin-status',
                document.body.dataset.actionSucceeded || '',
            );
            if (form.dataset.ajaxRefresh !== 'none') {
                const currentWorkspace = document.querySelector('.admin-workspace');
                const nextWorkspace = page.querySelector('.admin-workspace');
                if (!(currentWorkspace instanceof HTMLElement) || !(nextWorkspace instanceof HTMLElement)) {
                    throw new Error(document.body.dataset.actionFailed || '');
                }
                nextWorkspace.querySelectorAll('.admin-status').forEach((notice) => notice.remove());
                currentWorkspace.replaceWith(document.importNode(nextWorkspace, true));
                document.title = page.title;
                window.history.replaceState(null, '', response.url);
                document.dispatchEvent(new CustomEvent('fusiongen:admin-content-updated'));
            }
            window.FusionGenAdmin.updateCsrf(
                page.body?.dataset.csrfName || '',
                page.body?.dataset.csrfHash || '',
            );
            await window.FusionGenAdmin.alert('success', successMessage);
        } catch (error) {
            await window.FusionGenAdmin.alert(
                'error',
                error instanceof Error && !(error instanceof SyntaxError) && !(error instanceof TypeError) && error.message !== ''
                    ? error.message
                    : (document.body.dataset.actionFailed || ''),
            );
        } finally {
            form.dataset.ajaxSubmitting = 'no';
            form.dataset.actionConfirmed = 'no';
            if (submitter instanceof HTMLButtonElement || submitter instanceof HTMLInputElement) {
                submitter.disabled = false;
            }
        }
    });

    document.addEventListener('invalid', (event) => {
        const field = event.target;
        if (!(field instanceof HTMLElement)) {
            return;
        }
        const pane = field.closest('[data-language-pane]');
        const tabs = pane?.closest('[data-language-tabs]');
        if (!(pane instanceof HTMLElement) || !(tabs instanceof HTMLElement) || !pane.id) {
            return;
        }
        const button = Array.from(tabs.querySelectorAll('[data-bs-toggle="tab"]'))
            .find((candidate) => (
                candidate instanceof HTMLElement
                && candidate.dataset.bsTarget === `#${pane.id}`
            ));
        if (button instanceof HTMLElement && typeof window.bootstrap?.Tab === 'function') {
            window.bootstrap.Tab.getOrCreateInstance(button).show();
        }
    }, true);

    const settingsTabs = document.querySelectorAll('[data-bs-toggle="tab"][data-bs-target^="#settings-"]');
    const activateSettingsTab = () => {
        const requested = window.location.hash;
        const tab = Array.from(settingsTabs).find((candidate) => (
            candidate instanceof HTMLElement
            && candidate.dataset.bsTarget === requested
        ));
        if (tab instanceof HTMLElement && typeof window.bootstrap?.Tab === 'function') {
            window.bootstrap.Tab.getOrCreateInstance(tab).show();
        }
    };
    settingsTabs.forEach((tab) => {
        tab.addEventListener('shown.bs.tab', () => {
            const target = tab instanceof HTMLElement ? tab.dataset.bsTarget : '';
            if (target) {
                window.history.replaceState(null, '', target);
            }
        });
    });
    activateSettingsTab();

    document.querySelectorAll('[data-menu-form]').forEach((form) => {
        if (!(form instanceof HTMLFormElement)) {
            return;
        }
        const kind = form.querySelector('[data-menu-kind]');
        const parent = form.querySelector('[data-menu-parent]');
        const side = form.querySelector('[data-menu-side]');
        const link = form.querySelector('[data-menu-link]');
        if (
            !(kind instanceof HTMLSelectElement)
            || !(parent instanceof HTMLSelectElement)
            || !(side instanceof HTMLSelectElement)
            || !(link instanceof HTMLInputElement)
        ) {
            return;
        }
        const synchronize = () => {
            if (kind.value === 'dropdown') {
                parent.value = '';
                parent.disabled = true;
                side.value = 'top';
                link.value = '#';
                link.readOnly = true;

                return;
            }
            parent.disabled = false;
            link.readOnly = false;
            const option = parent.selectedOptions.item(0);
            const parentSide = option instanceof HTMLOptionElement
                ? (option.dataset.menuSide || '')
                : '';
            if (parentSide !== '') {
                side.value = parentSide;
            }
        };
        kind.addEventListener('change', synchronize);
        parent.addEventListener('change', synchronize);
        synchronize();
    });

    document.querySelectorAll('[data-icon-picker]').forEach((picker) => {
        if (!(picker instanceof HTMLElement)) {
            return;
        }

        const input = picker.querySelector('[data-icon-input]');
        const display = picker.querySelector('[data-icon-display]');
        const preview = picker.querySelector('[data-icon-preview]');
        const panel = picker.querySelector('[data-icon-picker-panel]');
        const toggle = picker.querySelector('[data-icon-picker-toggle]');
        const close = picker.querySelector('[data-icon-picker-close]');
        const search = picker.querySelector('[data-icon-search]');
        const optionsHost = picker.querySelector('[data-icon-picker-options]');
        let options = Array.from(picker.querySelectorAll('[data-icon-value]'));
        if (
            !(input instanceof HTMLInputElement)
            || !(display instanceof HTMLInputElement)
            || !(preview instanceof HTMLElement)
            || !(panel instanceof HTMLElement)
            || !(toggle instanceof HTMLButtonElement)
        ) {
            return;
        }

        const renderPreview = (icon) => {
            preview.replaceChildren();
            if (icon === '') {
                return;
            }
            const image = document.createElement('i');
            image.className = `fa fa-${icon}`;
            image.setAttribute('aria-hidden', 'true');
            preview.append(image);
        };
        const select = (option) => {
            if (!(option instanceof HTMLButtonElement)) {
                return;
            }
            const icon = option.dataset.iconValue || '';
            input.value = icon;
            display.value = icon;
            renderPreview(icon);
            options.forEach((item) => item.setAttribute(
                'aria-selected',
                item === option ? 'true' : 'false',
            ));
        };
        const bindOptions = () => {
            options = Array.from(picker.querySelectorAll('[data-icon-value]'));
            options.forEach((option) => {
                option.setAttribute(
                    'aria-selected',
                    option instanceof HTMLElement && option.dataset.iconValue === input.value
                        ? 'true'
                        : 'false',
                );
                option.addEventListener('click', () => select(option));
            });
        };
        const ensureOptions = () => {
            if (options.length > 0 || !(optionsHost instanceof HTMLElement)) {
                return;
            }
            const templateId = optionsHost.dataset.iconTemplateId || '';
            const template = document.getElementById(templateId);
            if (!(template instanceof HTMLTemplateElement)) {
                return;
            }
            optionsHost.append(template.content.cloneNode(true));
            bindOptions();
        };
        const setOpen = (open) => {
            panel.hidden = !open;
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open && search instanceof HTMLInputElement) {
                search.focus();
            }
        };

        bindOptions();
        toggle.addEventListener('click', () => {
            const open = panel.hidden;
            if (open) {
                ensureOptions();
            }
            setOpen(open);
        });
        if (close instanceof HTMLButtonElement) {
            close.addEventListener('click', () => {
                setOpen(false);
                toggle.focus();
            });
        }
        if (search instanceof HTMLInputElement) {
            search.addEventListener('input', () => {
                const query = search.value.trim().toLowerCase();
                options.forEach((option) => {
                    const label = option instanceof HTMLElement
                        ? option.dataset.iconLabel || ''
                        : '';
                    option.hidden = query !== '' && !label.toLowerCase().includes(query);
                });
            });
        }
        panel.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                setOpen(false);
                toggle.focus();
            }
        });
    });

    const accountSearch = document.querySelector('[data-admin-account-search]');
    const accountTable = document.querySelector('[data-admin-account-table]');
    if (accountSearch instanceof HTMLFormElement && accountTable instanceof HTMLElement) {
        const tableUrl = accountSearch.dataset.tableUrl || '';
        let accountRequest = null;
        const loadAccounts = async (pageUrl, updateHistory = false) => {
            accountRequest?.abort();
            const controller = new AbortController();
            accountRequest = controller;
            const url = new URL(pageUrl, window.location.href);
            const query = url.searchParams;
            const endpoint = new URL(tableUrl, window.location.href);
            endpoint.search = query.toString();
            accountTable.setAttribute('aria-busy', 'true');

            try {
                const response = await window.fetch(endpoint, {
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'text/html',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    signal: controller.signal,
                });
                if (accountRequest !== controller || controller.signal.aborted) return;
                if (!response.ok) throw new Error('account_table_failed');
                const contentType = response.headers.get('content-type') || '';
                if (contentType.includes('application/json')) {
                    const payload = await response.json();
                    if (typeof payload.redirect === 'string') {
                        window.location.assign(payload.redirect);
                        return;
                    }

                    throw new Error('Unexpected JSON response.');
                }
                if (!contentType.includes('text/html')) throw new Error('invalid_response');
                const markup = await response.text();
                if (accountRequest !== controller || controller.signal.aborted) return;
                const parsed = new window.DOMParser().parseFromString(markup, 'text/html');
                if (!parsed.querySelector('table.admin-table')) throw new Error('invalid_response');
                accountTable.replaceChildren(
                    ...Array.from(parsed.body.childNodes).map((node) => (
                        document.importNode(node, true)
                    )),
                );
                if (updateHistory) {
                    window.history.pushState(null, '', `${url.pathname}${url.search}`);
                }
                accountTable.querySelectorAll('[data-admin-account-pagination] a').forEach((link) => {
                    link.addEventListener('click', (event) => {
                        event.preventDefault();
                        loadAccounts(link.href, true);
                    });
                });
            } catch (error) {
                if (accountRequest !== controller || controller.signal.aborted) return;
                const paragraph = document.createElement('p');
                paragraph.className = 'alert alert-danger';
                paragraph.setAttribute('role', 'alert');
                paragraph.textContent = body.dataset.accountTableError || '';
                accountTable.replaceChildren(paragraph);
            } finally {
                if (accountRequest === controller) accountTable.setAttribute('aria-busy', 'false');
            }
        };

        accountSearch.addEventListener('submit', (event) => {
            event.preventDefault();
            const url = new URL(accountSearch.action, window.location.href);
            url.search = new URLSearchParams(new FormData(accountSearch)).toString();
            loadAccounts(url, true);
        });
        window.addEventListener('popstate', () => loadAccounts(window.location.href));
        loadAccounts(window.location.href);
    }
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
                // This background POST must not be replayed automatically.
                const notice = document.createElement('p');
                notice.className = 'alert alert-warning';
                notice.setAttribute('role', 'alert');
                notice.textContent = document.body.dataset.mailQueueError || document.body.dataset.actionFailed || '';
                const queueUrl = document.body.dataset.mailQueueAdminUrl;
                const queueLabel = document.body.dataset.mailQueueLinkLabel;
                if (queueUrl && queueLabel) {
                    try {
                        const destination = new URL(queueUrl, window.location.href);
                        if (destination.origin === window.location.origin) {
                            const link = document.createElement('a');
                            link.href = destination.href;
                            link.className = 'alert-link';
                            link.textContent = queueLabel;
                            notice.append(' ', link);
                        }
                    } catch {
                        // Keep the warning visible even if the optional link cannot be used.
                    }
                }
                (document.querySelector('.admin-workspace') || document.body).prepend(notice);
            });
    }, 250);
})();
