/**
 * Check your site (sections/check): sends the address to this site's
 * PageSpeed route (inc/site-check.php), shows the results next to our demo's,
 * and "Let’s talk about your site" fills in the contact form with them (on
 * this page, or on the contact page through sessionStorage).
 */
import { onReady } from '../../utils';

const NUMBER = new Intl.NumberFormat( undefined, { maximumFractionDigits: 1 } );

/**
 * The REST API root WordPress prints in the head, or /wp-json/.
 */
function apiRoot() {
	const link = document.querySelector( 'link[rel="https://api.w.org/"]' );
	return link ? link.href : '/wp-json/';
}

/**
 * One result as text.
 *
 * @param {string}           key   Field.
 * @param {number|null|void} value Its value.
 */
function format( key, value ) {
	if ( value === null || value === undefined ) {
		return '–';
	}
	if ( key === 'lcp' ) {
		return `${ NUMBER.format( value ) } s`;
	}
	if ( key === 'weight' ) {
		return value >= 1024
			? `${ NUMBER.format( value / 1024 ) } MB`
			: `${ value } KB`;
	}
	return String( value );
}

// Medians of the 53 page-builder homepages in our study (Dec 2026).
const TYPICAL = { scripts: 22, styles: 24 };
const STUDY = '/blog/page-builder-problems-53-business-websites/';

/**
 * The findings under the scores, as [label, value, note] rows.
 *
 * @param {Object} data The route's response.
 * @return {Array<Array<string>>} Rows.
 */
function findings( data ) {
	const rows = [];
	const field = data.field;
	if ( field ) {
		const where = field.scope === 'page' ? 'this page' : 'your whole site';
		const names = {
			lcp: 'how fast the main content shows',
			inp: 'how fast it responds to taps',
			cls: 'how much the layout jumps',
		};
		const failing = ( field.failing || [] ).map( ( key ) => names[ key ] );
		const below = failing.length
			? `Below Google’s “good” line on ${ failing.join( ' and ' ) }. `
			: '';
		rows.push( [
			'Real visitors on phones',
			field.passes ? 'Passes Core Web Vitals' : 'Fails Core Web Vitals',
			`Google’s data for ${ where }, last 28 days. ${ below }Main content shown in ${ format(
				'lcp',
				field.lcp
			) } (good: 2.5 s or less).`,
		] );
	} else {
		rows.push( [
			'Real visitors on phones',
			'No data yet',
			'Google needs more visitors before it publishes real-visitor numbers.',
		] );
	}

	const page = data.page || {};
	if ( ! page.read ) {
		rows.push( [
			'Page code',
			'Couldn’t read it',
			'The site blocks automated requests, so we can’t list what it loads.',
		] );
		return rows;
	}
	if ( ! page.wordpress ) {
		rows.push( [
			'Page builder',
			'None found',
			'This doesn’t look like a WordPress site.',
		] );
	} else {
		rows.push( [
			'Page builder',
			page.builders.length ? page.builders.join( ', ' ) : 'None found',
			'',
		] );
	}
	if ( page.builders.length || page.addons.length ) {
		rows.push( [
			'Builder add-ons',
			page.addons.length ? String( page.addons.length ) : 'None',
			page.addons.join( ', ' ),
		] );
	}
	rows.push( [
		'Same library loaded twice',
		page.twice.length ? 'Yes' : 'None found',
		page.twice
			.map( ( item ) => `${ item.name } from ${ item.sources } places` )
			.join( '; ' ),
	] );
	rows.push( [
		'Script files',
		String( page.scripts ),
		`Typical: ${ TYPICAL.scripts }`,
	] );
	rows.push( [
		'Stylesheets',
		String( page.styles ),
		`Typical: ${ TYPICAL.styles }`,
	] );
	return rows;
}

/**
 * Show the findings in the box, under the scores table.
 *
 * @param {HTMLElement} result The .site-check__result element.
 * @param {Object}      data   The route's response.
 */
function showFindings( result, data ) {
	let list = result.querySelector( '.site-check__findings' );
	if ( ! list ) {
		list = document.createElement( 'dl' );
		list.className = 'site-check__findings';
		result.querySelector( '.site-check__table' ).after( list );

		const source = document.createElement( 'p' );
		source.className = 'site-check__note site-check__source';
		source.append(
			'Typical = the median of 53 page-builder homepages we checked. '
		);
		const link = document.createElement( 'a' );
		link.href = STUDY;
		link.textContent = 'What we found';
		source.append( link );
		list.after( source );
	}

	list.replaceChildren(
		...findings( data ).map( ( [ label, value, note ] ) => {
			const row = document.createElement( 'div' );
			row.className = 'site-check__finding';
			const term = document.createElement( 'dt' );
			term.textContent = label;
			const detail = document.createElement( 'dd' );
			const strong = document.createElement( 'strong' );
			strong.textContent = value;
			detail.append( strong );
			if ( note ) {
				const small = document.createElement( 'span' );
				small.className = 'site-check__finding-note';
				small.textContent = note;
				detail.append( small );
			}
			row.append( term, detail );
			return row;
		} )
	);
}

/**
 * Set up one check box.
 *
 * @param {HTMLElement} box The .site-check element.
 */
function setUp( box ) {
	const form = box.querySelector( '.site-check__form' );
	const input = box.querySelector( 'input[name="url"]' );
	const button = form.querySelector( 'button' );
	const status = box.querySelector( '.site-check__status' );
	const result = box.querySelector( '.site-check__result' );
	const cta = box.querySelector( '.site-check__cta' );
	let last = null;

	form.addEventListener( 'submit', async ( event ) => {
		event.preventDefault();
		const url = input.value.trim();
		if ( ! url ) {
			status.textContent = 'Enter your website address first.';
			input.focus();
			return;
		}

		button.disabled = true;
		box.classList.add( 'is-busy' );
		status.textContent =
			'Testing your site on a simulated phone. This takes about 30 seconds…';

		try {
			const response = await fetch( `${ apiRoot() }arcnest/v1/check`, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify( { url } ),
			} );
			const data = await response.json();
			if ( ! response.ok ) {
				throw new Error(
					data?.message ||
						'We couldn’t test that site. Try again in a minute.'
				);
			}

			last = data;
			box.querySelectorAll( '[data-check]' ).forEach( ( cell ) => {
				cell.textContent = format(
					cell.dataset.check,
					data[ cell.dataset.check ]
				);
			} );
			showFindings( result, data );
			result.hidden = false;
			status.textContent = `Results for ${ new URL( data.url ).host }.`;
		} catch ( error ) {
			status.textContent = error.message;
		} finally {
			button.disabled = false;
			box.classList.remove( 'is-busy' );
		}
	} );

	// Fill in the contact form with the results: on this page if it has the
	// form, else on the contact page the link goes to (kept for this tab
	// only, in sessionStorage, never in the address).
	cta.addEventListener( 'click', () => {
		if ( ! last ) {
			return;
		}
		const text =
			`I'd like to talk about ${ last.url }. ` +
			`Mobile PageSpeed: performance ${ format(
				'performance',
				last.performance
			) }, accessibility ${ format(
				'accessibility',
				last.accessibility
			) }, LCP ${ format( 'lcp', last.lcp ) }, page weight ${ format(
				'weight',
				last.weight
			) }.` +
			( last.page?.builders?.length
				? ` Builder: ${ last.page.builders.join( ', ' ) }.`
				: '' ) +
			( last.field
				? ` Real visitors: ${
						last.field.passes ? 'passes' : 'fails'
					} Core Web Vitals.`
				: '' );
		const website = document.querySelector(
			'#contact input[name="your-website"]'
		);
		const message = document.querySelector(
			'#contact textarea[name="your-message"]'
		);
		if ( ! website && ! message ) {
			try {
				window.sessionStorage.setItem(
					'arcnest-site-check',
					JSON.stringify( { website: last.url, message: text } )
				);
			} catch {
				// Storage blocked: the contact page opens empty.
			}
			return;
		}
		if ( website && ! website.value ) {
			website.value = last.url;
		}
		if ( message && ! message.value ) {
			message.value = text;
		}
	} );
}

onReady( () => {
	const boxes = document.querySelectorAll( '.site-check' );
	boxes.forEach( setUp );

	// Sent from the blog's check card (inc/blog.php): /?check=site.com#check
	// fills in the first box and runs the check.
	const sent = new URLSearchParams( window.location.search ).get( 'check' );
	const box = boxes[ 0 ];
	if ( sent && box ) {
		const input = box.querySelector( 'input[name="url"]' );
		input.value = sent.slice( 0, 200 );
		box.querySelector( '.site-check__form' ).requestSubmit();
	}
} );
