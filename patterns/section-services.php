<?php
/**
 * Title: Services
 * Slug: wp-elite/section-services
 * Categories: wp-elite, featured
 * Keywords: services, doors, cards, design, rebuild, care, white-label
 * Description: "Everything your website needs": the heading beside a line, then two doors by situation ("Need a new website?" → Design & build, "Stuck on a slow page builder?" → Rebuild), side by side from tablets, with dashed lines down into a purple band (both lead to Care plans), then two slim lines: a quick speed fix (Speed fix) and agencies (White-label). Every card is clickable and they rise in one by one. Section class elite-section--services, ID services.
 *
 * @package WpElite
 */

/**
 * Print an Elite Button block (its attributes JSON-encoded) with an arrow.
 *
 * @param string $text       Button text.
 * @param string $url        Link.
 * @param string $class_name Block class.
 */
$wp_elite_service_button = static function ( string $text, string $url, string $class_name ): void {
	echo '<!-- wp:elite/button ' . wp_json_encode(
		array(
			'text'      => $text,
			'link'      => array( 'url' => $url ),
			'iconEnd'   => 'arrow-right',
			'className' => $class_name,
		),
		JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
	) . ' /-->'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Block attributes, JSON-encoded.
};

/**
 * One door: a card for a visitor's situation (the question beside an icon,
 * the service, one line and the link; the whole card is clickable).
 *
 * @param array{icon: string, ask: string, title: string, text: string, link: string, url: string} $card The card.
 */
$wp_elite_service = static function ( array $card ) use ( $wp_elite_service_button ): void {
	?>
<!-- wp:elite/div {"className":"elite-div--service"} -->
<div class="elite-div elite-div--service"><div class="div-inner"><!-- wp:elite/div {"className":"elite-div--service-top"} -->
<div class="elite-div elite-div--service-top"><div class="div-inner"><!-- wp:elite/icon {"icon":"<?php echo esc_attr( $card['icon'] ); ?>","size":{"desktop":24}} /-->

<!-- wp:elite/paragraph {"className":"elite-paragraph--service-ask"} -->
<p class="elite-paragraph elite-paragraph--service-ask"><?php echo esc_html( $card['ask'] ); ?></p>
<!-- /wp:elite/paragraph --></div></div>
<!-- /wp:elite/div -->

<!-- wp:elite/heading {"level":3,"textStyle":"title-3"} -->
<h3 class="elite-heading" style="font-family:var(--text-title-3-font-family);font-size:var(--text-title-3-font-size);font-weight:var(--text-title-3-font-weight);line-height:var(--text-title-3-line-height);letter-spacing:var(--text-title-3-letter-spacing);text-transform:var(--text-title-3-text-transform)"><?php echo esc_html( $card['title'] ); ?></h3>
<!-- /wp:elite/heading -->

<!-- wp:elite/paragraph {"className":"elite-paragraph--service-text"} -->
<p class="elite-paragraph elite-paragraph--service-text"><?php echo esc_html( $card['text'] ); ?></p>
<!-- /wp:elite/paragraph -->

	<?php $wp_elite_service_button( $card['link'], $card['url'], 'elite-button--service-link' ); ?>
</div></div>
<!-- /wp:elite/div -->
	<?php
};
?>
<!-- wp:elite/section {"label":"Services","anchor":"services","className":"elite-section--services"} -->
<section class="elite-section alignfull elite-section--services" id="services"><div class="section-inner"><div class="container"><!-- wp:elite/row {"className":"elite-row--services-head"} -->
<div class="elite-row row elite-row--services-head"><!-- wp:elite/column {"size":{"mobile":{"width":12},"laptop":{"width":7}}} -->
<div class="elite-column col-12 col-lg-7"><div class="column-inner"><!-- wp:elite/paragraph {"textStyle":"eyebrow","className":"elite-paragraph--eyebrow"} -->
<p class="elite-paragraph elite-paragraph--eyebrow" style="font-family:var(--text-eyebrow-font-family);font-size:var(--text-eyebrow-font-size);font-weight:var(--text-eyebrow-font-weight);line-height:var(--text-eyebrow-line-height);letter-spacing:var(--text-eyebrow-letter-spacing);text-transform:var(--text-eyebrow-text-transform)"><?php esc_html_e( 'Services', 'wp-elite' ); ?></p>
<!-- /wp:elite/paragraph -->

<!-- wp:elite/heading {"textStyle":"title-2"} -->
<h2 class="elite-heading" style="font-family:var(--text-title-2-font-family);font-size:var(--text-title-2-font-size);font-weight:var(--text-title-2-font-weight);line-height:var(--text-title-2-line-height);letter-spacing:var(--text-title-2-letter-spacing);text-transform:var(--text-title-2-text-transform)"><?php esc_html_e( 'Everything your website needs, from first design to every update after', 'wp-elite' ); ?><span class="elite-span elite-span--dot">.</span></h2>
<!-- /wp:elite/heading --></div></div>
<!-- /wp:elite/column -->

<!-- wp:elite/column {"size":{"mobile":{"width":12},"laptop":{"width":4,"offset":1}}} -->
<div class="elite-column col-12 col-lg-4 offset-lg-1"><div class="column-inner"><!-- wp:elite/paragraph {"textStyle":"lead","className":"elite-paragraph--services-lead"} -->
<p class="elite-paragraph elite-paragraph--services-lead" style="font-family:var(--text-lead-font-family);font-size:var(--text-lead-font-size);font-weight:var(--text-lead-font-weight);line-height:var(--text-lead-line-height);letter-spacing:var(--text-lead-letter-spacing);text-transform:var(--text-lead-text-transform)"><?php esc_html_e( 'Fixed scope and a fixed price, agreed before we start. You review every step on a private staging site.', 'wp-elite' ); ?></p>
<!-- /wp:elite/paragraph --></div></div>
<!-- /wp:elite/column --></div>
<!-- /wp:elite/row -->

<!-- wp:elite/div {"className":"elite-div--services-grid"} -->
<div class="elite-div elite-div--services-grid"><div class="div-inner"><!-- wp:elite/div {"className":"elite-div--services-doors"} -->
<div class="elite-div elite-div--services-doors"><div class="div-inner">
<?php
$wp_elite_service(
	array(
		'icon'  => 'layers',
		'ask'   => __( 'Need a new website?', 'wp-elite' ),
		'title' => __( 'Design & build', 'wp-elite' ),
		'text'  => __( 'We plan, design and build a site around how your customers buy, with lead capture, booking and tracking set up.', 'wp-elite' ),
		'link'  => __( 'See design & build', 'wp-elite' ),
		'url'   => '/design-and-build/',
	)
);
echo "\n\n";
$wp_elite_service(
	array(
		'icon'  => 'refresh',
		'ask'   => __( 'Stuck on a slow page builder?', 'wp-elite' ),
		'title' => __( 'Rebuild without a page builder', 'wp-elite' ),
		'text'  => __( 'Keep your design, lose Elementor, Divi or WPBakery. Same look on WordPress’s own editor: faster, with nothing to renew.', 'wp-elite' ),
		'link'  => __( 'Rebuild your site', 'wp-elite' ),
		'url'   => '/rebuild/',
	)
);
?>
</div></div>
<!-- /wp:elite/div -->

<!-- wp:elite/div {"className":"elite-div--service elite-div--service-care"} -->
<div class="elite-div elite-div--service elite-div--service-care"><div class="div-inner"><!-- wp:elite/icon {"icon":"shield-check","size":{"desktop":24}} /-->

<!-- wp:elite/div {"className":"elite-div--service-body"} -->
<div class="elite-div elite-div--service-body"><div class="div-inner"><!-- wp:elite/paragraph {"textStyle":"eyebrow","className":"elite-paragraph--eyebrow"} -->
<p class="elite-paragraph elite-paragraph--eyebrow" style="font-family:var(--text-eyebrow-font-family);font-size:var(--text-eyebrow-font-size);font-weight:var(--text-eyebrow-font-weight);line-height:var(--text-eyebrow-line-height);letter-spacing:var(--text-eyebrow-letter-spacing);text-transform:var(--text-eyebrow-text-transform)"><?php esc_html_e( 'After launch, either way', 'wp-elite' ); ?></p>
<!-- /wp:elite/paragraph -->

<!-- wp:elite/heading {"level":3,"textStyle":"title-3"} -->
<h3 class="elite-heading" style="font-family:var(--text-title-3-font-family);font-size:var(--text-title-3-font-size);font-weight:var(--text-title-3-font-weight);line-height:var(--text-title-3-line-height);letter-spacing:var(--text-title-3-letter-spacing);text-transform:var(--text-title-3-text-transform)"><?php esc_html_e( 'Then we keep it fast with a care plan', 'wp-elite' ); ?></h3>
<!-- /wp:elite/heading -->

<!-- wp:elite/paragraph {"className":"elite-paragraph--service-text"} -->
<p class="elite-paragraph elite-paragraph--service-text"><?php esc_html_e( 'Updates, backups, uptime and speed checks, plus content edits each month. Stop any time: your site keeps working without us.', 'wp-elite' ); ?></p>
<!-- /wp:elite/paragraph --></div></div>
<!-- /wp:elite/div -->

<?php $wp_elite_service_button( __( 'See care plans', 'wp-elite' ), '/care-plans/', 'elite-button--primary' ); ?>
</div></div>
<!-- /wp:elite/div -->

<!-- wp:elite/div {"className":"elite-div--service elite-div--service-agency"} -->
<div class="elite-div elite-div--service elite-div--service-agency"><div class="div-inner"><!-- wp:elite/icon {"icon":"zap","size":{"desktop":18}} /-->

<!-- wp:elite/paragraph {"className":"elite-paragraph--service-agency"} -->
<p class="elite-paragraph elite-paragraph--service-agency"><strong><?php esc_html_e( 'Just need it faster?', 'wp-elite' ); ?></strong> <?php esc_html_e( 'We fix slow WordPress sites for a fixed $790, page builder and all.', 'wp-elite' ); ?></p>
<!-- /wp:elite/paragraph -->

<?php $wp_elite_service_button( __( 'See the speed fix', 'wp-elite' ), '/speed-fix/', 'elite-button--service-link' ); ?>
</div></div>
<!-- /wp:elite/div -->

<!-- wp:elite/div {"className":"elite-div--service elite-div--service-agency"} -->
<div class="elite-div elite-div--service elite-div--service-agency"><div class="div-inner"><!-- wp:elite/icon {"icon":"users","size":{"desktop":18}} /-->

<!-- wp:elite/paragraph {"className":"elite-paragraph--service-agency"} -->
<p class="elite-paragraph elite-paragraph--service-agency"><strong><?php esc_html_e( 'Agency?', 'wp-elite' ); ?></strong> <?php esc_html_e( 'We build your Figma designs as fast WordPress sites, under your brand.', 'wp-elite' ); ?></p>
<!-- /wp:elite/paragraph -->

<?php $wp_elite_service_button( __( 'Partner with us', 'wp-elite' ), '/white-label/', 'elite-button--service-link' ); ?>
</div></div>
<!-- /wp:elite/div --></div></div>
<!-- /wp:elite/div --></div></div></section>
<!-- /wp:elite/section -->
