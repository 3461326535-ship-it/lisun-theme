/**
 * Persist advertising attribution only after the visitor has granted the
 * existing Zaraz advertising consent (`mQIy` + TCF purpose 1).
 */
( function () {
	'use strict';

	var KEYS = [
		'gclid', 'gbraid', 'wbraid', 'gad_source', 'gclsrc', 'fbclid',
		'msclkid', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'
	];
	var MAX_AGE = 60 * 60 * 24 * 90;
	var consentNotified = false;
	var pending = {};

	function collectParams() {
		var params = new URLSearchParams( window.location.search || '' );
		KEYS.forEach( function ( key ) {
			var value = params.get( key );
			if ( value ) {
				pending[ key ] = value;
			}
		} );
	}

	function hasMarketingConsent() {
		try {
			if ( ! window.zaraz || ! window.zaraz.consent || ! window.zaraz.consent.APIReady ) {
				return false;
			}
			var choices = window.zaraz.consent.getAll() || {};
			return choices.mQIy === true && choices[ 'tcf-purposes-1' ] === true;
		} catch ( _ ) {
			return false;
		}
	}

	function writeCookies() {
		Object.keys( pending ).forEach( function ( key ) {
			var cookie = key + '=' + encodeURIComponent( pending[ key ] ) +
				'; path=/; max-age=' + MAX_AGE + '; SameSite=Lax';
			if ( window.location.protocol === 'https:' ) {
				cookie += '; Secure';
			}
			document.cookie = cookie;
		} );
	}

	function notifyConsentGranted() {
		if ( ! hasMarketingConsent() ) {
			return;
		}
		writeCookies();
		if ( consentNotified ) {
			return;
		}
		consentNotified = true;
		window.LisunAttributionConsent = window.LisunAttributionConsent || {};
		window.LisunAttributionConsent.marketingConsentGranted = true;
		window.dispatchEvent( new CustomEvent( 'lisunMarketingConsentGranted' ) );
	}

	window.LisunAttributionConsent = window.LisunAttributionConsent || {};
	window.LisunAttributionConsent.hasMarketingConsent = hasMarketingConsent;

	collectParams();
	notifyConsentGranted();
	document.addEventListener( 'zarazConsentAPIReady', notifyConsentGranted );
	document.addEventListener( 'zarazConsentChoicesUpdated', notifyConsentGranted );
} )();
