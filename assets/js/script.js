jQuery( document ).ready( function() {

	// Filter
	jQuery( document ).on( 'click', '.cbs-timetable-filter ul li a', function( e ) {
		e.preventDefault();

		let post_id = jQuery( this ).data( 'post-id' );
	});

	jQuery( document ).on( 'click', '.cbs-timetable-filter ul li a', function( e ) {
		e.preventDefault();
		jQuery( '.cbs-timetable-filter ul li a' ).removeClass( 'active' );
		jQuery( this ).addClass( 'active' );

		let post_id = jQuery( this ).data( 'post-id' );
		jQuery( this ).closest( '.cbs-timetable-container' ).find( '.cbs-timetable-list-item' ).each( function( index ) {
			jQuery( this ).hide();
			if ( jQuery( this ).data( 'post-id' ) == post_id || post_id == 0 )
				jQuery( this ).show();
		});

		if ( jQuery( '.cbs-timetable-filter input.cbs-search' ).length )
			jQuery( '.cbs-timetable-filter input.cbs-search' ).val( '' );
	});

	jQuery( document ).on( 'input', '.cbs-timetable-filter input.cbs-search', function( e ) {
		let search = jQuery( this ).val();
		jQuery( this ).closest( '.cbs-timetable-container' ).find( '.cbs-timetable-list-item' ).each( function( index ) {
			jQuery( this ).hide();

			let itemText = jQuery( this ).text().normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).toLowerCase();
			let itemTags = ( jQuery( this ).data( 'tags' ) || '' ).toString().normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).toLowerCase();
			let searchText = search.normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).toLowerCase();
			if ( itemText.indexOf( searchText ) >= 0 || itemTags.indexOf( searchText ) >= 0 )
				jQuery( this ).show();
		});

		if ( jQuery( '.cbs-timetable-filter ul li' ).length ) {
			jQuery( '.cbs-timetable-filter ul li a' ).removeClass( 'active' );
			jQuery( '.cbs-timetable-filter ul li:first-child a' ).addClass( 'active' );
		}
	});

	// Livesearch
	const livesearch = jQuery( '#livesearch' );
	const livesearch_waitlist = jQuery( '#livesearch-waitlist' );
	let selected = 0;
	jQuery( document ).on( 'focus click keyup', '.livesearch-input, .livesearch-input-waitlist', function( e ) {
		let element = livesearch;
		if ( jQuery( this ).hasClass( 'livesearch-input-waitlist' ) )
			element = livesearch_waitlist;

		let offset = jQuery( this ).offset();
		let height = jQuery( this ).height();
		let search = jQuery( this ).val();
		let course_id = jQuery( this ).data( 'id' );
		let date = jQuery( this ).data( 'date' );

		element.show();
		element.find( 'ul' ).css( 'top', (offset.top + height)+'px' );
		element.find( 'ul' ).css( 'left', offset.left+'px' );

		element.find( 'ul' ).children().show();
		element.find( 'ul' ).children().removeClass( 'selected' );

		let visible = [0];
		element.find( 'ul' ).children().each( function() {
			jQuery( this ).hide();

			// Normalize original text and search value
			let itemText = jQuery( this ).text().normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).toLowerCase();
			let searchText = search.normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).toLowerCase();

			if ( itemText.indexOf( searchText ) >= 0 || jQuery( this ).is( '.user-new, .user-search' ) ) {
			// if ( jQuery( this ).text().search( new RegExp( search, 'i' ) ) >= 0 || jQuery( this ).is( '.user-new, .user-search' ) ) {
				jQuery( this ).show();

				let user_id = jQuery( this ).data( 'user' );
				visible.push( user_id );
			}

			jQuery( this ).children().attr( 'data-id', course_id );
			jQuery( this ).children().attr( 'data-date', date );
		});

		// The backend search takes over the current search
		element.find( '.user-search a' ).attr( 'href', function() {
			return jQuery( this ).data( 'url' ) + encodeURIComponent( search );
		});

		if ( e.keyCode == '38' ) { // Arrow key up
			if ( selected > 0 )
				selected--;

			element.find( 'ul' ).children().removeClass( 'selected' );
			element.find( '.user-'+visible[selected] ).addClass( 'selected' )
		} else if ( e.keyCode == '40' ) { // Arrow key down
			if ( selected == 0 || selected == jQuery( '.livesearch > li:visible' ).length ) {
				selected = 1;
			} else {
				selected++;
			}
			element.find( 'ul' ).children().removeClass( 'selected' );
			element.find( '.user-'+visible[selected] ).addClass( 'selected' )
		} else if ( e.key === 'Enter' && jQuery( '.livesearch > li.selected' ).length == 1 ) {
			jQuery( '.livesearch > li.selected' ).children().trigger( 'click' );
		}
	});

	jQuery( document ).on( 'click', '.livesearch > li > a, .livesearch-closer',  function( e ) {
		livesearch.hide();
		livesearch_waitlist.hide();
	});

	/* jQuery( '.livesearch-input' ).blur( function( e ) {
		livesearch.hide();
		livesearch_waitlist.hide();
	}); */
});