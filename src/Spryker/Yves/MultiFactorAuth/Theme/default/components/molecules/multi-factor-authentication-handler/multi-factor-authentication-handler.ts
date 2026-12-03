/* eslint-disable max-lines */
import Component from 'ShopUi/models/component';
import MainPopup, { EVENT_POPUP_CLOSED, EVENT_CLOSE_POPUP } from 'ShopUi/components/molecules/main-popup/main-popup';
import AjaxProvider from 'ShopUi/components/molecules/ajax-provider/ajax-provider';
import { error as logError } from 'ShopUi/app/logger';

interface AuthResult {
    requiresAdditionalAuth: boolean;
    failedLogin: boolean;
}

export default class MultiFactorAuthenticationHandler extends Component {
    protected ajaxProvider: AjaxProvider;
    protected ajaxProviderDynamic: AjaxProvider;
    protected popup: MainPopup;
    protected popupContent: HTMLElement;
    protected navigation: HTMLElement;
    protected form: HTMLFormElement;
    protected abortController: AbortController;
    protected boundInterceptForm: EventListener;
    protected isCsrfTokenStale = false;

    protected readonly CONTENT_SELECTOR = '.multi-factor-authentication-content';
    protected readonly CLOSE_POPUP_ATTR = 'data-close-popup';
    protected readonly ERROR_ATTR = 'data-error';
    protected readonly SUCCESS_ATTR = 'data-success';
    protected readonly SINGLE_CLICK_BTN = 'button[data-init-single-click]';
    protected readonly JS_MULTI_FACTOR_AUTHENTICATION_HANDLER_FIELD = '[multi_factor_auth_enabled]';
    protected readonly CSRF_TOKEN_SELECTOR = 'input[name$="[_token]"]';

    protected init(): void {
        this.popup = <MainPopup>this.getElementsByClassName(`${this.jsName}__popup`)[0];
        this.popupContent = <HTMLElement>this.getElementsByClassName(`${this.jsName}__popup-content`)[0];
        this.navigation = <HTMLElement>this.getElementsByClassName(`${this.jsName}__navigation`)[0];
        this.form = <HTMLFormElement>document.querySelector(this.formSelector);
        this.ajaxProvider = <AjaxProvider>this.getElementsByClassName(`${this.jsName}__ajax-provider`)[0];
        this.ajaxProviderDynamic = <AjaxProvider>(
            this.getElementsByClassName(`${this.jsName}__ajax-provider-dynamic`)[0]
        );
        this.abortController = new AbortController();

        if (this.isJsEnabledHandler) {
            this.addJsEnabledValidationTokens();
        }
        this.mapEvents();
    }

    protected mapEvents(): void {
        this.form.addEventListener('submit', this.interceptForm.bind(this));
    }

    protected async interceptForm(event: Event): Promise<void> {
        event.preventDefault();

        if (!this.form) {
            logError('Form name is required for MFA validation.');
            return;
        }

        if (!this.isLoginFlow) {
            await this.initialRequest();
            return;
        }

        if (this.isCsrfTokenStale) {
            await this.refreshCsrfToken();
            this.isCsrfTokenStale = false;
        }

        const responseData = await this.isRequireAdditionalAuth();

        if (responseData.failedLogin) {
            this.closePopup();
            return;
        }

        if (responseData.requiresAdditionalAuth) {
            await this.initialRequest();
            return;
        }

        location.reload();
    }

    protected async isRequireAdditionalAuth(): Promise<AuthResult> {
        const result: AuthResult = { requiresAdditionalAuth: false, failedLogin: false };

        try {
            const formData = new FormData(this.form);

            const xhr = new XMLHttpRequest();
            xhr.open('POST', this.form.action, false);
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.send(formData);

            const contentType = xhr.getResponseHeader('Content-Type');

            if (contentType?.includes('application/json')) {
                const data = JSON.parse(xhr.responseText);
                result.requiresAdditionalAuth = data.requires_additional_auth;
                return result;
            }

            result.failedLogin = xhr.responseURL.includes('/login');

            return result;
        } catch (error) {
            logError('Error checking additional auth requirement:', error);
            return result;
        }
    }

    protected async initialRequest(): Promise<void> {
        try {
            const content = await this.ajaxProvider.fetch();

            this.popup.togglePopup(true);
            this.popupContentRerender(content);

            this.initPopup();
        } catch (error) {
            logError('Error during initial MFA request:', error);
        }
    }

    protected initPopup(): void {
        this.setupDynamicContentEvents();

        this.boundInterceptForm = this.interceptForm.bind(this);
        this.form.addEventListener('submit', this.boundInterceptForm);

        const onPopupClosedBound = this.onPopupClosed.bind(this);

        this.popup.addEventListener(EVENT_POPUP_CLOSED, onPopupClosedBound, { signal: this.abortController.signal });
    }

    protected popupContentRerender(content: string): void {
        if (!this.isLoginFlow) {
            return;
        }

        requestAnimationFrame(() => {
            this.popup.replaceContent(content);
            this.setupDynamicContentEvents();
        });
    }

    protected onPopupClosed(): void {
        if (this.boundInterceptForm) {
            this.form.removeEventListener('submit', this.boundInterceptForm);
        }

        this.enableSingleClickButton();

        this.abortController.abort();

        this.abortController = new AbortController();
        this.isCsrfTokenStale = this.isLoginFlow;
    }

    protected async refreshCsrfToken(): Promise<void> {
        const tokenInput = this.form.querySelector<HTMLInputElement>(this.CSRF_TOKEN_SELECTOR);

        if (!tokenInput) {
            return;
        }

        try {
            const response = await fetch(window.location.href, { credentials: 'same-origin' });
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const freshTokenInput = page.querySelector<HTMLInputElement>(`input[name="${tokenInput.name}"]`);

            if (!freshTokenInput) {
                logError('The page returned no CSRF token, the next login attempt will fail.');

                return;
            }

            tokenInput.value = freshTokenInput.value;
        } catch (error) {
            logError('Error refreshing the login CSRF token:', error);
        }
    }

    protected enableSingleClickButton(): void {
        const button = this.form.querySelector<HTMLButtonElement>(this.SINGLE_CLICK_BTN);

        if (button) {
            button.disabled = false;
        }
    }

    protected setupDynamicContentEvents(): void {
        const popupForm = this.popup.clone.querySelector('form');
        const contentElement = this.popup.clone.querySelector(this.CONTENT_SELECTOR);

        if (!popupForm || !contentElement) {
            logError('Required elements not found in popup content');
            return;
        }

        const dynamicUrl = contentElement.getAttribute('url');
        this.ajaxProviderDynamic.setAttribute('url', dynamicUrl);
        popupForm.addEventListener('submit', this.interceptPopupForm.bind(this));
    }

    protected async interceptPopupForm(event: Event): Promise<void> {
        event.preventDefault();

        try {
            const popupForm = this.popup.clone.querySelector('form');
            if (!popupForm) return;

            const formData = new FormData(popupForm);
            const content = await this.ajaxProviderDynamic.fetch(formData);

            if (content.toString().includes(this.SUCCESS_ATTR)) {
                this.closePopupOnSuccess();
                return;
            }

            if (content.toString().includes(this.ERROR_ATTR)) {
                this.closePopupOnError();
                return;
            }

            if (content.toString().includes(this.CLOSE_POPUP_ATTR)) {
                this.closePopup();
                return;
            }

            this.popup.replaceContent(content);

            this.setupDynamicContentEvents();
        } catch (error) {
            logError('Error processing popup form:', error);
        }
    }

    protected closePopup(): void {
        this.popup.dispatchEvent(new CustomEvent(EVENT_CLOSE_POPUP));
        this.form.submit();
    }

    protected closePopupOnSuccess(): void {
        this.popup.dispatchEvent(new CustomEvent(EVENT_CLOSE_POPUP));

        if (this.isLoginFlow) {
            location.reload();
            return;
        }

        this.form.submit();
    }

    protected closePopupOnError(): void {
        this.popup.dispatchEvent(new CustomEvent(EVENT_CLOSE_POPUP));
        location.reload();
    }

    protected get toggleClassName(): string {
        return this.getAttribute('toggle-class-name');
    }

    protected get formSelector(): string {
        return this.getAttribute('form-selector');
    }

    protected get isLoginFlow(): boolean {
        return this.getAttribute('is-login-flow') === 'true';
    }

    protected get isJsEnabledHandler(): boolean {
        return this.getAttribute('is-js-enabled-handler') === 'true';
    }

    protected addJsEnabledValidationTokens(): void {
        const inputName = `${this.form.getAttribute('name')}${this.JS_MULTI_FACTOR_AUTHENTICATION_HANDLER_FIELD}`;
        let mfaInput = this.form.querySelector<HTMLInputElement>(`input[name="${inputName}"]`);

        if (!mfaInput) {
            mfaInput = document.createElement('input');
            mfaInput.type = 'hidden';
            mfaInput.name = inputName;
            mfaInput.value = 'true';

            this.form.appendChild(mfaInput);
        }
    }
}
