'use strict';

(() => {
    const dialog = document.querySelector('[data-analytics-consent]');
    if (!(dialog instanceof HTMLElement)) {
        return;
    }

    const measurementId = dialog.dataset.measurementId || '';
    const cookieName = dialog.dataset.cookieName || '';
    const measurementPattern = /^G-[A-Z0-9]{6,20}$/;
    const cookiePattern = /^[a-z0-9_]{1,64}$/;
    if (!measurementPattern.test(measurementId) || !cookiePattern.test(cookieName)) {
        return;
    }

    const accepted = 'accepted';
    const declined = 'declined';
    let analyticsLoaded = false;

    const setConsent = (value) => {
        const secure = window.location.protocol === 'https:' ? '; Secure' : '';
        document.cookie = `${cookieName}=${value}; Path=/; Max-Age=15552000; SameSite=Lax${secure}`;
        dialog.dataset.consent = value;
        dialog.classList.add('is-hidden');
    };

    const loadAnalytics = () => {
        if (analyticsLoaded || document.querySelector('script[data-fusiongen-analytics]')) {
            return;
        }

        analyticsLoaded = true;
        window.dataLayer = window.dataLayer || [];
        window.gtag = function () {
            window.dataLayer.push(arguments);
        };
        window.gtag('js', new Date());
        window.gtag('config', measurementId, {
            allow_google_signals: false,
            allow_ad_personalization_signals: false,
        });

        const script = document.createElement('script');
        script.async = true;
        script.dataset.fusiongenAnalytics = 'true';
        script.src = `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(measurementId)}`;
        document.head.append(script);
    };

    const clearAnalyticsCookies = () => {
        for (const entry of document.cookie.split(';')) {
            const name = entry.split('=', 1)[0].trim();
            if (name === '_gid' || name === '_ga' || name.startsWith('_ga_')) {
                document.cookie = `${name}=; Path=/; Max-Age=0; SameSite=Lax`;
            }
        }
    };

    dialog.querySelector('[data-analytics-accept]')?.addEventListener('click', () => {
        setConsent(accepted);
        loadAnalytics();
    });
    dialog.querySelector('[data-analytics-decline]')?.addEventListener('click', () => {
        setConsent(declined);
        clearAnalyticsCookies();
    });
    document.querySelector('[data-analytics-preferences]')?.addEventListener('click', () => {
        dialog.classList.remove('is-hidden');
        dialog.querySelector('button')?.focus();
    });

    if (dialog.dataset.consent === accepted) {
        loadAnalytics();
    }
})();
