<?php
/**
 * "Check your site" (inc/site-check.php): what a page's HTML loads, and
 * Google's real-visitor verdict. Run by run.php.
 *
 * @package WpElite
 */

use function WpElite\Site\Check\field_data;
use function WpElite\Site\Check\page_findings;

// phpcs:disable WordPress.WP.EnqueuedResources -- Sample HTML to read, not output.
$wp_elite_html = '<html><head>'
	. '<link rel="stylesheet" href="https://shop.example.com/wp-content/plugins/elementor/assets/css/frontend.min.css?ver=3">'
	. '<link rel="stylesheet" href="/wp-content/plugins/elementor/assets/lib/font-awesome/css/all.min.css">'
	. '<link rel=\'stylesheet\' href="/wp-content/plugins/essential-addons-for-elementor-lite/assets/front-end/css/view.css">'
	. '<link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.15.4/css/all.css">'
	. '<link rel="preload" href="/wp-content/themes/hello/fonts/a.woff2">'
	. '<script src="/wp-content/plugins/elementor/assets/lib/swiper/swiper.min.js"></script>'
	. '<script src="/wp-content/plugins/ooohboi-steroids-for-elementor/x.js"></script>'
	. '<script src="/wp-content/plugins/contact-form-7/includes/js/index.js"></script>'
	. '<script src="https://www.google.com/recaptcha/api.js?render=x"></script>'
	. '</head><body class="elementor-page"></body></html>';
// phpcs:enable
$wp_elite_page = page_findings( $wp_elite_html, 'https://shop.example.com/' );

$wp_elite_check( 'Check: finds the builder', array( 'Elementor' ), $wp_elite_page['builders'] );
$wp_elite_check( 'Check: names known add-ons, spells out others, skips ordinary plugins', array( 'Essential Addons for Elementor', 'Ooohboi Steroids For Elementor' ), $wp_elite_page['addons'] );
$wp_elite_check(
	'Check: an icon set from two places is flagged; one slider and one reCAPTCHA are not',
	array(
		array(
			'name'    => 'Icon set (Font Awesome)',
			'sources' => 2,
		),
	),
	$wp_elite_page['twice']
);
$wp_elite_check( 'Check: counts script files', 4, $wp_elite_page['scripts'] );
$wp_elite_check( 'Check: counts stylesheets (not preloads)', 4, $wp_elite_page['styles'] );
$wp_elite_check( 'Check: knows it is WordPress', true, $wp_elite_page['wordpress'] );
$wp_elite_check(
	'Check: a site that writes about Elementor (text, links, captions) is not an Elementor site',
	array(),
	page_findings(
		'<html><body class="home"><p>Keep your design, lose Elementor, Divi or WPBakery.</p>'
		. '<a href="/blog/is-elementor-slowing-your-site-down/">Is Elementor slow?</a>'
		. '<a href="https://httparchive.org/reports/techreport/tech?tech=Elementor,Gutenberg">data</a>'
		. '<figcaption>Prices from elementor.com</figcaption><p>No et_pb_ or vc_row here.</p></body></html>',
		'https://arcnest.example/'
	)['builders']
);
$wp_elite_check( 'Check: Divi found by its classes', array( 'Divi' ), page_findings( '<div class="et_pb_section et_pb_section_0">x</div>', 'https://d.example/' )['builders'] );
$wp_elite_check( 'Check: a plain site has no builder', array(), page_findings( '<html><body><p>Hi</p></body></html>', 'https://a.example/' )['builders'] );

$wp_elite_metric = static fn( string $category, int $p ): array => array(
	'category'   => $category,
	'percentile' => $p,
);
$wp_elite_check(
	'Check: the page’s own real-visitor data is used when it has enough',
	array(
		'scope'   => 'page',
		'passes'  => false,
		'failing' => array( 'lcp' ),
		'lcp'     => 3.7,
	),
	field_data(
		array(
			'loadingExperience' => array(
				'metrics' => array(
					'LARGEST_CONTENTFUL_PAINT_MS'   => $wp_elite_metric( 'AVERAGE', 3700 ),
					'CUMULATIVE_LAYOUT_SHIFT_SCORE' => $wp_elite_metric( 'FAST', 2 ),
					'INTERACTION_TO_NEXT_PAINT'     => $wp_elite_metric( 'FAST', 120 ),
				),
			),
		)
	)
);
$wp_elite_check(
	'Check: falls back to the whole site, and passes when all are good',
	array(
		'scope'   => 'site',
		'passes'  => true,
		'failing' => array(),
		'lcp'     => 1.9,
	),
	field_data(
		array(
			'loadingExperience'       => array(
				'origin_fallback' => true,
				'metrics'         => array( 'LARGEST_CONTENTFUL_PAINT_MS' => $wp_elite_metric( 'FAST', 1900 ) ),
			),
			'originLoadingExperience' => array(
				'metrics' => array(
					'LARGEST_CONTENTFUL_PAINT_MS'   => $wp_elite_metric( 'FAST', 1900 ),
					'CUMULATIVE_LAYOUT_SHIFT_SCORE' => $wp_elite_metric( 'FAST', 1 ),
				),
			),
		)
	)
);
$wp_elite_check( 'Check: no real-visitor data → null', null, field_data( array( 'loadingExperience' => array() ) ) );
