'use strict';

document.querySelectorAll('[data-news-type]').forEach((select) => {
    if (!(select instanceof HTMLSelectElement)) {
        return;
    }

    const form = select.closest('form');
    const video = form?.querySelector('[data-news-video]');
    const images = form?.querySelector('[data-news-images]');
    const videoInput = video?.querySelector('input');
    const imageInput = images?.querySelector('[data-news-image-input]');
    const preview = images?.querySelector('[data-news-image-preview]');

    const update = () => {
        const type = select.value;
        if (video instanceof HTMLElement) {
            video.hidden = type !== '2';
        }
        if (videoInput instanceof HTMLInputElement) {
            videoInput.disabled = type !== '2';
        }
        if (images instanceof HTMLElement) {
            images.hidden = type !== '1';
        }
        if (imageInput instanceof HTMLInputElement) {
            imageInput.disabled = type !== '1';
        }
    };

    select.addEventListener('change', update);
    imageInput?.addEventListener('change', () => {
        if (!(imageInput instanceof HTMLInputElement) || !(preview instanceof HTMLElement)) {
            return;
        }
        preview.replaceChildren();
        for (const file of Array.from(imageInput.files || []).slice(0, 4)) {
            if (!['image/jpeg', 'image/png', 'image/gif', 'image/webp'].includes(file.type)) {
                continue;
            }
            const image = document.createElement('img');
            const objectUrl = URL.createObjectURL(file);
            image.src = objectUrl;
            image.alt = file.name;
            image.decoding = 'async';
            image.addEventListener('load', () => URL.revokeObjectURL(objectUrl), {once: true});
            preview.append(image);
        }
    });
    update();
});
