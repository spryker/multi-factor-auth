var bootstrap = require('bootstrap');

export class MfaHandler {
    static #defaultOptions = MfaHandler.#createDefaultOptions();

    static #createDefaultOptions() {
        const base = '.js-mfa-handler';
        return {
            baseSelector: base,
            urlAttribute: `data-url`,
            formSelectorAttribute: `data-form-selector`,
            modalIdAttribute: 'data-modal-id',
            isLogin: 'data-is-login',
            submitSelector: '.safe-submit',
            csrfTokenSelector: 'input[name$="[_token]"]',
        };
    }

    constructor(options = {}) {
        this.options = { ...MfaHandler.#defaultOptions, ...options };
        this.init();
    }

    init() {
        const mfaHandlers = document.querySelectorAll(this.options.baseSelector) ?? [];

        for (const mfaHandler of mfaHandlers) {
            const data = {
                mfaHandler: mfaHandler,
                url: mfaHandler.getAttribute(this.options.urlAttribute),
                form: document.querySelector(mfaHandler.getAttribute(this.options.formSelectorAttribute)),
                modal: document.getElementById(mfaHandler.getAttribute(this.options.modalIdAttribute)),
                isLogin: mfaHandler.getAttribute(this.options.isLogin) === 'true',
                isLoginSubmitted: false,
                isPageLeaving: false,
                isCsrfTokenStale: false,
            };

            if (!data.url || !data.form) {
                continue;
            }

            document.body.appendChild(data.modal);

            this.renderJsValidationToken(data.form);

            data.modal.addEventListener('hidden.bs.modal', () => this.onModalHide(data));

            data.form.addEventListener('submit', (event) => this.onSubmit(event, data));

            window.addEventListener('pageshow', (event) => this.onPageShow(event, data));
        }
    }

    async onSubmit(event, data) {
        event.preventDefault();

        if (data.isLogin) {
            await this.submitLogin(data);

            return;
        }

        await this.handleResponse(data);
    }

    async submitLogin(data) {
        if (data.isLoginSubmitted) {
            return;
        }

        data.isLoginSubmitted = true;

        try {
            if (data.isCsrfTokenStale) {
                await this.refreshCsrfToken(data);
                data.isCsrfTokenStale = false;
            }

            await this.processLogin(data);
        } catch (error) {
            data.isLoginSubmitted = false;

            throw error;
        }
    }

    async processLogin(data) {
        const responseData = await this.handleAdditionalAuth(data);

        if (responseData.failedLogin === true) {
            data.form.submit();

            return;
        }

        if (responseData.requiresAdditionalAuth === true) {
            await this.handleResponse(data);

            return;
        }

        if (responseData.redirectUrl) {
            location.href = responseData.redirectUrl;

            return;
        }

        location.reload();
    }

    onPageShow(event, data) {
        if (!event.persisted) {
            return;
        }

        data.isLoginSubmitted = false;
        data.isPageLeaving = false;
    }

    async handleAdditionalAuth(data) {
        try {
            const formData = new FormData(data.form);

            const xhr = new XMLHttpRequest();
            xhr.open('POST', data.form.action, false);
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.send(formData);

            const result = {
                requiresAdditionalAuth: false,
                failedLogin: false,
            };

            // Error handling for HTTP errors
            if (xhr.status !== 200) {
                result.failedLogin = true;

                return result;
            }

            const contentType = xhr.getResponseHeader('Content-Type');

            if (contentType?.includes('application/json')) {
                const data = JSON.parse(xhr.responseText);
                result.requiresAdditionalAuth = data.requires_additional_auth;
                result.redirectUrl = data.redirect_url ?? null;

                return result;
            }

            if (xhr.responseURL.includes('/security-gui/login')) {
                result.failedLogin = true;

                return result;
            }

            return result;
        } catch (error) {
            console.error('Server error:', error);
            this.closePopupOnError(data);
        }

        return false;
    }

    async handleResponse(data) {
        try {
            const url = new URL(data.url, window.location.origin).toString();
            const formData = new FormData();

            const response = await fetch(url, {
                method: 'POST',
                body: formData,
            });

            const html = await response.text();
            this.onSuccess(html, data);
        } catch (error) {
            console.error('Error:', error);
            this.closePopupOnError(data);
        }
    }

    onModalHide(data) {
        const submitButton = data.form.querySelector(this.options.submitSelector);

        if (submitButton) {
            submitButton.disabled = false;
            submitButton.classList.remove('disabled');
        }

        if (data.isPageLeaving) {
            return;
        }

        data.isLoginSubmitted = false;
        data.isCsrfTokenStale = data.isLogin;
    }

    async refreshCsrfToken(data) {
        const tokenInput = data.form.querySelector(this.options.csrfTokenSelector);

        if (!tokenInput) {
            return;
        }

        try {
            const response = await fetch(window.location.href, { credentials: 'same-origin' });
            const loginPage = new DOMParser().parseFromString(await response.text(), 'text/html');
            const freshTokenInput = loginPage.querySelector(`input[name="${tokenInput.name}"]`);

            if (!freshTokenInput) {
                console.error('MFA: the login page returned no CSRF token, the next login attempt will fail.');

                return;
            }

            tokenInput.value = freshTokenInput.value;
        } catch (error) {
            console.error('MFA: refreshing the login CSRF token failed.', error);
        }
    }

    onSuccess(html, data) {
        const modalBody = data.modal.querySelector('.modal-body');
        if (modalBody) {
            modalBody.innerHTML = html;
        }

        const modalInstance = new bootstrap.Modal(data.modal);
        modalInstance.show();

        this.attachModalFormListener(data.modal, data);
    }

    attachModalFormListener(modal, data) {
        const form = modal.querySelector('form');
        if (form) {
            form.addEventListener('submit', (event) => this.onModalResponse(event, modal, data));
        }
    }

    async onModalResponse(event, modal, data) {
        event.preventDefault();

        try {
            const mfaDataElement = modal.querySelector('.js-mfa-data');
            const actionUrl = mfaDataElement ? mfaDataElement.dataset.url : '';
            const formData = new FormData(event.currentTarget);

            const response = await fetch(new URL(actionUrl, window.location.origin).toString(), {
                method: 'POST',
                body: formData,
            });

            const html = await response.text();

            const tempContainer = document.createElement('div');
            tempContainer.innerHTML = html;

            if (tempContainer.querySelector('[data-close-popup]')) {
                this.closePopupOnSuccess(modal, data);
            }

            const modalBody = modal.querySelector('.modal-body');
            if (modalBody) {
                modalBody.innerHTML = html;
            }

            this.attachModalFormListener(modal, data);
        } catch (error) {
            console.error('Error:', error);
            this.closePopupOnError(data);
        }
    }

    closePopupOnSuccess(modal, data) {
        const modalInstance = bootstrap.Modal.getInstance(modal) || new bootstrap.Modal(modal);
        modalInstance.hide();

        if (data.isLogin) {
            data.isPageLeaving = true;
            location.reload();
            return;
        }

        data.form.submit();
    }

    closePopupOnError(data) {
        const modalInstance = bootstrap.Modal.getInstance(data.modal) || new bootstrap.Modal(data.modal);
        modalInstance.hide();
    }

    renderJsValidationToken(form) {
        const inputName = 'multi_factor_auth_enabled';
        let mfaInput = form.querySelector(`input[name="${inputName}"]`);

        if (!mfaInput) {
            mfaInput = document.createElement('input');
            mfaInput.type = 'hidden';
            mfaInput.name = inputName;
            mfaInput.value = 'true';

            form.appendChild(mfaInput);
        }
    }
}
