(function () {
    'use strict';

    // Google Analytics 4 property of this site
    const MEASUREMENT_ID = 'G-LFHY989VNZ';
    const CONSENT_KEY = 'analytics-consent';

    /* Analytics: nothing is loaded before the visitor accepts */
    const consentBanner = document.getElementById('consent');
    let analyticsLoaded = false;

    function readConsent() {
        try {
            return localStorage.getItem(CONSENT_KEY);
        } catch (error) {
            return null;
        }
    }

    function saveConsent(value) {
        try {
            localStorage.setItem(CONSENT_KEY, value);
        } catch (error) {
            // Storage is blocked: the choice lasts until the page is reloaded.
        }
    }

    function loadAnalytics() {
        if (analyticsLoaded) {
            return;
        }
        analyticsLoaded = true;
        window.dataLayer = window.dataLayer || [];
        window.gtag = function () {
            window.dataLayer.push(arguments);
        };
        window.gtag('js', new Date());
        window.gtag('config', MEASUREMENT_ID);
        const script = document.createElement('script');
        script.async = true;
        script.src = 'https://www.googletagmanager.com/gtag/js?id=' + MEASUREMENT_ID;
        document.head.appendChild(script);
    }

    function deleteAnalyticsCookies() {
        const domain = location.hostname.replace(/^www\./, '');
        document.cookie.split(';')
            .map((cookie) => cookie.split('=')[0].trim())
            .filter((name) => name.startsWith('_ga') || name === '_gid')
            .forEach((name) => {
                const expired = name + '=; Max-Age=0; path=/';
                document.cookie = expired;
                document.cookie = expired + '; domain=.' + domain;
            });
    }

    consentBanner.querySelectorAll('[data-consent]').forEach((button) => {
        button.addEventListener('click', () => {
            const choice = button.dataset.consent;
            saveConsent(choice);
            consentBanner.hidden = true;
            if (choice === 'granted') {
                loadAnalytics();
            } else {
                deleteAnalyticsCookies();
                if (analyticsLoaded) {
                    location.reload();
                }
            }
        });
    });
    document.getElementById('cookie-settings').addEventListener('click', () => {
        consentBanner.hidden = false;
        consentBanner.querySelector('button').focus();
    });

    const consent = readConsent();
    if (consent === 'granted') {
        loadAnalytics();
    } else if (consent !== 'denied') {
        consentBanner.hidden = false;
    }
}());
