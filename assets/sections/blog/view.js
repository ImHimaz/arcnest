/**
 * Blog (sections/blog): after "Show more articles" adds posts (Elite's
 * `elite-filters:updated`), the free site check card is sized again so the
 * grid's last row stays full. The same rule as inc/blog.php, which sizes it
 * for the first page: laptops count the large first card twice and give the
 * check 1, 2 or 3 columns; tablets give it 1 or 2.
 */

/**
 * Size the check card for the posts now in the grid.
 *
 * @param {HTMLElement} list The blog's Elite Posts list (is-front).
 */
function size( list ) {
	const check = list.querySelector( '.blog-check-item' );
	if ( ! check ) {
		return;
	}
	const posts = list.querySelectorAll(
		'.elite-post-template > .elite-post-template__item'
	).length;
	const lg = [ 2, 1, 3 ][ posts % 3 ];
	const md = posts % 2 === 1 ? 1 : 2;
	check.className = `blog-check-item is-lg-${ lg } is-md-${ md }`;
}

/*
 * The check card sits inside the Elite Posts list, and Elite's filters take
 * over every form inside a list (to filter in place): on submit, and on
 * `change` when its field loses focus. This one goes to the home page's site
 * check, so its events are stopped on the way down, before Elite's listeners
 * on the document see them, and the browser follows its action as usual.
 * (On the document, so it still works after the list is swapped.)
 */
[ 'submit', 'change', 'input' ].forEach( ( type ) =>
	document.addEventListener(
		type,
		( event ) => {
			if ( event.target.closest?.( '.blog-check__form' ) ) {
				event.stopPropagation();
			}
		},
		true
	)
);

document.addEventListener( 'elite-filters:updated', () => {
	document.querySelectorAll( '.elite-posts--blog.is-front' ).forEach( size );
} );
