<?php
/**
 * Title: Speed fix page
 * Slug: wp-elite/page-speed-fix
 * Categories: wp-elite, featured
 * Keywords: service, speed, core web vitals, pagespeed, optimization, slow
 * Description: The Speed fix service page: hero with Google's three Core Web Vitals targets, signs a site needs it, what's included (nine items), how it works (four steps), a speed fix vs rebuild table, the free speed check, questions, other services and the closing call to action.
 * Post Types: page
 *
 * @package WpElite
 */

use WpElite\Patterns as P;

P\service_hero(
	array(
		'crumb'     => __( 'Speed fix', 'wp-elite' ),
		'eyebrow'   => __( 'WordPress speed fix', 'wp-elite' ),
		'title'     => __( 'Make your WordPress site fast.', 'wp-elite' ),
		'highlight' => __( 'Keep everything else.', 'wp-elite' ),
		'lead'      => __( 'We find what slows your site down and fix it: images, caching, scripts, fonts and plugins. Your design, content and page builder stay as they are. You get a before-and-after report from Google’s own tests.', 'wp-elite' ),
		'buttons'   => array(
			array( __( 'Fix my site’s speed', 'wp-elite' ), '/contact/?service=speed-fix', 'elite-button--secondary', 'arrow-right' ),
			array( __( 'Test your site free', 'wp-elite' ), '#check', 'elite-button--outline' ),
		),
		'price'     => array( __( '$790 fixed', 'wp-elite' ), __( 'for up to 10 page templates. Founding price: $490 for our first 3 clients.', 'wp-elite' ) ),
		'card'      => __( 'What Google checks on phones', 'wp-elite' ),
		'dark'      => true,
		'rows'      => array(
			array( '2.5s', __( 'Main content shown', 'wp-elite' ), __( 'Largest Contentful Paint: under 2.5 s counts as good', 'wp-elite' ), true ),
			array( '0.2s', __( 'Quick response to taps', 'wp-elite' ), __( 'Interaction to Next Paint: under 0.2 s (200 ms) counts as good', 'wp-elite' ), true ),
			array( '0.1', __( 'Nothing jumps around', 'wp-elite' ), __( 'Cumulative Layout Shift: under 0.1 counts as good', 'wp-elite' ), true ),
		),
	)
);

P\signs(
	__( 'Signs it needs a fix', 'wp-elite' ),
	__( 'The site works. It’s just slow', 'wp-elite' ),
	array(
		array( __( 'Search Console flags it', 'wp-elite' ), __( 'Core Web Vitals show pages as “Poor” or “Need improvement” on mobile.', 'wp-elite' ) ),
		array( __( 'PageSpeed shows red on phones', 'wp-elite' ), __( 'A low mobile score, with the main image or heading appearing late.', 'wp-elite' ) ),
		array( __( 'It got slower over time', 'wp-elite' ), __( 'Plugins, tracking scripts and large images added one at a time, for years.', 'wp-elite' ) ),
		array( __( 'A rebuild isn’t the plan', 'wp-elite' ), __( 'The design works and your team knows the builder. You just want it faster.', 'wp-elite' ) ),
	)
);

P\included(
	__( 'What’s included', 'wp-elite' ),
	__( 'Every common cause of a slow site, checked and fixed', 'wp-elite' ),
	__( 'We measure first and fix what matters most for your site, then measure again so you can see what changed.', 'wp-elite' ),
	array(
		array( 'search', __( 'Speed audit', 'wp-elite' ), __( 'Every template tested with Google’s tools and your real-visitor data, so the biggest problems are fixed first.', 'wp-elite' ) ),
		array( 'image', __( 'Images', 'wp-elite' ), __( 'Compressed, in modern formats, sized for each screen, and loaded only when they’re about to be seen.', 'wp-elite' ) ),
		array( 'zap', __( 'Caching', 'wp-elite' ), __( 'Page and browser caching set up with your host’s tools, then tested so forms and carts still work.', 'wp-elite' ) ),
		array( 'layers', __( 'Scripts and styles', 'wp-elite' ), __( 'Non-essential scripts delayed, and unused code kept off the pages that don’t need it.', 'wp-elite' ) ),
		array( 'file-text', __( 'Fonts', 'wp-elite' ), __( 'Served from your own site, trimmed to the styles you use, and loaded without hiding your text.', 'wp-elite' ) ),
		array( 'sliders', __( 'Page builder settings', 'wp-elite' ), __( 'Elementor, Divi or WPBakery’s own performance options switched on and checked page by page.', 'wp-elite' ) ),
		array( 'trash', __( 'Plugin review', 'wp-elite' ), __( 'Unused and duplicate plugins removed, with your OK on each one.', 'wp-elite' ) ),
		array( 'refresh', __( 'Database clean-up', 'wp-elite' ), __( 'Old revisions, expired data and leftovers from removed plugins cleared out.', 'wp-elite' ) ),
		array( 'trending-up', __( 'Before-and-after report', 'wp-elite' ), __( 'Scores, load times and page weight for every template, measured before and after.', 'wp-elite' ) ),
	)
);

P\steps(
	__( 'How it works', 'wp-elite' ),
	__( 'Your live site stays up the whole time', 'wp-elite' ),
	__( 'We work on a private copy and change your live site only after you’ve seen the results.', 'wp-elite' ),
	array(
		array( __( 'Audit', 'wp-elite' ), __( 'We measure every template and list what slows it down. If hosting or the builder is the real limit, we tell you now.', 'wp-elite' ) ),
		array( __( 'Fix', 'wp-elite' ), __( 'We back up your site and make the changes on a private copy, one at a time, testing as we go.', 'wp-elite' ) ),
		array( __( 'Check', 'wp-elite' ), __( 'You review the copy on your own phone and computer, with the new scores beside the old ones.', 'wp-elite' ) ),
		array( __( 'Go live', 'wp-elite' ), __( 'We apply the changes to your live site, test forms and checkout again, and send your report.', 'wp-elite' ) ),
	)
);

// Speed fix or rebuild: label, speed fix, rebuild.
$wp_elite_rows = array(
	array( __( 'Price', 'wp-elite' ), __( '$790 fixed (up to 10 templates)', 'wp-elite' ), __( 'From $3,500 (up to 6 templates)', 'wp-elite' ) ),
	array( __( 'Your page builder', 'wp-elite' ), __( 'Stays', 'wp-elite' ), __( 'Replaced by WordPress’s own editor', 'wp-elite' ) ),
	array( __( 'Yearly builder licence', 'wp-elite' ), __( 'Still renews', 'wp-elite' ), __( 'None', 'wp-elite' ) ),
	array( __( 'Time to finish', 'wp-elite' ), __( 'Days', 'wp-elite' ), __( 'Weeks', 'wp-elite' ) ),
	array( __( 'Best when', 'wp-elite' ), __( 'The site works and you want it faster now', 'wp-elite' ), __( 'The builder is the problem, or you’re redesigning anyway', 'wp-elite' ) ),
);
$wp_elite_body = '';
foreach ( $wp_elite_rows as $wp_elite_row ) {
	$wp_elite_body .= '<tr><td>' . esc_html( $wp_elite_row[0] ) . '</td><td>' . esc_html( $wp_elite_row[1] ) . '</td><td>' . esc_html( $wp_elite_row[2] ) . '</td></tr>';
}
P\section_open( __( 'Speed fix or rebuild', 'wp-elite' ), 'elite-section--service-compare' );
?>
<!-- wp:table {"className":"core-table--compare"} -->
<figure class="wp-block-table core-table--compare"><table class="has-fixed-layout"><thead><tr><th></th><th><?php esc_html_e( 'Speed fix', 'wp-elite' ); ?></th><th><?php esc_html_e( 'Rebuild', 'wp-elite' ); ?></th></tr></thead><tbody><?php echo $wp_elite_body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?></tbody></table><figcaption class="wp-element-caption"><?php esc_html_e( 'Not sure which one your site needs? Send us the address and we’ll tell you.', 'wp-elite' ); ?></figcaption></figure>
<!-- /wp:table -->
<?php P\section_close(); ?>
<!-- wp:pattern {"slug":"wp-elite/section-check"} /-->

<?php
P\faq(
	array(
		array( __( 'How much does a speed fix cost?', 'wp-elite' ), __( '$790, fixed, for a site with up to 10 page templates. A template is a unique page layout; pages that share one count once. Online shops on WooCommerce start at $1,190, because the cart and checkout need more testing. We can quote in pounds (£620) or Australian dollars (A$1,190). Our first three speed-fix clients pay $490, in return for a short review and permission to publish the results as a case study.', 'wp-elite' ) ),
		array( __( 'Do you guarantee a PageSpeed score?', 'wp-elite' ), __( 'No one honestly can: scores move between runs, and some things, like your hosting or a chat widget, sit outside the site. We guarantee the work: every fix listed, tested and measured before and after. If hosting or the page builder is the real limit, we tell you after the audit, before we start the fix.', 'wp-elite' ) ),
		array( __( 'Do I have to change my page builder?', 'wp-elite' ), __( 'No. The speed fix keeps Elementor, Divi or WPBakery and your design as they are. If the builder itself is what holds the site back, we’ll say so, and a rebuild is the bigger fix.', 'wp-elite' ), array( __( 'Compare:', 'wp-elite' ), __( 'rebuild without a page builder', 'wp-elite' ), '/rebuild/' ) ),
		array( __( 'When will Google show the improvement?', 'wp-elite' ), __( 'PageSpeed shows the new lab score the same day. Google’s real-visitor data, the Core Web Vitals in Search Console, is an average of the last 28 days, so the full change shows there about four weeks later.', 'wp-elite' ) ),
		array( __( 'Could the changes break something?', 'wp-elite' ), __( 'We back up the site first, work on a private copy, and test forms, menus and checkout before and after. If something we changed causes a problem within 30 days, we fix it free.', 'wp-elite' ) ),
		array( __( 'What access do you need?', 'wp-elite' ), __( 'An administrator login for WordPress and, ideally, access to your hosting for caching and the private copy. Remove both when we’re done.', 'wp-elite' ) ),
		array( __( 'How do we keep it fast afterwards?', 'wp-elite' ), __( 'New plugins, images and tracking scripts slow sites down again over time. Our care plans check Core Web Vitals every month and fix problems before they show in Google.', 'wp-elite' ), array( __( 'See', 'wp-elite' ), __( 'care plans', 'wp-elite' ), '/care-plans/' ) ),
	)
);

P\related( 'speed-fix' );

P\cta(
	__( 'Same site.', 'wp-elite' ),
	__( 'Just faster.', 'wp-elite' ),
	__( 'Send us your site’s address. We’ll measure it and confirm the fixed price before we start.', 'wp-elite' ),
	array(
		array( __( 'Fix my site’s speed', 'wp-elite' ), '/contact/?service=speed-fix', 'elite-button--primary' ),
		array( __( 'Book a 30-minute call', 'wp-elite' ), P\BOOKING_URL, 'elite-button--ghost' ),
	)
);
