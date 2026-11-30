(function () {
    'use strict';

    if (window.__lisunCookieLink) {
        return;
    }
    window.__lisunCookieLink = true;

    var analyticsConsent = 'uzbE';
    var advertisingConsent = 'Encx';

    document.addEventListener('click', function (event) {
        var link = event.target && event.target.closest && event.target.closest('a[href="#cookie-settings"], .lisun-cookie-settings');
        if (!link) {
            return;
        }

        event.preventDefault();
        if (window.zaraz && window.zaraz.consent) {
            window.zaraz.consent.modal = true;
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
