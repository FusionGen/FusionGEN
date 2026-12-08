'use strict';

document.querySelectorAll('[data-sidebox-countdown]').forEach((container) => {
    if (
        !(container instanceof HTMLElement)
        || container.dataset.countdownState !== 'active'
    ) {
        return;
    }

    const targetValue = container.dataset.targetTimestamp ?? '';
    const serverValue = container.dataset.serverTimestamp ?? '';
    if (!/^\d{1,10}$/.test(targetValue) || !/^\d{1,13}$/.test(serverValue)) {
        return;
    }

    const targetTimestamp = Number(targetValue) * 1000;
    const serverTimestamp = Number(serverValue);
    if (
        !Number.isSafeInteger(targetTimestamp)
        || !Number.isSafeInteger(serverTimestamp)
        || targetTimestamp <= 0
        || serverTimestamp <= 0
    ) {
        return;
    }

    const units = container.querySelector('[data-countdown-units]');
    const message = container.querySelector('[data-countdown-message]');
    if (!(units instanceof HTMLElement) || !(message instanceof HTMLElement)) {
        return;
    }

    const values = new Map();
    container.querySelectorAll('[data-countdown-value]').forEach((element) => {
        if (!(element instanceof HTMLElement)) {
            return;
        }

        const unit = element.dataset.countdownValue;
        if (['days', 'hours', 'minutes', 'seconds'].includes(unit ?? '')) {
            values.set(unit, element);
        }
    });
    if (!values.has('days') || !values.has('hours') || !values.has('minutes')) {
        return;
    }

    const showSeconds = container.dataset.showSeconds === '1';
    const startedAt = performance.now();
    const initialRemaining = Math.max(0, targetTimestamp - serverTimestamp);

    const label = (unit) => container.dataset[`${unit}Label`] ?? '';
    const write = (unit, value, padded = true) => {
        const element = values.get(unit);
        if (element instanceof HTMLElement) {
            element.textContent = padded ? String(value).padStart(2, '0') : String(value);
        }
    };
    const complete = () => {
        container.dataset.countdownState = 'complete';
        units.hidden = true;
        message.textContent = container.dataset.completedMessage ?? '';
    };
    const update = () => {
        if (!container.isConnected) {
            return;
        }

        const remainingMilliseconds = Math.max(
            0,
            initialRemaining - (performance.now() - startedAt),
        );
        const remainingSeconds = Math.ceil(remainingMilliseconds / 1000);
        if (remainingSeconds <= 0) {
            complete();

            return;
        }

        const days = Math.floor(remainingSeconds / 86_400);
        const hours = Math.floor((remainingSeconds % 86_400) / 3_600);
        const minutes = Math.floor((remainingSeconds % 3_600) / 60);
        const seconds = remainingSeconds % 60;
        write('days', days, false);
        write('hours', hours);
        write('minutes', minutes);
        if (showSeconds) {
            write('seconds', seconds);
        }
        units.setAttribute(
            'aria-label',
            [
                `${days} ${label('days')}`,
                `${hours} ${label('hours')}`,
                `${minutes} ${label('minutes')}`,
                showSeconds ? `${seconds} ${label('seconds')}` : '',
            ].filter(Boolean).join(', '),
        );

        const interval = showSeconds ? 1000 : 60_000;
        const untilNextValue = remainingMilliseconds % interval || interval;
        window.setTimeout(update, Math.min(remainingMilliseconds, untilNextValue) + 20);
    };

    update();
});
