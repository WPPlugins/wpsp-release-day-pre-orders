/**
 * WPSP Release Day Pre-Orders — settings page script.
 *
 * Starts the WordPress color pickers and scrolls a freshly saved notice into view.
 *
 * @package WPSPReleaseDayPreOrders
 */

( function () {
	'use strict';

	// On a long tab a notice rendered at the very top can go unnoticed when the browser
	// restores the scroll position the admin had when they submitted the form.
	const scrollNoticeIntoView = () => {
		const notice = document.querySelector( '#wpbody-content .notice' );
		if ( notice ) {
			notice.scrollIntoView( { behavior: 'smooth', block: 'start' } );
		}
	};

	document.addEventListener( 'DOMContentLoaded', () => {
		scrollNoticeIntoView();
	} );

} )();
