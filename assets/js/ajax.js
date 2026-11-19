// AJAX
let skeleton = '';

function cbs_action_course( init = false ) {
	if ( jQuery( '#course' ).length ) { // #course exists only on single pages
		jQuery( '#course' ).html( skeleton );
		// jQuery( '#course-loader' ).show();

		if ( !init ) {
			let offset = jQuery( '#ajax' ).offset();
			jQuery( 'body, html' ).animate({
				scrollTop: offset.top - 50 - course_booking_system_ajax.offset
			}, 300);
		}

		jQuery.ajax({
			type: 'POST',
			url: course_booking_system_ajax.ajaxurl,
			data: {
				action: 'cbs_action_course',

				course_id: course_id,
				date: date,
				user_id: user_id,
				post_id: post_id,
				slide: slide
			}, success: function( data, textStatus, XMLHttpRequest ) {
				jQuery( '#course' ).html( data );
				// jQuery( '#course-loader' ).hide();

				cbs_slider();
			}, error: function( XMLHttpRequest, textStatus, errorThrown ) {
				console.log( errorThrown );
				// jQuery( '#course-loader' ).hide();
			}
		});
	} else if ( jQuery( '#account' ).length ) { // #account exists only on account pages
		if ( typeof booking_id != 'undefined' ) {
			jQuery( '#booking-id-'+booking_id ).hide();
		} else if ( typeof waitlist_id != 'undefined' ) {
			jQuery( '#waitlist-id-'+waitlist_id ).hide();
		} else if ( typeof date != 'undefined' ) {
			jQuery( '#abo-date-'+date ).hide();
		}

		jQuery( '#account-loader' ).show();

		jQuery.ajax({
			type: 'POST',
			url: course_booking_system_ajax.ajaxurl,
			data: {
				action: 'cbs_action_account'
			}, success: function( data, textStatus, XMLHttpRequest ) {
				jQuery( '#account' ).html( data );
				jQuery( '#account-loader' ).hide();

				let offset = jQuery( '#ajax' ).offset();
				jQuery( 'body, html' ).animate({
					scrollTop: offset.top - 50 - course_booking_system_ajax.offset
				}, 300);
			}, error: function( XMLHttpRequest, textStatus, errorThrown ) {
				console.log( errorThrown );
				jQuery( '#account-loader' ).hide();
			}
		});
	} else {
		if ( typeof booking_id != 'undefined' ) {
			jQuery( '#booking-id-'+booking_id ).hide();
		} if ( typeof waitlist_id != 'undefined' ) {
			jQuery( '#waitlist-id-'+waitlist_id ).hide();
		}

		let offset = jQuery( '#ajax' ).offset();
		jQuery( 'body, html' ).animate({
			scrollTop: offset.top - 50 - course_booking_system_ajax.offset
		}, 300);
	}
}

function cbs_action_substitute( course_id, date, user_id ) {
	jQuery( '#ajax-loader' ).show();

	course_id = course_id;
	date = date;
	user_id = user_id;

	jQuery.ajax({
		type: 'POST',
		url: course_booking_system_ajax.ajaxurl,
		data: {
			action: 'cbs_action_substitute',
			nonce: course_booking_system_ajax.nonce,

			course_id: course_id,
			date: date,
			user_id: user_id
		}, success: function( data, textStatus, XMLHttpRequest ) {
			jQuery( '#ajax' ).html( data );
			jQuery( '#ajax-loader' ).hide();

			let offset = jQuery( '#ajax' ).offset();
			jQuery( 'body, html' ).animate({
				scrollTop: offset.top - 50 - course_booking_system_ajax.offset
			}, 300);
		}, error: function( XMLHttpRequest, textStatus, errorThrown ) {
			console.log( errorThrown );
			jQuery( '#ajax-loader' ).hide();
		}
	});
}

function cbs_note( course_id, date, note ) {
	jQuery( '#ajax-loader' ).show();

	course_id = course_id;
	date = date;
	note = note;

	jQuery.ajax({
		type: 'POST',
		url: course_booking_system_ajax.ajaxurl,
		data: {
			action: 'cbs_note',
			nonce: course_booking_system_ajax.nonce,

			course_id: course_id,
			date: date,
			note: note
		}, success: function( data, textStatus, XMLHttpRequest ) {
			jQuery( '#ajax' ).html( data );
			jQuery( '#ajax-loader' ).hide();

			let offset = jQuery( '#ajax' ).offset();
			jQuery( 'body, html' ).animate({
				scrollTop: offset.top - 50 - course_booking_system_ajax.offset
			}, 300);
		}, error: function( XMLHttpRequest, textStatus, errorThrown ) {
			console.log( errorThrown );
			jQuery( '#ajax-loader' ).hide();
		}
	});
}

jQuery( document ).ready( function() {

	// Block further clicks on the action buttons while a request is running, so a quick double-click cannot fire the same AJAX twice (e.g. a cancellation crediting a card more than once). The class is removed as soon as the last request finishes.
	jQuery( document ).on( 'ajaxStart', function() {
		jQuery( 'body' ).addClass( 'cbs-ajax-busy' );
	} ).on( 'ajaxStop', function() {
		jQuery( 'body' ).removeClass( 'cbs-ajax-busy' );
	} );

	if ( jQuery( '#course' ).length ) { // #course exists only on single pages
		skeleton = jQuery( '#course' ).html();

		course_id = jQuery( '#default-ajax-value-course_id' ).val();
		date = jQuery( '#default-ajax-value-date' ).val();
		user_id = jQuery( '#default-ajax-value-user_id' ).val();
		post_id = jQuery( '#default-ajax-value-post_id' ).val();
		slide = jQuery( '#default-ajax-value-initial_slide' ).val();

		cbs_action_course( true );
	}

	if ( jQuery( '.cbs-weekday-course-container' ).length ) { // .cbs-weekday-course-container exists only on archive pages with Gutenberg Themes
		jQuery( '.cbs-weekday-course-container .cbs-weekday-course' ).each( function( index ) {
			element = jQuery( this );
			course_id = jQuery( this ).parent().data( 'course' );
			date = jQuery( this ).parent().data( 'date' );

			jQuery.ajax({
				async: false, // perform one request by another
				type: 'POST',
				url: course_booking_system_ajax.ajaxurl,
				data: {
					action: 'cbs_action_course_archive',

					course_id: course_id,
					date: date
				}, success: function( data, textStatus, XMLHttpRequest ) {
					element.html( data );
				}, error: function( XMLHttpRequest, textStatus, errorThrown ) {
					console.log( errorThrown );
				}
			});
		});
	}

	jQuery( document ).on( 'click', '.action-booking', function( e ) {
		e.preventDefault();
		jQuery( '#ajax-loader' ).show();

		course_id = jQuery( this ).data( 'id' );
		// date = jQuery( this ).data( 'date' );
		date = jQuery( this ).attr( 'data-date' );
		user_id = jQuery( this ).data( 'user' );
		confirm_message = jQuery( this ).data( 'confirm' );

		if ( confirm_message === undefined || confirm( confirm_message ) ) {
			jQuery.ajax({
				type: 'POST',
				url: course_booking_system_ajax.ajaxurl,
				data: {
					action: 'cbs_action_booking',
					nonce: course_booking_system_ajax.nonce,

					course_id: course_id,
					date: date,
					user_id: user_id
				}, success: function( data, textStatus, XMLHttpRequest ) {
					jQuery( '#ajax' ).html( data );
					jQuery( '#ajax-loader' ).hide();

					cbs_action_course();
				}, error: function( XMLHttpRequest, textStatus, errorThrown ) {
					console.log( errorThrown );
					jQuery( '#ajax-loader' ).hide();
				}
			});
		} else {
			jQuery( '#ajax-loader' ).hide();
		}
	});

	jQuery( document ).on( 'click', '.action-booking-delete', function( e ) {
		e.preventDefault();
		jQuery( '#ajax-loader' ).show();

		course_id = jQuery( this ).data( 'id' );
		date = jQuery( this ).data( 'date' );
		user_id = jQuery( this ).data( 'user' );
		booking_id = jQuery( this ).data( 'booking' );
		confirm_message = jQuery( this ).data( 'confirm' );

		goodwill = 0;
		if ( jQuery( this ).data( 'goodwill' ) ) {
			goodwill = jQuery( this ).data( 'goodwill' );
		}

		if ( confirm_message === undefined || confirm( confirm_message ) ) {
			jQuery.ajax({
				type: 'POST',
				url: course_booking_system_ajax.ajaxurl,
				data: {
					action: 'cbs_action_booking_delete',
					nonce: course_booking_system_ajax.nonce,

					course_id: course_id,
					date: date,
					user_id: user_id,
					booking_id: booking_id,
					goodwill: goodwill
				}, success: function( data, textStatus, XMLHttpRequest ) {
					jQuery( '#ajax' ).html( data );
					jQuery( '#ajax-loader' ).hide();

					cbs_action_course();
				}, error: function( XMLHttpRequest, textStatus, errorThrown ) {
					console.log( errorThrown );
					jQuery( '#ajax-loader' ).hide();
				}
			});
		} else {
			jQuery( '#ajax-loader' ).hide();
		}
	});

	jQuery( document ).on( 'click', '.action-abo-delete', function( e ) {
		e.preventDefault();
		jQuery( '#ajax-loader' ).show();

		course_id = jQuery( this ).data( 'id' );
		// date = jQuery( this ).data( 'date' );
		date = jQuery( this ).attr( 'data-date' );
		user_id = jQuery( this ).data( 'user' );
		confirm_message = jQuery( this ).data( 'confirm' );

		if ( jQuery( this ).data( 'goodwill' ) ) {
			goodwill = jQuery( this ).data( 'goodwill' );
		} else {
			goodwill = 0;
		}

		if ( confirm_message === undefined || confirm( confirm_message ) ) {
			jQuery.ajax({
				type: 'POST',
				url: course_booking_system_ajax.ajaxurl,
				data: {
					action: 'cbs_action_abo_delete',
					nonce: course_booking_system_ajax.nonce,

					course_id: course_id,
					date: date,
					user_id: user_id,
					goodwill: goodwill
				}, success: function( data, textStatus, XMLHttpRequest ) {
					jQuery( '#ajax' ).html( data );
					jQuery( '#ajax-loader' ).hide();

					cbs_action_course();
				}, error: function( XMLHttpRequest, textStatus, errorThrown ) {
					console.log( errorThrown );
					jQuery( '#ajax-loader' ).hide();
				}
			});
		} else {
			jQuery( '#ajax-loader' ).hide();
		}
	});

	jQuery( document ).on( 'click', '.action-waitlist', function( e ) {
		e.preventDefault();
		jQuery( '#ajax-loader' ).show();

		course_id = jQuery( this ).data( 'id' );
		// date = jQuery( this ).data( 'date' );
		date = jQuery( this ).attr( 'data-date' );
		user_id = jQuery( this ).data( 'user' );

		jQuery.ajax({
			type: 'POST',
			url: course_booking_system_ajax.ajaxurl,
			data: {
				action: 'cbs_action_waitlist',
				nonce: course_booking_system_ajax.nonce,

				course_id: course_id,
				date: date,
				user_id: user_id
			}, success: function( data, textStatus, XMLHttpRequest ) {
				jQuery( '#ajax' ).html( data );
				jQuery( '#ajax-loader' ).hide();

				cbs_action_course();
			}, error: function( XMLHttpRequest, textStatus, errorThrown ) {
				console.log( errorThrown );
				jQuery( '#ajax-loader' ).hide();
			}
		});
	});

	jQuery( document ).on( 'click', '.action-waitlist-delete', function( e ) {
		e.preventDefault();
		jQuery( '#ajax-loader' ).show();

		course_id = jQuery( this ).data( 'id' );
		// date = jQuery( this ).data( 'date' );
		date = jQuery( this ).attr( 'data-date' );
		user_id = jQuery( this ).data( 'user' );
		waitlist_id = jQuery( this ).data( 'waitlist' );

		jQuery.ajax({
			type: 'POST',
			url: course_booking_system_ajax.ajaxurl,
			data: {
				action: 'cbs_action_waitlist_delete',
				nonce: course_booking_system_ajax.nonce,

				course_id: course_id,
				date: date,
				user_id: user_id,
				waitlist_id: waitlist_id
			}, success: function( data, textStatus, XMLHttpRequest ) {
				jQuery( '#ajax' ).html( data );
				jQuery( '#ajax-loader' ).hide();

				cbs_action_course();
			}, error: function( XMLHttpRequest, textStatus, errorThrown ) {
				console.log( errorThrown );
				jQuery( '#ajax-loader' ).hide();
			}
		});
	});

	jQuery( document ).on( 'click', '.action-attendance-quantity', function( e ) {
		e.preventDefault();
		let input = jQuery( this ).parent().find( 'input[type="number"]' );
		let attendance = input.val();

		let operator = jQuery( this ).text();
		if ( operator == '-' )
			attendance--;
		else
			attendance++;

		input.val( attendance ).change();
	});

	jQuery( document ).on( 'change', '.action-attendance', function( e ) {
		e.preventDefault();
		jQuery( '#ajax-loader' ).show();

		course_id = jQuery( this ).data( 'id' );
		// date = jQuery( this ).data( 'date' );
		date = jQuery( this ).attr( 'data-date' );
		user_id = jQuery( this ).data( 'user' );
		attendance = jQuery( this ).val();

		jQuery.ajax({
			type: 'POST',
			url: course_booking_system_ajax.ajaxurl,
			data: {
				action: 'cbs_action_attendance',
				nonce: course_booking_system_ajax.nonce,

				course_id: course_id,
				date: date,
				attendance: attendance
			}, success: function( data, textStatus, XMLHttpRequest ) {
				jQuery( '#ajax' ).html( data );
				jQuery( '#ajax-loader' ).hide();

				cbs_action_course();
			}, error: function( XMLHttpRequest, textStatus, errorThrown ) {
				console.log( errorThrown );
				jQuery( '#ajax-loader' ).hide();
			}
		});
	});

	let booking_in_advance = 0;
	jQuery( document ).on( 'click', '.action-week', function( e ) {
		e.preventDefault();
		container = jQuery( this ).parent().next(); // AJAX
		loader = jQuery( this ).parent().next().next(); // AJAX Loader
		loader.show(); // AJAX Loader

		category = jQuery( this ).data( 'category' );
		design = jQuery( this ).data( 'design' );
		date = container.find( '.cbs-timetable .cbs-timetable-column:first-child h2 time' ).attr( 'datetime' );
		direction = jQuery( this ).data( 'direction' );
		container.find( '.cbs-timetable' ).addClass( 'animate-slide-'+direction );

		jQuery( '.action-week' ).show();
		if ( direction == 'next' ) {
			booking_in_advance++;

			if ( booking_in_advance == jQuery( '#booking-in-advance' ).data( 'id' ) )
				jQuery( '.action-week.cbs-week-next' ).hide();
		} else {
			booking_in_advance--;

			if ( booking_in_advance == 0 )
				jQuery( '.action-week.cbs-week-prev' ).hide();
		}

		jQuery.ajax({
			type: 'POST',
			url: course_booking_system_ajax.ajaxurl,
			data: {
				action: 'cbs_action_week',
				nonce: course_booking_system_ajax.nonce,

				category: category,
				design: design,
				date: date,
				direction: direction
			}, success: function( data, textStatus, XMLHttpRequest ) {
				container.html( data );
				loader.hide();
				jQuery( '.cbs-timetable' ).removeClass( 'animate-slide-prev' );
				jQuery( '.cbs-timetable' ).removeClass( 'animate-slide-next' );

				if ( jQuery( '.cbs-timetable-filter input.cbs-search' ).length )
					jQuery( '.cbs-timetable-filter input.cbs-search' ).val( '' );

				if ( jQuery( '.cbs-timetable-filter ul li' ).length )
					jQuery( '.cbs-timetable-filter ul li a.active' ).trigger( 'click' );
			}, error: function( XMLHttpRequest, textStatus, errorThrown ) {
				console.log( errorThrown );
				loader.hide();
			}
		});
	});

	jQuery( document ).on( 'change', '.woocommerce-account #_subscription_course', function( e ) {
		e.preventDefault();
		jQuery( '#ajax-loader' ).show();

		abo_course = jQuery( this ).val();

		jQuery.ajax({
			type: 'POST',
			url: course_booking_system_ajax.ajaxurl,
			data: {
				action: 'cbs_action_subscription',
				nonce: course_booking_system_ajax.nonce,

				abo_course: abo_course
			}, success: function( data, textStatus, XMLHttpRequest ) {
				jQuery( '#ajax' ).html( data );
				jQuery( '#ajax-loader' ).hide();

				location.reload();
			}, error: function( XMLHttpRequest, textStatus, errorThrown ) {
				console.log( errorThrown );
				jQuery( '#ajax-loader' ).hide();
			}
		});
	});

	jQuery( document ).on( 'submit', 'form.sms', function( e ) {
		e.preventDefault();
		jQuery( '#ajax-loader' ).show();

		// data = jQuery( this ).serialize();
		to = jQuery( this ).find( 'input[name="to"]' ).val();
		message = jQuery( this ).find( 'textarea[name="message"]' ).val();

		jQuery.ajax({
			type: 'POST',
			url: course_booking_system_ajax.ajaxurl,
			// data: jQuery( this ).serialize(),
			data: {
				action: 'cbs_sms',
				nonce: course_booking_system_ajax.nonce,

				to: to,
				message: message
			}, success: function( data, textStatus, XMLHttpRequest ) {
				jQuery( '#ajax' ).html( data );
				jQuery( '#ajax-loader' ).hide();

				cbs_action_course();
			}, error: function( XMLHttpRequest, textStatus, errorThrown ) {
				console.log( errorThrown );
				jQuery( '#ajax-loader' ).hide();
			}
		});
	});

	// jQuery( document ).on( 'change', 'form.notifications input', function() {
	jQuery( 'form.notifications input' ).change( function() {
		jQuery( '#ajax-loader' ).show();

		user_id = jQuery( 'form.notifications' ).find( 'input[name="user_id"]' ).val();
		const notifications = [];
		jQuery( 'form.notifications' ).find( 'input[name="notifications[]"]' ).each( function( index ) {
			if ( jQuery( this ).is( ':checked' ) )
				notifications.push( jQuery( this ).val() )
		});

		jQuery.ajax({
			type: 'POST',
			url: course_booking_system_ajax.ajaxurl,
			// data: jQuery( this ).serialize(),
			data: {
				action: 'cbs_notifications',
				nonce: course_booking_system_ajax.nonce,

				user_id: user_id,
				notifications: notifications
			}, success: function( data, textStatus, XMLHttpRequest ) {
				jQuery( '#ajax' ).html( data );
				jQuery( '#ajax-loader' ).hide();
			}, error: function( XMLHttpRequest, textStatus, errorThrown ) {
				console.log( errorThrown );
				jQuery( '#ajax-loader' ).hide();
			}
		});
	});

});