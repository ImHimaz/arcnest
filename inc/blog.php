<?php
/**
 * The blog (the Blog page's Elite Posts list with class elite-posts--blog;
 * styles in assets/sections/blog/) and its articles.
 *
 * - A new post starts with the blocks of the "Article" pattern (Patterns in
 *   the CMS, not synced), so its layout is edited there, not in the theme.
 * - A cover for each card: the post's featured image when it has one,
 *   otherwise a block of colour with the post's cover figure ("4.6 s") and
 *   cover line, set in the "Card cover" box beside the editor. Without a
 *   figure, the cover shows the post's category.
 * - On the blog's first page, unfiltered, the list gets `is-front`: its
 *   first card is the large one, and the free site check sits in the grid
 *   after the fourth card (or after the last, with fewer).
 *
 * @package WpElite
 */

declare( strict_types = 1 );

namespace WpElite\Site\Blog;

use EliteBlocks\Filters;

/** Post meta: the cover's figure and line. */
const FIGURE = 'arcnest_cover_figure';
const LINE   = 'arcnest_cover_line';

/** The list's class (Elite Posts) and the featured image's class in its card. */
const LIST_CLASS  = 'elite-posts--blog';
const COVER_CLASS = 'is-blog-cover';

/** The CMS pattern (slug) a new post starts from. */
const ARTICLE_PATTERN = 'article';

/**
 * A new post's content: the "Article" pattern's blocks, when the pattern
 * exists and the post has nothing yet.
 *
 * @param string   $content Default content.
 * @param \WP_Post $post    The new post.
 */
function article_start( string $content, \WP_Post $post ): string {
	if ( 'post' !== $post->post_type || '' !== $content ) {
		return $content;
	}
	$pattern = get_page_by_path( ARTICLE_PATTERN, OBJECT, 'wp_block' );
	return $pattern instanceof \WP_Post && 'publish' === $pattern->post_status ? $pattern->post_content : $content;
}
add_filter( 'default_content', __NAMESPACE__ . '\\article_start', 10, 2 );

/**
 * Posts live at /blog/slug/ (Settings → Permalinks). A post's address from
 * before that, /slug/, would be read as a page and not found: send it to
 * the post, permanently. (No rewrite rule matches it, so the path is read.)
 */
function old_post_url(): void {
	global $wp;
	$slug = (string) $wp->request;
	if ( ! is_404() || '' === $slug || str_contains( $slug, '/' ) ) {
		return;
	}
	$posts = get_posts(
		array(
			'name'        => $slug,
			'post_type'   => 'post',
			'numberposts' => 1,
		)
	);
	if ( $posts ) {
		wp_safe_redirect( get_permalink( $posts[0] ), 301 );
		exit;
	}
}
add_action( 'template_redirect', __NAMESPACE__ . '\\old_post_url' );

/**
 * Register the two fields (in the REST API too, for the editor).
 */
function register_meta(): void {
	foreach ( array(
		FIGURE => 16,
		LINE   => 60,
	) as $key => $max ) {
		register_post_meta(
			'post',
			$key,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => static fn ( $value ): string => mb_substr( sanitize_text_field( (string) $value ), 0, $max ),
				'auth_callback'     => static fn (): bool => current_user_can( 'edit_posts' ),
			)
		);
	}
}
add_action( 'init', __NAMESPACE__ . '\\register_meta' );

/**
 * The "Card cover" box beside the post editor.
 */
function add_box(): void {
	add_meta_box( 'arcnest-card-cover', __( 'Card cover', 'wp-elite' ), __NAMESPACE__ . '\\box', 'post', 'side', 'low' );
}
add_action( 'add_meta_boxes', __NAMESPACE__ . '\\add_box' );

/**
 * The box's fields.
 *
 * @param \WP_Post $post The post.
 */
function box( \WP_Post $post ): void {
	wp_nonce_field( 'arcnest_card_cover', 'arcnest_card_cover_nonce' );
	printf(
		'<p>%1$s</p><p><label for="arcnest-cover-figure"><strong>%2$s</strong></label><br><input id="arcnest-cover-figure" name="%3$s" type="text" maxlength="16" class="widefat" value="%4$s" placeholder="4.6 s"></p><p><label for="arcnest-cover-line"><strong>%5$s</strong></label><br><input id="arcnest-cover-line" name="%6$s" type="text" maxlength="60" class="widefat" value="%7$s" placeholder="%8$s"></p>',
		esc_html__( 'Shown on the blog card when the post has no featured image.', 'wp-elite' ),
		esc_html__( 'Figure', 'wp-elite' ),
		esc_attr( FIGURE ),
		esc_attr( (string) get_post_meta( $post->ID, FIGURE, true ) ),
		esc_html__( 'Line under it', 'wp-elite' ),
		esc_attr( LINE ),
		esc_attr( (string) get_post_meta( $post->ID, LINE, true ) ),
		esc_attr__( 'sooner on a budget phone', 'wp-elite' )
	);
}

/**
 * Save the box.
 *
 * @param int $post_id Post ID.
 */
function save_box( int $post_id ): void {
	$nonce = isset( $_POST['arcnest_card_cover_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['arcnest_card_cover_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'arcnest_card_cover' ) || ! current_user_can( 'edit_post', $post_id ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	foreach ( array( FIGURE, LINE ) as $key ) {
		if ( isset( $_POST[ $key ] ) ) {
			update_post_meta( $post_id, $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
		}
	}
}
add_action( 'save_post_post', __NAMESPACE__ . '\\save_box' );

/**
 * A card's cover where its featured image would be, when it has none.
 *
 * @param string    $content  The block's HTML ('' without an image).
 * @param array     $block    The block.
 * @param \WP_Block $instance The block instance (its postId).
 * @return string
 */
function cover( string $content, array $block, \WP_Block $instance ): string {
	if ( '' !== trim( $content ) || ! str_contains( (string) ( $block['attrs']['className'] ?? '' ), COVER_CLASS ) ) {
		return $content;
	}
	$post_id = (int) ( $instance->context['postId'] ?? 0 );
	if ( ! $post_id ) {
		return $content;
	}
	$figure = (string) get_post_meta( $post_id, FIGURE, true );
	$line   = (string) get_post_meta( $post_id, LINE, true );
	if ( '' === $figure ) {
		$terms  = get_the_category( $post_id );
		$figure = $terms ? $terms[0]->name : __( 'Article', 'wp-elite' );
	}

	return sprintf(
		'<div class="blog-cover%1$s" aria-hidden="true"><span class="blog-cover__figure">%2$s</span>%3$s</div>',
		mb_strlen( $figure ) > 7 ? ' is-long' : '',
		esc_html( $figure ),
		'' !== $line ? '<span class="blog-cover__line">' . esc_html( $line ) . '</span>' : ''
	);
}
add_filter( 'render_block_core/post-featured-image', __NAMESPACE__ . '\\cover', 10, 3 );

/**
 * The blog list: `is-front` on its first page when nothing is filtered,
 * with the site check in the grid.
 *
 * @param string $content The list's HTML.
 * @param array  $block   The block.
 * @return string
 */
function front( string $content, array $block ): string {
	// The blog's filtered list only (the same cards also show related posts
	// under an article).
	if ( ! str_contains( (string) ( $block['attrs']['className'] ?? '' ), LIST_CLASS ) || 'filtered' !== ( $block['attrs']['query']['source'] ?? '' ) || ! class_exists( Filters::class ) ) {
		return $content;
	}
	$list  = (string) ( $block['attrs']['query']['list'] ?? Filters::DEFAULT_LIST );
	$state = Filters::state( '' !== $list ? $list : Filters::DEFAULT_LIST );
	if ( Filters::filtered( '' !== $list ? $list : Filters::DEFAULT_LIST ) || (int) ( $state['page'] ?? 1 ) > 1 || ! str_contains( $content, 'elite-post-template__item' ) ) {
		return $content;
	}

	$content = preg_replace( '/class="elite-posts /', 'class="elite-posts is-front ', $content, 1 ) ?? $content;

	// The check card's width fills the grid's last row (styles: dense
	// placement). Laptops, three columns: the posts, plus one for the large
	// first card, plus the check (1, 2 or all 3 columns). Tablets, two
	// columns: the posts plus the check (1 or both).
	$posts = substr_count( $content, 'class="elite-post-template__item' );
	$lg    = array( 2, 1, 3 )[ $posts % 3 ];
	$md    = 1 === $posts % 2 ? 1 : 2;

	// Not an `elite-post-template__item`: Elite's "Show more" counts those
	// to know which fetched posts are new.
	$check = sprintf( '<div class="blog-check-item is-lg-%1$d is-md-%2$d">%3$s</div>', $lg, $md, check_card() );
	$fifth = strpos( $content, '<div class="elite-post-template__item is-item-5' );
	if ( false !== $fifth ) {
		return substr_replace( $content, $check, $fifth, 0 );
	}
	$last = strrpos( $content, '</article></div>' );

	return false === $last ? $content : substr_replace( $content, $check, $last + strlen( '</article></div>' ), 0 );
}
add_filter( 'render_block_elite/posts', __NAMESPACE__ . '\\front', 10, 2 );

/**
 * The free site check, as a card: the address goes to the home page's
 * check (assets/sections/check/view.js runs it from `?check=`).
 */
function check_card(): string {
	return sprintf(
		'<aside class="blog-check"><div><p class="blog-check__eyebrow">%1$s</p><h2 class="blog-check__title">%2$s</h2><p class="blog-check__text">%3$s</p><ul class="blog-check__list"><li>%7$s</li><li>%8$s</li><li>%9$s</li></ul></div><form class="blog-check__form" action="%4$s" method="get"><label class="screen-reader-text" for="blog-check-url">%5$s</label><input id="blog-check-url" name="check" type="text" inputmode="url" autocomplete="url" placeholder="yourwebsite.com" required maxlength="200"><button type="submit" class="wp-element-button">%6$s</button></form></aside>',
		esc_html__( 'Free site check', 'wp-elite' ),
		esc_html__( 'How fast is your site on a phone?', 'wp-elite' ),
		esc_html__( 'Your Google PageSpeed score and what slows it, in under a minute.', 'wp-elite' ),
		esc_url( home_url( '/#check' ) ),
		esc_html__( 'Your website', 'wp-elite' ),
		esc_html__( 'Check my site', 'wp-elite' ),
		esc_html__( 'Your phone score from Google PageSpeed', 'wp-elite' ),
		esc_html__( 'What slows your site down', 'wp-elite' ),
		esc_html__( 'Side by side with our demo site', 'wp-elite' )
	);
}
