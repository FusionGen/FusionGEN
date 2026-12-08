'use strict';

(() => {
    const widgets = new WeakMap();
    const scriptUrl = document.currentScript?.src;
    let requestClient;
    const requests = () => {
        if (window.FusionFormRequest) return Promise.resolve(window.FusionFormRequest);
        if (!requestClient) {
            requestClient = new Promise((resolve, reject) => {
                const url = new URL('form-request.js', scriptUrl);
                url.search = new URL(scriptUrl).search;
                if (url.origin !== window.location.origin) {
                    reject(new Error('cross_origin_client'));
                    return;
                }
                const script = document.createElement('script');
                script.src = url.href;
                script.onload = () => window.FusionFormRequest
                    ? resolve(window.FusionFormRequest) : reject(new Error('client_unavailable'));
                script.onerror = () => reject(new Error('client_unavailable'));
                document.head.appendChild(script);
            }).catch(error => { requestClient = null; throw error; });
        }
        return requestClient;
    };

    class FusionCaptchaWidget {
        constructor(element) {
            this.element = element;
            this.form = element.closest('form');
            this.field = element.querySelector('[data-fusion-captcha-response]');
            this.status = element.querySelector('[data-fusion-captcha-status]');
            this.retry = element.querySelector('[data-fusion-captcha-retry]');
            this.worker = null;
            this.generation = 0;
            this.promise = null;
            this.working = false;
            this.expiresAt = 0;
            this.cancelWorker = null;
            this.retry?.addEventListener('click', () => this.reset());
        }

        setStatus(message, state) {
            if (this.status instanceof HTMLElement) {
                this.status.textContent = message;
            }
            this.element.dataset.state = state;
            if (this.retry instanceof HTMLButtonElement) {
                this.retry.hidden = state !== 'failed';
            }
        }

        async post(url, values) {
            if (!(this.form instanceof HTMLFormElement)) {
                throw new Error('form_missing');
            }
            const client = await requests();
            const response = await client.fetch(this.form, url, {
                body: () => new URLSearchParams(values),
            });
            const result = await response.json();
            if (!response.ok) {
                throw new Error(typeof result.error === 'string' ? result.error : 'request_failed');
            }

            return result;
        }

        solve(challenge, generation) {
            return new Promise((resolve, reject) => {
                const workerUrl = this.element.dataset.workerUrl || '';
                if (workerUrl === '' || typeof Worker === 'undefined') {
                    reject(new Error('worker_unavailable'));
                    return;
                }
                const worker = new Worker(workerUrl);
                this.worker = worker;
                const finish = () => {
                    worker.terminate();
                    if (this.worker === worker) {
                        this.worker = null;
                        this.cancelWorker = null;
                    }
                };
                this.cancelWorker = () => { finish(); reject(new Error('cancelled')); };
                worker.addEventListener('message', (event) => {
                    if (generation !== this.generation) {
                        return;
                    }
                    if (typeof event.data?.nonce === 'string') {
                        finish();
                        resolve(event.data.nonce);
                    } else if (typeof event.data?.error === 'string') {
                        finish();
                        reject(new Error(event.data.error));
                    }
                });
                worker.addEventListener('error', () => {
                    finish();
                    reject(new Error('worker_failed'));
                });
                worker.postMessage(challenge);
            });
        }

        start() {
            this.generation += 1;
            const generation = this.generation;
            this.cancelWorker?.();
            this.working = true;
            this.expiresAt = 0;
            if (this.field instanceof HTMLInputElement) {
                this.field.value = '';
            }
            this.setStatus(this.element.dataset.working || '', 'working');
            this.promise = (async () => {
                const action = this.element.dataset.action || '';
                const issued = await this.post(
                    this.element.dataset.challengeUrl || '',
                    {action},
                );
                const challenge = issued.challenge;
                if (generation !== this.generation || !challenge || typeof challenge.id !== 'string') {
                    throw new Error('invalid_challenge');
                }
                const nonce = await this.solve({...challenge, action}, generation);
                if (generation !== this.generation) throw new Error('cancelled');
                const redeemStarted = Date.now();
                const redeemed = await this.post(
                    this.element.dataset.redeemUrl || '',
                    {action, id: challenge.id, nonce},
                );
                const ttl = Number(redeemed.tokenExpiresIn);
                if (generation !== this.generation || typeof redeemed.token !== 'string'
                    || redeemed.token === '' || !Number.isFinite(ttl) || ttl <= 0) {
                    throw new Error('invalid_token');
                }
                this.expiresAt = redeemStarted + ttl * 1000 - Math.min(5000, ttl * 100);
                if (Date.now() >= this.expiresAt) throw new Error('expired_token');
                if (this.field instanceof HTMLInputElement) {
                    this.field.value = redeemed.token;
                }
                this.setStatus(this.element.dataset.ready || '', 'ready');
                return true;
            })().catch(() => {
                if (generation === this.generation) {
                    this.setStatus(this.element.dataset.failed || '', 'failed');
                }
                return false;
            }).finally(() => {
                if (generation === this.generation) this.working = false;
            });

            return this.promise;
        }

        async prepare() {
            if (this.field instanceof HTMLInputElement && this.field.value !== ''
                && Date.now() < this.expiresAt) {
                return true;
            }

            return this.working ? this.promise : this.start();
        }

        reset() {
            return this.start();
        }
    }

    const initialize = (form) => {
        if (!(form instanceof HTMLFormElement)) {
            return null;
        }
        const element = form.querySelector('[data-fusion-captcha]');
        if (!(element instanceof HTMLElement)) {
            return null;
        }
        let widget = widgets.get(form);
        if (!widget) {
            widget = new FusionCaptchaWidget(element);
            widgets.set(form, widget);
            widget.start();
        }

        return widget;
    };

    window.FusionCaptcha = Object.freeze({
        prepare(form) {
            return initialize(form)?.prepare() || Promise.resolve(false);
        },
        reset(form) {
            initialize(form)?.reset();
        },
    });

    document.querySelectorAll('[data-fusion-captcha]').forEach((element) => {
        initialize(element.closest('form'));
    });
})();
