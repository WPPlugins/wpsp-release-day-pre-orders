/**
 * Shows the pre-order notice and button text when a shopper picks a
 * pre-order variation, and restores the originals otherwise.
 *
 * jQuery is used only because WooCommerce announces variation changes with
 * jQuery events (found_variation / reset_data).
 */
( function( $ ) {
	'use strict';

	const NOTICE_CLASS = 'wpsp-release-day-pre-orders-notice';

	const initForm = ( form ) => {
		// A form can be announced twice (at load and by WooCommerce); it is wired once.
		if ( form.hasAttribute( 'data-wpsp-pre-order-ready' ) ) {
			return;
		}
		form.setAttribute( 'data-wpsp-pre-order-ready', '1' );
		const $form = $( form );
		const $button = $form.find( '.single_add_to_cart_button' ).first();

		if ( ! $button.length ) {
			return;
		}

		// The original markup is restored as it was: reading only the text would flatten an icon or a span inside the button.
		const originalHtml = $button.html();

		const clear = () => {
			$form.find( '.' + NOTICE_CLASS ).remove();
			$button.html( originalHtml );
		};

		$form.on( 'found_variation', ( event, variation ) => {
			clear();

			if ( ! variation || ! variation.wpsp_release_day_pre_orders_notice ) {
				return;
			}

			const notice = document.createElement( 'p' );
			notice.className = NOTICE_CLASS;
			notice.setAttribute( 'role', 'status' );
			notice.textContent = variation.wpsp_release_day_pre_orders_notice;
			$button.before( notice );
			$button.text( variation.wpsp_release_day_pre_orders_button );
		} );

		$form.on( 'reset_data hide_variation', clear );
	};

	const initAll = () => {
		document.querySelectorAll( 'form.variations_form' ).forEach( initForm );
	};

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', initAll );
	} else {
		initAll();
	}

	// A form added later (a quick view, an AJAX-loaded product) is announced by WooCommerce when it sets it up.
	$( document.body ).on( 'wc_variation_form', 'form.variations_form', function() {
		initForm( this );
	} );
}( window.jQuery ) );
