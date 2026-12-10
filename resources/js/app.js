import './bootstrap';

const consentKey = 'aatmabhivyakti_cookie_consent_v1';

const readConsent = () => {
    try {
        return window.localStorage.getItem(consentKey);
    } catch {
        return null;
    }
};

const writeConsent = (value) => {
    try {
        window.localStorage.setItem(consentKey, value);
    } catch {
        // Storage can be unavailable in private or restricted browser modes.
    }
};

const loadAnalytics = (analyticsId) => {
    if (!analyticsId || document.querySelector('[data-analytics-script]')) {
        return;
    }

    window.dataLayer = window.dataLayer || [];
    window.gtag = function gtag() {
        window.dataLayer.push(arguments);
    };
    window.gtag('js', new Date());
    window.gtag('config', analyticsId, { anonymize_ip: true });

    const script = document.createElement('script');
    script.async = true;
    script.dataset.analyticsScript = 'true';
    script.src = `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(analyticsId)}`;
    document.head.appendChild(script);
};

const initializeCookieConsent = () => {
    const analyticsId = document.body.dataset.analyticsId;
    const banner = document.querySelector('[data-cookie-consent]');

    if (!analyticsId || !banner) {
        return;
    }

    const showBanner = () => {
        banner.hidden = false;
    };
    const hideBanner = () => {
        banner.hidden = true;
    };

    const consent = readConsent();
    if (consent === 'accepted') {
        loadAnalytics(analyticsId);
    } else if (consent !== 'rejected') {
        showBanner();
    }

    banner.querySelector('[data-cookie-accept]')?.addEventListener('click', () => {
        writeConsent('accepted');
        hideBanner();
        loadAnalytics(analyticsId);
    });

    banner.querySelector('[data-cookie-reject]')?.addEventListener('click', () => {
        writeConsent('rejected');
        hideBanner();
    });

    document.querySelectorAll('[data-cookie-settings]').forEach((button) => {
        button.addEventListener('click', showBanner);
    });
};

const initializeCustomSelects = () => {
    document.querySelectorAll('select[data-custom-select]').forEach((select, selectIndex) => {
        const wrapper = document.createElement('div');
        wrapper.className = 'custom-select';

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'custom-select__trigger';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.setAttribute('aria-label', select.getAttribute('aria-label') || 'Choose an option');

        const value = document.createElement('span');
        value.textContent = select.options[select.selectedIndex]?.textContent || '';
        trigger.append(value);
        trigger.insertAdjacentHTML('beforeend', '<svg class="custom-select__chevron" aria-hidden="true" viewBox="0 0 20 20" fill="none"><path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>');

        const menu = document.createElement('div');
        menu.className = 'custom-select__menu';
        menu.id = `custom-select-${selectIndex}`;
        menu.setAttribute('role', 'listbox');
        menu.hidden = true;
        trigger.setAttribute('aria-controls', menu.id);

        const optionButtons = Array.from(select.options).map((option, optionIndex) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'custom-select__option';
            button.setAttribute('role', 'option');
            button.setAttribute('aria-selected', String(option.selected));
            button.dataset.optionIndex = String(optionIndex);
            button.textContent = option.textContent;
            menu.append(button);
            return button;
        });

        const close = (restoreFocus = false) => {
            menu.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
            if (restoreFocus) trigger.focus();
        };

        const open = () => {
            document.querySelectorAll('.custom-select__menu:not([hidden])').forEach((openMenu) => {
                if (openMenu !== menu) {
                    openMenu.hidden = true;
                    openMenu.previousElementSibling?.setAttribute('aria-expanded', 'false');
                }
            });
            menu.hidden = false;
            trigger.setAttribute('aria-expanded', 'true');
            optionButtons[select.selectedIndex]?.focus();
        };

        const choose = (optionIndex) => {
            select.selectedIndex = optionIndex;
            value.textContent = select.options[optionIndex].textContent;
            optionButtons.forEach((button, index) => button.setAttribute('aria-selected', String(index === optionIndex)));
            select.dispatchEvent(new Event('change', { bubbles: true }));
            close(true);
        };

        trigger.addEventListener('click', () => menu.hidden ? open() : close());
        trigger.addEventListener('keydown', (event) => {
            if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(event.key)) {
                event.preventDefault();
                open();
            }
        });

        optionButtons.forEach((button, optionIndex) => {
            button.addEventListener('click', () => choose(optionIndex));
            button.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' || event.key === 'Tab') {
                    close(event.key === 'Escape');
                    return;
                }
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    choose(optionIndex);
                    return;
                }
                if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                    event.preventDefault();
                    const offset = event.key === 'ArrowDown' ? 1 : -1;
                    optionButtons[(optionIndex + offset + optionButtons.length) % optionButtons.length].focus();
                }
            });
        });

        document.addEventListener('click', (event) => {
            if (!wrapper.contains(event.target)) close();
        });

        select.before(wrapper);
        select.hidden = true;
        wrapper.append(select, trigger, menu);
    });
};

const initializeFrontend = () => {
    initializeCookieConsent();
    initializeCustomSelects();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeFrontend, { once: true });
} else {
    initializeFrontend();
}
