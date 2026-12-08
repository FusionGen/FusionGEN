(() => {
    'use strict';

    const form = document.querySelector('[data-teleport-admin-form]');
    if (form instanceof HTMLFormElement) {
        const type = form.querySelector('[data-price-type]');
        const price = form.querySelector('[data-price]');
        const realm = form.querySelector('[data-teleport-realm]');
        const mapPreset = form.querySelector('[data-teleport-map-preset]');
        const mapId = form.querySelector('[data-teleport-map-id]');
        const synchronizePrice = () => {
            if (!(type instanceof HTMLSelectElement) || !(price instanceof HTMLInputElement)) {
                return;
            }
            const free = type.value === 'free';
            if (free) {
                price.value = '0';
            }
            price.readOnly = free;
        };

        type?.addEventListener('change', synchronizePrice);
        synchronizePrice();

        const synchronizeMapPreset = () => {
            if (!(mapPreset instanceof HTMLSelectElement) || !(mapId instanceof HTMLInputElement)) {
                return;
            }
            const selected = Array.from(mapPreset.options).find(
                (option) => option.value === mapId.value && !option.disabled,
            );
            mapPreset.value = selected?.value ?? '';
        };

        const filterMapPresets = () => {
            if (!(realm instanceof HTMLSelectElement) || !(mapPreset instanceof HTMLSelectElement)) {
                return;
            }
            const expansion = Number.parseInt(
                realm.selectedOptions[0]?.dataset.expansion ?? '-1',
                10,
            );
            Array.from(mapPreset.options).forEach((option) => {
                if (option.value === '') {
                    option.disabled = false;
                    option.hidden = false;
                    return;
                }
                const minimum = Number.parseInt(option.dataset.minimumExpansion ?? '12', 10);
                const unavailable = !Number.isSafeInteger(expansion)
                    || !Number.isSafeInteger(minimum)
                    || minimum > expansion;
                option.disabled = unavailable;
                option.hidden = unavailable;
            });
            synchronizeMapPreset();
        };

        mapPreset?.addEventListener('change', () => {
            if (
                mapPreset instanceof HTMLSelectElement
                && mapId instanceof HTMLInputElement
                && /^\d{1,5}$/.test(mapPreset.value)
            ) {
                mapId.value = mapPreset.value;
            }
        });
        mapId?.addEventListener('input', synchronizeMapPreset);
        realm?.addEventListener('change', filterMapPresets);
        filterMapPresets();
    }
})();
