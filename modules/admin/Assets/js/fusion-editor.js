'use strict';

(() => {
    const editorTargets = 'textarea[data-fusion-editor]';
    const baseUrl = document.body.dataset.fusionEditorBaseUrl ?? '';
    const assetVersion = document.body.dataset.fusionEditorVersion ?? '';
    if (baseUrl === '' || typeof window.tinymce === 'undefined') {
        return;
    }

    const languageMap = {
        de: 'de',
        es: 'es',
        fr: 'fr-FR',
        ko: 'ko-KR',
        no: 'nb-NO',
        ro: 'ro',
        ru: 'ru',
        se: 'sv-SE',
        zh: 'zh-CN',
    };
    const requestedLocale = document.documentElement.lang.toLowerCase().split('-')[0];
    const editorLanguage = languageMap[requestedLocale] ?? '';

    const initialize = (textarea) => {
        if (
            !(textarea instanceof HTMLTextAreaElement)
            || textarea.dataset.fusionEditorReady === '1'
        ) {
            return;
        }

        textarea.dataset.fusionEditorReady = '1';
        const configuration = {
            target: textarea,
            base_url: baseUrl,
            suffix: '.min',
            cache_suffix: assetVersion === '' ? '' : `?v=${assetVersion}`,
            license_key: 'gpl',
            branding: false,
            promotion: false,
            menubar: false,
            statusbar: true,
            resize: true,
            min_height: 360,
            skin: 'oxide-dark',
            content_css: 'dark',
            browser_spellcheck: true,
            contextmenu: false,
            convert_urls: false,
            paste_data_images: false,
            plugins: [
                'autolink',
                'charmap',
                'code',
                'fullscreen',
                'link',
                'lists',
                'preview',
                'searchreplace',
                'table',
                'visualblocks',
                'wordcount',
            ].join(' '),
            toolbar: [
                'undo redo',
                'blocks',
                'bold italic underline',
                'bullist numlist blockquote',
                'link charmap hr',
                'table',
                'removeformat code preview fullscreen',
            ].join(' | '),
            block_formats: [
                'Paragraph=p',
                'Heading 2=h2',
                'Heading 3=h3',
                'Heading 4=h4',
                'Heading 5=h5',
                'Heading 6=h6',
                'Preformatted=pre',
            ].join('; '),
            valid_elements: [
                'a[href|target|title]',
                'abbr[title]',
                'blockquote',
                'br',
                'code',
                'div[class]',
                'em',
                'h1[class]',
                'h2[class]',
                'h3[class]',
                'h4[class]',
                'h5[class]',
                'h6[class]',
                'hr',
                'li[class]',
                'ol[class]',
                'p[class]',
                'pre[class]',
                'small[class]',
                'span[class]',
                'strong',
                'table[class]',
                'tbody[class]',
                'td[class|colspan|rowspan]',
                'tfoot[class]',
                'th[class|colspan|rowspan|scope]',
                'thead[class]',
                'tr[class]',
                'u',
                'ul[class]',
            ].join(','),
            link_target_list: false,
            link_title: false,
            table_style_by_css: false,
            setup: (editor) => {
                editor.on('change input undo redo', () => editor.save());
            },
        };
        if (editorLanguage !== '') {
            configuration.language = editorLanguage;
            configuration.language_url = `${baseUrl}/langs/${editorLanguage}.js`;
        }

        window.tinymce.init(configuration).catch(() => {
            textarea.dataset.fusionEditorReady = '0';
        });
    };

    const initializeVisible = (root = document) => {
        root.querySelectorAll(editorTargets).forEach((textarea) => {
            if (textarea.offsetParent !== null) {
                initialize(textarea);
            }
        });
    };

    initializeVisible();
    document.addEventListener('shown.bs.tab', (event) => {
        const selector = event.target instanceof HTMLElement
            ? event.target.getAttribute('data-bs-target')
            : null;
        if (selector === null) {
            return;
        }

        const pane = document.querySelector(selector);
        if (pane instanceof HTMLElement) {
            initializeVisible(pane);
        }
    });
    document.addEventListener(
        'submit',
        () => window.tinymce.triggerSave(),
        true,
    );
})();
