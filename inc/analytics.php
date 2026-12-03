<?php
/**
 * Google Analytics 4, only after the visitor agrees.
 *
 * Off until the Measurement ID is saved:
 * `wp option update arcnest_ga4_id G-XXXXXXXXXX` (empty or deleted = off).
 * Then every page gets a small consent card (markup here, styles and
 * behaviour in assets/layout/footer/: consent.scss, view.js). Nothing from
 * Google loads until "Accept"; the choice is kept in the browser, and the
 * footer's "Cookie settings" link opens the card again. Logged-in users
 * never see it and are never counted.
 *
 * Events sent after consent (view.js): generate_lead (a contact form sent,
 * with service and from_page so enquiries can be split by page),
 * book_call (a click to the booking page), site_check (the home page check).
 *
 * @package WpElite
 */

declare( strict_types = 1 );

namespace WpElite\Site\Analytics;

/**
 * The saved Measurement ID, or '' when analytics is off.
 */
function measurement_id(): string {
	$id = strtoupper( trim( (string) get_option( 'arcnest_ga4_id', '' ) ) );

	return preg_match( '/^G-[A-Z0-9]{4,16}$/', $id ) ? $id : '';
}

/**
 * Whether this visitor may be asked (and counted).
 */
function enabled(): bool {
	return '' !== measurement_id() && ! is_user_logged_in() && ! is_admin();
}

/**
 * The consent card, hidden until the script shows it.
 */
function print_consent(): void {
	if ( ! enabled() ) {
		return;
	}
	$privacy = get_privacy_policy_url() ? get_privacy_policy_url() : home_url( '/privacy-policy/' );
	?>
<div class="site-consent" id="site-consent" data-ga="<?php echo esc_attr( measurement_id() ); ?>" role="dialog" aria-modal="false" aria-labelledby="site-consent-title" hidden>
	<p class="site-consent__title" id="site-consent-title"><?php esc_html_e( 'Can we count your visit?', 'wp-elite' ); ?></p>
	<p class="site-consent__text"><?php esc_html_e( 'We’d like to use Google Analytics cookies to see which pages help visitors. Nothing loads unless you accept.', 'wp-elite' ); ?> <a href="<?php echo esc_url( $privacy ); ?>"><?php esc_html_e( 'Privacy policy', 'wp-elite' ); ?></a></p>
	<div class="site-consent__actions">
		<button type="button" class="site-consent__button site-consent__button--accept" data-consent="granted"><?php esc_html_e( 'Accept', 'wp-elite' ); ?></button>
		<button type="button" class="site-consent__button" data-consent="denied"><?php esc_html_e( 'No thanks', 'wp-elite' ); ?></button>
	</div>
</div>
	<?php
}
add_action( 'wp_footer', __NAMESPACE__ . '\\print_consent' );

/**
 * Let the browser connect to Google early, only for visitors who may load it.
 *
 * @param array<int, string|array<string, string>> $urls          URLs.
 * @param string                                   $relation_type Hint type.
 * @return array<int, string|array<string, string>>
 */
function resource_hints( array $urls, string $relation_type ): array {
	if ( 'dns-prefetch' === $relation_type && enabled() ) {
		$urls[] = 'https://www.googletagmanager.com';
	}

	return $urls;
}
add_filter( 'wp_resource_hints', __NAMESPACE__ . '\\resource_hints', 10, 2 );
