'use strict';

(() => {
    const list = document.getElementById('ucp-recovery-code-list');
    const copyButton = document.querySelector('[data-copy-recovery-codes]');
    const printButton = document.querySelector('[data-print-recovery-codes]');

    if (list instanceof HTMLElement && copyButton instanceof HTMLButtonElement) {
        copyButton.addEventListener('click', async () => {
            const codes = Array.from(list.querySelectorAll('code'))
                .map((code) => code.textContent?.trim() || '')
                .filter((code) => code !== '');
            if (codes.length === 0 || !navigator.clipboard) {
                return;
            }

            try {
                await navigator.clipboard.writeText(codes.join('\n'));
                copyButton.textContent = copyButton.dataset.copied || copyButton.textContent;
            } catch {
                // The visible list remains available for manual copying.
            }
        });
    }

    if (printButton instanceof HTMLButtonElement) {
        printButton.addEventListener('click', () => window.print());
    }
})();
