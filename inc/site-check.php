<?php
/**
 * "Check your site" (pattern section-check): a REST route that runs Google's
 * PageSpeed test on phones for a visitor's address, so the API key stays on
 * the server.
 *
 *   POST /wp-json/arcnest/v1/check  { "url": "https://example.com" }
 *   â { url, performance, accessibility, lcp, weight, field, page }
 *
 * field: Google's real-visitor data (Chrome UX Report, last 28 days) for the
 * page, or the whole site when the page has too few visitors: { scope,
 * passes, failing, lcp }, or null. page: what the page's HTML loads, read the same way
 * as our 53-site study (arcnest.dev/blog/page-builder-problems-53-business-websites/):
 * { read, builders, addons, twice, scripts, styles } and a flag for WordPress
 * sites; read is false when the site doesn’t let us fetch it.
 *
 * The key: define( 'ARCNEST_PSI_KEY', 'â¦' ); in wp-config.php (never in the
 * theme). Without it the test still runs, on Google's small keyless quota.
 *
 * Limits: 5 tests an hour per visitor and 300 a day in all (the key's quota
 * is 25,000 a day); each address's result is kept for 12 hours. Nothing about
 * the visitor is stored beyond a hashed counter that expires in an hour.
 *
 * @package WpElite
 */

declare( strict_types = 1 );

namespace WpElite\Site\Check;

const PER_VISITOR = 5;
const PER_DAY     = 300;
const KEEP        = 12 * HOUR_IN_SECONDS;

// Builder plugins themselves (not add-ons).
const BUILDER_CORE = array( 'elementor', 'elementor-pro', 'js_composer', 'js_composer_salient', 'js_composer_theme', 'bb-plugin', 'beaver-builder-lite-version', 'bb-theme-builder', 'divi-builder', 'bricks', 'oxygen' );

// Add-on packs by folder name.
const ADDON_NAMES = array(
	'essential-addons-for-elementor-lite'        => 'Essential Addons for Elementor',
	'essential-addons-elementor'                 => 'Essential Addons for Elementor Pro',
	'premium-addons-for-elementor'               => 'Premium Addons for Elementor',
	'premium-addons-pro'                         => 'Premium Addons Pro',
	'ultimate-elementor'                         => 'Ultimate Addons for Elementor',
	'header-footer-elementor'                    => 'Header & Footer Builder for Elementor',
	'happy-elementor-addons'                     => 'Happy Addons',
	'happy-elementor-addons-pro'                 => 'Happy Addons Pro',
	'elementskit-lite'                           => 'ElementsKit',
	'elementskit'                                => 'ElementsKit Pro',
	'the-plus-addons-for-elementor-page-builder' => 'The Plus Addons',
	'unlimited-elements-for-elementor'           => 'Unlimited Elements',
	'powerpack-lite-for-elementor'               => 'PowerPack for Elementor',
	'powerpack-elements'                         => 'PowerPack for Elementor Pro',
	'royal-elementor-addons'                     => 'Royal Elementor Addons',
	'bdthemes-element-pack-lite'                 => 'Element Pack',
	'bdthemes-element-pack'                      => 'Element Pack Pro',
	'qi-addons-for-elementor'                    => 'Qi Addons',
	'ultimate_vc_addons'                         => 'Ultimate Addons for WPBakery',
	'templatera'                                 => 'Templatera',
	'supreme-modules-for-divi'                   => 'Divi Supreme Modules',
	'divi-pixel'                                 => 'Divi Pixel',
	'bb-ultimate-addon'                          => 'Ultimate Addons for Beaver Builder',
	'bbpowerpack'                                => 'PowerPack for Beaver Builder',
	'bb-powerpack-lite'                          => 'PowerPack for Beaver Builder',
);

add_action(
	'rest_api_init',
	static function (): void {
		register_rest_route(
			'arcnest/v1',
			'/check',
			array(
				'methods'             => 'POST',
				'callback'            => __NAMESPACE__ . '\\check',
				'permission_callback' => '__return_true',
				'args'                => array(
					'url' => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);
	}
);

/**
 * The address to test, or null: http(s) only, a public host (WordPress
 * refuses local and private addresses), no login details in it.
 *
 * @param string $raw What the visitor typed.
 */
function visitor_url( string $raw ): ?string {
	$raw = trim( $raw );
	if ( '' === $raw || strlen( $raw ) > 200 ) {
		return null;
	}
	if ( ! preg_match( '#^https?://#i', $raw ) ) {
		$raw = 'https://' . $raw;
	}
	$url   = esc_url_raw( $raw, array( 'http', 'https' ) );
	$parts = wp_parse_url( $url );
	if ( ! $url || empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || ! str_contains( $parts['host'], '.' ) ) {
		return null;
	}

	return wp_http_validate_url( $url ) ? $url : null;
}

/**
 * Count one use against a limit; false once it's reached.
 *
 * @param string $key    Transient name.
 * @param int    $limit  Uses allowed.
 * @param int    $period Seconds.
 */
function within_limit( string $key, int $limit, int $period ): bool {
	$count = (int) get_transient( $key );
	if ( $count >= $limit ) {
		return false;
	}
	set_transient( $key, $count + 1, $period );

	return true;
}

/**
 * Run the test (or return the kept result).
 *
 * @param \WP_REST_Request $request The request.
 * @return \WP_REST_Response|\WP_Error
 */
function check( \WP_REST_Request $request ) {
	$url = visitor_url( (string) $request->get_param( 'url' ) );
	if ( null === $url ) {
		return new \WP_Error( 'check_url', __( 'That doesnât look like a public website address. Try something like yourwebsite.com.', 'wp-elite' ), array( 'status' => 400 ) );
	}

	$kept_key = 'arcnest_check4_' . md5( untrailingslashit( strtolower( $url ) ) );
	$kept     = get_transient( $kept_key );
	if ( is_array( $kept ) ) {
		return rest_ensure_response( $kept );
	}

	$visitor = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	if ( ! within_limit( 'arcnest_check_v_' . md5( wp_salt() . $visitor ), PER_VISITOR, HOUR_IN_SECONDS ) ) {
		return new \WP_Error( 'check_busy', __( 'Youâve run a few tests already. Please try again in an hour.', 'wp-elite' ), array( 'status' => 429 ) );
	}
	if ( ! within_limit( 'arcnest_check_day_' . gmdate( 'Ymd' ), PER_DAY, DAY_IN_SECONDS ) ) {
		return new \WP_Error( 'check_busy', __( 'Our free checks are used up for today. Please try again tomorrow.', 'wp-elite' ), array( 'status' => 429 ) );
	}

	$html = homepage_html( $url );

	$query = array(
		'url'      => $url,
		'strategy' => 'mobile',
	);
	if ( defined( 'ARCNEST_PSI_KEY' ) && ARCNEST_PSI_KEY ) {
		$query['key'] = ARCNEST_PSI_KEY;
	}
	$api = 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed?' . http_build_query( $query ) . '&category=performance&category=accessibility';

	// The test takes 15â60 s.
	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 120 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- A long outside request, on purpose.
	}
	$response = wp_remote_get( $api, array( 'timeout' => 100 ) );
	$data     = is_wp_error( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );
	$lh       = is_array( $data ) ? ( $data['lighthouseResult'] ?? null ) : null;

	if ( ! is_array( $lh ) || ! isset( $lh['categories']['performance']['score'] ) ) {
		return new \WP_Error( 'check_failed', __( 'We couldnât test that site. Check the address, or try again in a minute.', 'wp-elite' ), array( 'status' => 502 ) );
	}

	$audits = $lh['audits'] ?? array();
	$result = array(
		'url'           => $url,
		'performance'   => (int) round( (float) $lh['categories']['performance']['score'] * 100 ),
		'accessibility' => isset( $lh['categories']['accessibility']['score'] ) ? (int) round( (float) $lh['categories']['accessibility']['score'] * 100 ) : null,
		'lcp'           => isset( $audits['largest-contentful-paint']['numericValue'] ) ? round( (float) $audits['largest-contentful-paint']['numericValue'] / 1000, 1 ) : null,
		'weight'        => isset( $audits['total-byte-weight']['numericValue'] ) ? (int) round( (float) $audits['total-byte-weight']['numericValue'] / 1024 ) : null,
		'field'         => field_data( $data ),
		'page'          => null === $html ? array( 'read' => false ) : page_findings( $html, $url ),
	);
	set_transient( $kept_key, $result, KEEP );

	return rest_ensure_response( $result );
}

/**
 * The page's HTML, or null if the site doesn't serve it to us (blocked,
 * error, not HTML). wp_safe_remote_get refuses local and private addresses.
 *
 * @param string $url The visitor's address.
 */
function homepage_html( string $url ): ?string {
	$response = wp_safe_remote_get(
		$url,
		array(
			'timeout'             => 15,
			'redirection'         => 3,
			'limit_response_size' => 3 * MB_IN_BYTES,
			'user-agent'          => 'Mozilla/5.0 (compatible; ArcnestSiteCheck/1.0; +https://arcnest.dev/)',
			'headers'             => array( 'Accept' => 'text/html' ),
		)
	);
	if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
		return null;
	}
	$body = (string) wp_remote_retrieve_body( $response );

	return str_contains( strtolower( substr( $body, 0, 5000 ) ), '<html' ) || str_contains( strtolower( $body ), '<body' ) ? $body : null;
}

/**
 * Google's real-visitor data from a PageSpeed response: the page's own if it
 * has enough visitors, else the whole site's. Passes = every Core Web Vital
 * Google has a value for is "good" (LCP and CLS needed).
 *
 * @param array<string,mixed>|null $data PageSpeed response.
 * @return array{scope:string,passes:bool,failing:list<string>,lcp:float|null}|null
 */
function field_data( ?array $data ): ?array {
	if ( ! is_array( $data ) ) {
		return null;
	}
	$page = $data['loadingExperience'] ?? array();
	$site = $data['originLoadingExperience'] ?? array();
	if ( ! empty( $page['metrics'] ) && empty( $page['origin_fallback'] ) ) {
		$scope = 'page';
		$use   = $page;
	} elseif ( ! empty( $site['metrics'] ) ) {
		$scope = 'site';
		$use   = $site;
	} else {
		return null;
	}

	$metrics = $use['metrics'];
	$lcp     = $metrics['LARGEST_CONTENTFUL_PAINT_MS'] ?? null;
	$cls     = $metrics['CUMULATIVE_LAYOUT_SHIFT_SCORE'] ?? null;
	if ( ! is_array( $lcp ) || ! is_array( $cls ) ) {
		return null;
	}
	$failing = array();
	foreach (
		array(
			'LARGEST_CONTENTFUL_PAINT_MS'   => 'lcp',
			'INTERACTION_TO_NEXT_PAINT'     => 'inp',
			'CUMULATIVE_LAYOUT_SHIFT_SCORE' => 'cls',
		) as $name => $short
	) {
		if ( isset( $metrics[ $name ]['category'] ) && 'FAST' !== $metrics[ $name ]['category'] ) {
			$failing[] = $short;
		}
	}

	return array(
		'scope'   => $scope,
		'passes'  => ! $failing,
		'failing' => $failing,
		'lcp'     => isset( $lcp['percentile'] ) ? round( (float) $lcp['percentile'] / 1000, 1 ) : null,
	);
}

/**
 * What a page's HTML loads: page builder, builder add-ons, libraries loaded
 * from two or more places, and script and stylesheet files listed (the
 * counts our 53-site study used).
 *
 * @param string $html The page's HTML.
 * @param string $url  Its address (for relative links).
 * @return array{read:bool,WordPress:bool,builders:list<string>,addons:list<string>,twice:list<array{name:string,sources:int}>,scripts:int,styles:int}
 */
function page_findings( string $html, string $url ): array {
	// Only the tags (not the words on the page or in links' text): a site
	// that writes about Elementor isn't built with it. Each builder by its
	// own files or the classes it puts on the page.
	preg_match_all( '#<[a-z][^>]*>#i', $html, $m );
	$tags     = implode( "\n", $m[0] );
	$builders = array();
	foreach (
		array(
			'Elementor'      => '#/wp-content/plugins/elementor(?:-pro)?/|data-elementor-type|class=["\'][^"\']*\belementor-(?:section|element|widget|kit-\d)#i',
			'Divi'           => '#/wp-content/themes/Divi/|/wp-content/plugins/divi-builder/|class=["\'][^"\']*\bet_pb_(?:section|row|module)#i',
			'WPBakery'       => '#/wp-content/plugins/js_composer|class=["\'][^"\']*\b(?:vc_row|wpb_row|wpb_wrapper)\b#i',
			'Beaver Builder' => '#/wp-content/plugins/(?:bb-plugin|beaver-builder-lite-version)/|class=["\'][^"\']*\bfl-builder-content#i',
			'Bricks'         => '#/wp-content/themes/bricks/|class=["\'][^"\']*\bbrxe-#i',
			'Oxygen'         => '#/wp-content/plugins/oxygen/|class=["\'][^"\']*\bct-section\b#i',
		) as $name => $pattern
	) {
		if ( preg_match( $pattern, $tags ) ) {
			$builders[] = $name;
		}
	}

	preg_match_all( '#wp-content/plugins/([^/"\'?]+)/#i', $html, $m );
	$addons = array();
	foreach ( array_unique( array_map( 'strtolower', $m[1] ) ) as $slug ) {
		if ( in_array( $slug, BUILDER_CORE, true ) ) {
			continue;
		}
		if ( isset( ADDON_NAMES[ $slug ] ) ) {
			$addons[] = ADDON_NAMES[ $slug ];
		} elseif ( preg_match( '/elementor|^jet-|divi|vc[-_]addons|wpbakery|^bb-|beaver/', $slug ) ) {
			$addons[] = ucwords( str_replace( array( '-', '_' ), ' ', $slug ) );
		}
	}

	preg_match_all( '#(?:src|href)=["\']([^"\']+)["\']#i', $html, $m );
	$assets = array_filter( $m[1], static fn( string $a ): bool => (bool) preg_match( '#\.(?:js|css)(?:\?|$)#i', $a ) );
	$host   = (string) wp_parse_url( $url, PHP_URL_HOST );
	$origin = static function ( string $a ) use ( $host ): string {
		if ( preg_match( '#wp-content/(plugins|themes)/([^/]+)#i', $a, $p ) ) {
			return $p[1] . ':' . strtolower( $p[2] );
		}
		$h = wp_parse_url( $a, PHP_URL_HOST );

		return is_string( $h ) ? strtolower( $h ) : $host;
	};
	$twice  = array();
	foreach (
		array(
			'Icon set (Font Awesome)' => '/font-?awesome/i',
			'Slider code'             => '/swiper|slick|owl[.-]carousel|flexslider|revslider/i',
		) as $name => $pattern
	) {
		$sources = count( array_unique( array_map( $origin, preg_grep( $pattern, $assets ) ) ) );
		if ( $sources > 1 ) {
			$twice[] = array(
				'name'    => $name,
				'sources' => $sources,
			);
		}
	}
	$recaptcha = preg_match_all( '#recaptcha/(?:api|enterprise)\.js#', $html );
	if ( $recaptcha > 1 ) {
		$twice[] = array(
			'name'    => 'Google reCAPTCHA',
			'sources' => $recaptcha,
		);
	}

	return array(
		'read'      => true,
		'wordpress' => str_contains( $html, 'wp-content' ) || str_contains( $html, 'wp-includes' ),
		'builders'  => $builders,
		'addons'    => array_values( array_unique( $addons ) ),
		'twice'     => $twice,
		'scripts'   => (int) preg_match_all( '#<script\b[^>]*\bsrc=#i', $html ),
		'styles'    => (int) preg_match_all( '#<link\b[^>]*rel=["\']?stylesheet#i', $html ),
	);
}
