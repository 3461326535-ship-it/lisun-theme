(function () {
    'use strict';

    if (window.__lisunCookieFooterLink) {
        return;
    }
    window.__lisunCookieFooterLink = true;

    var analyticsConsent = 'uzbE';
    var advertisingConsent = 'Encx';
    var footerItem = document.querySelector('.copyright .lisun-cookie-settings-item');

    function consentApiIsReady() {
        return !!(window.zaraz && window.zaraz.consent && window.zaraz.consent.APIReady);
    }

    function showFooterLink() {
        if (footerItem && consentApiIsReady()) {
            footerItem.style.display = '';
        }
    }

    if (consentApiIsReady()) {
        showFooterLink();
    } else {
        document.addEventListener('zarazConsentAPIReady', showFooterLink, { once: true });
    }

    document.addEventListener('click', function (event) {
        var link = event.target && event.target.closest && event.target.closest('a[href="#cookie-settings"], .lisun-cookie-settings');
        if (!link) {
            return;
        }

        event.preventDefault();

        function openPreferences() {
            if (window.zaraz && window.zaraz.consent) {
                window.zaraz.consent.modal = true;
                return true;
            }
            return false;
        }

        if (!openPreferences()) {
            document.addEventListener('zarazConsentAPIReady', openPreferences, { once: true });
        }
    });

    document.addEventListener('zarazConsentChoicesUpdated', function () {
        var adsGranted = window.zaraz.consent.get(advertisingConsent) === true;
        var analyticsGranted = window.zaraz.consent.get(analyticsConsent) === true;

        if (!adsGranted && typeof window.fbq === 'function') {
            window.fbq('consent', 'revoke');
        }

        if ((!adsGranted && window.__lisunUetLoaded) || (!analyticsGranted && window.__lisunYmInit)) {
            window.setTimeout(function () {
                window.location.reload();
            }, 400);
        }
    });
}());
