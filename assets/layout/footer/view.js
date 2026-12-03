/**
 * Footer (layout/footer, on every page): the analytics consent card
 * (markup: inc/analytics.php, styles: consent.scss).
 *
 * Google Analytics loads only after "Accept". The choice is kept in
 * localStorage; "No thanks" is remembered too, so the card doesn't come
 * back. A link to #cookie-settings (the footer's "Cookie settings") opens
 * the card again; turning analytics off then deletes Google's cookies.
 */
import { onReady } from '../../utils';

const KEY = 'arcnest-consent';

/**
 * Read the saved choice ('granted', 'denied' or '').
 *
 * @return {string} The choice.
 */
function saved() {
	try {
		return window.localStorage.getItem( KEY ) || '';
	} catch {
		return '';
	}
}

/**
 * Save a choice.
 *
 * @param {string} value 'granted' or 'denied'.
 */
function save( value ) {
	try {
		window.localStorage.setItem( KEY, value );
	} catch {
		// Private mode: the choice lasts for this page only.
	}
}

/**
 * Send an event, if analytics is on.
 *
 * @param {string} name   Event name.
 * @param {Object} params Event parameters.
 */
function track( name, params = {} ) {
	if ( typeof window.gtag === 'function' ) {
		window.gtag( 'event', name, params );
	}
}

/**
 * Load Google Analytics (once).
 *
 * @param {string} id Measurement ID.
 */
function load( id ) {
	window[ `ga-disable-${ id }` ] = false;
	if ( window.gtag ) {
		return;
	}
	window.dataLayer = window.dataLayer || [];
	window.gtag = function gtag() {
		// gtag.js reads the arguments object itself.
		window.dataLayer.push( arguments );
	};
	window.gtag( 'js', new Date() );
	window.gtag( 'config', id );
	const script = document.createElement( 'script' );
	script.async = true;
	script.src = `https://www.googletagmanager.com/gtag/js?id=${ encodeURIComponent( id ) }`;
	document.head.append( script );
}

/**
 * Stop Google Analytics and delete its cookies (_ga, _ga_*).
 *
 * @param {string} id Measurement ID.
 */
function unload( id ) {
	window[ `ga-disable-${ id }` ] = true;
	const domain = window.location.hostname.replace( /^www\./, '' );
	document.cookie.split( ';' ).forEach( ( cookie ) => {
		const name = cookie.split( '=' )[ 0 ].trim();
		if ( /^_ga(_|$)/.test( name ) ) {
			[ '', `; domain=.${ domain }`, `; domain=${ domain }` ].forEach(
				( scope ) => {
					document.cookie = `${ name }=; Max-Age=0; path=/${ scope }`;
				}
			);
		}
	} );
}

/**
 * The path of the page on this site the visitor came from, or "(outside)".
 *
 * @return {string} A path such as "/white-label/".
 */
function fromPage() {
	try {
		const ref = new URL( document.referrer );
		return ref.host === window.location.host ? ref.pathname : '(outside)';
	} catch {
		return '(outside)';
	}
}

/**
 * The events this site counts (sent only once analytics is on).
 */
function listen() {
	// A contact form sent (Contact Form 7, inside Elite Form).
	// Which service was picked (?service=white-label from a service page) and
	// which page of this site the visitor came from, so enquiries can be
	// split by page in GA4.
	document.addEventListener( 'wpcf7mailsent', ( event ) =>
		track( 'generate_lead', {
			form_id: String( event.detail?.contactFormId || '' ),
			service:
				new URLSearchParams( window.location.search ).get(
					'service'
				) || '(none)',
			from_page: fromPage(),
		} )
	);
	document.addEventListener( 'click', ( event ) => {
		const link = event.target.closest?.( 'a[href*="cal.com/"]' );
		if ( link ) {
			track( 'book_call', { link_url: link.href } );
		}
	} );
	document.addEventListener( 'submit', ( event ) => {
		if ( event.target.closest?.( '.site-check__form' ) ) {
			track( 'site_check' );
		}
	} );
}

onReady( () => {
	const card = document.getElementById( 'site-consent' );
	if ( ! card ) {
		return;
	}
	const id = card.dataset.ga;
	const show = () => {
		card.hidden = false;
	};
	const hide = () => {
		card.hidden = true;
	};

	listen();
	if ( saved() === 'granted' ) {
		load( id );
	} else if ( saved() !== 'denied' ) {
		// After the page has loaded, so it never competes with it.
		const ask = () =>
			window.requestIdleCallback
				? window.requestIdleCallback( show, { timeout: 2000 } )
				: window.setTimeout( show, 600 );
		if ( document.readyState === 'complete' ) {
			ask();
		} else {
			window.addEventListener( 'load', ask, { once: true } );
		}
	}

	card.addEventListener( 'click', ( event ) => {
		const button = event.target.closest( '[data-consent]' );
		if ( ! button ) {
			return;
		}
		const choice = button.dataset.consent;
		save( choice );
		hide();
		if ( choice === 'granted' ) {
			load( id );
		} else {
			unload( id );
		}
	} );

	document.addEventListener( 'click', ( event ) => {
		const link = event.target.closest?.( 'a[href$="#cookie-settings"]' );
		if ( link ) {
			event.preventDefault();
			show();
			card.querySelector( '.site-consent__button--accept' ).focus();
		}
	} );
} );
