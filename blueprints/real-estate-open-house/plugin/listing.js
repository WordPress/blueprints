( () => {
	const find = ( selector ) => document.querySelector( selector );
	const all = ( selector ) => Array.from( document.querySelectorAll( selector ) );

	const menu = find( '.nav-toggle' );
	const toggleMenu = ( open ) => {
		menu.setAttribute( 'aria-expanded', String( open ) );
		find( '#navigation' ).classList.toggle( 'expanded', open );
	};
	menu.addEventListener( 'click', () => toggleMenu( menu.getAttribute( 'aria-expanded' ) !== 'true' ) );
	find( '#navigation' ).addEventListener( 'click', () => toggleMenu( false ) );
	document.addEventListener( 'keydown', ( event ) => {
		if ( event.key === 'Escape' && menu.getAttribute( 'aria-expanded' ) === 'true' ) {
			toggleMenu( false );
			menu.focus();
		}
	} );

	for ( const dialog of all( 'dialog' ) ) {
		dialog.addEventListener( 'click', ( event ) => {
			if ( event.target.closest( '.close' ) || event.target === dialog && event.target.id === 'viewer' ) {
				dialog.close();
			}
		} );
	}

	const viewer = find( '#viewer' );
	const enlarged = find( '.enlarged' );
	const caption = find( '.viewer-nav span' );
	const thumbs = all( '.filmstrip button' );
	const photo = find( '.hero-photo img' );
	let current = 0;

	function selectPhoto( index ) {
		current = ( index + thumbs.length ) % thumbs.length;
		const room = thumbs[ current ];
		const count = [ current + 1, thumbs.length ].map( ( n ) => String( n ).padStart( 2, '0' ) ).join( ' / ' );
		photo.src = room.dataset.src;
		photo.alt = room.dataset.alt;
		if ( thumbs.length > 1 ) find( '.count' ).textContent = count;
		for ( const thumb of thumbs ) {
			thumb.setAttribute( 'aria-pressed', String( room === thumb ) );
		}
		if ( viewer.open ) {
			enlarged.src = photo.src;
			enlarged.alt = photo.alt;
			caption.textContent = count + '    ' + room.textContent.trim();
		}
	}
	thumbs.forEach( ( thumb, index ) => thumb.addEventListener( 'click', () => {
		selectPhoto( index );
		if ( photo.getBoundingClientRect().bottom < photo.clientHeight / 2 ) {
			photo.scrollIntoView( { block: 'center' } );
		}
	} ) );
	for ( const trigger of all( '[data-gallery]' ) ) {
		trigger.addEventListener( 'click', ( event ) => {
			event.preventDefault();
			viewer.classList.remove( 'drawing' );
			viewer.setAttribute( 'aria-label', 'Property gallery' );
			viewer.showModal();
			selectPhoto( Number( trigger.dataset.room ?? current ) );
		} );
	}
	for ( const trigger of all( '[data-plan]' ) ) {
		trigger.addEventListener( 'click', () => {
			viewer.classList.add( 'drawing' );
			viewer.setAttribute( 'aria-label', 'Floor plan' );
			enlarged.src = find( '.plan-preview img' ).src;
			enlarged.alt = find( '.plan-preview img' ).alt;
			caption.textContent = 'Floor plan · ' + find( 'h1' ).textContent;
			viewer.showModal();
		} );
	}
	for ( const area of all( '.hero > #gallery, #viewer' ) ) {
		if ( thumbs.length < 2 ) {
			area.querySelectorAll( '.next, .previous' ).forEach( button => button.hidden = true );
			continue;
		}
		const change = ( delta ) => {
			if ( ! area.classList.contains( 'drawing' ) ) {
				selectPhoto( current + delta );
			}
		};
		area.querySelector( '.previous' ).addEventListener( 'click', () => change( -1 ) );
		area.querySelector( '.next' ).addEventListener( 'click', () => change( 1 ) );
		area.addEventListener( 'keydown', ( event ) => {
			if ( [ 'ArrowRight', 'ArrowLeft' ].includes( event.key ) ) {
				event.preventDefault();
				change( event.key === 'ArrowRight' ? 1 : -1 );
			}
		} );
		let start;
		area.addEventListener( 'touchstart', ( event ) => {
			start = event.touches.length === 1 ? event.touches[0] : null;
		}, { passive: true } );
		area.addEventListener( 'touchend', ( event ) => {
			if ( ! start ) return;
			const end = event.changedTouches[0];
			const distance = start.clientX - end.clientX;
			if ( Math.abs( distance ) > Math.max( 45, Math.abs( start.clientY - end.clientY ) ) ) {
				change( distance > 0 ? 1 : -1 );
			}
			start = null;
		} );
	}

	const dialog = find( '#booking' );
	if ( ! dialog ) return;
	const form = dialog.querySelector( 'form' );
	const fields = form.elements;
	const schedule = JSON.parse( form.dataset.schedule );
	const receipt = find( '.receipt' );
	const submit = form.querySelector( '[type="submit"]' );
	const title = find( '#book-title' );
	const error = find( '.error' );

	function showHours() {
		const hours = find( '.hours div' );
		hours.replaceChildren();
		const starts = schedule[ fields.type.value ][ fields.date.value ];
		for ( const [ value, label ] of Object.entries( starts ) ) {
			const radio = document.createElement( 'input' );
			radio.type = 'radio';
			radio.name = 'time';
			radio.value = value;
			radio.required = true;
			const option = document.createElement( 'label' );
			const text = document.createElement( 'span' );
			text.textContent = label;
			option.append( radio, text );
			hours.append( option );
		}
		error.textContent = '';
	}
	function showDates() {
		fields.date.replaceChildren();
		for ( const day of Object.keys( schedule[ fields.type.value ] ) ) {
			fields.date.add( new Option( day, day ) );
		}
		showHours();
	}
	for ( const button of all( '[data-book]' ) ) {
		button.addEventListener( 'click', () => {
			dialog.showModal();
			dialog.scrollTop = 0;
		} );
	}
	for ( const radio of all( '[name="type"]' ) ) radio.addEventListener( 'change', showDates );
	fields.date.addEventListener( 'change', showHours );
	showDates();

	form.addEventListener( 'submit', async ( event ) => {
		event.preventDefault();
		if ( submit.disabled ) return;
		const data = new FormData( form );
		const day = data.get( 'date' );
		const type = data.get( 'type' );
		const time = data.get( 'time' );
		const label = schedule[ type ][ day ][ time ];
		error.textContent = '';
		submit.disabled = true;
		dialog.querySelector( '.round.close' ).disabled = true;
		form.setAttribute( 'aria-busy', 'true' );
		try {
			const response = await fetch( form.getAttribute( 'action' ), { method: 'POST', body: data } );
			const result = await response.json();
			if ( ! result.success || ! result.data?.message ) {
				error.textContent = result.data?.message || 'Unable to save. Please try again.';
				error.scrollIntoView( { block: 'nearest' } );
				return;
			}
			if ( type === 'private' ) {
				delete schedule.private[ day ][ time ];
				if ( ! Object.keys( schedule.private[ day ] ).length ) delete schedule.private[ day ];
			}
			title.textContent = 'Request received';
			find( '.chosen' ).textContent = ( type === 'open' ? 'Open house' : 'Private showing' ) + ' · ' + day + ' at ' + label;
			find( '.response' ).textContent = result.data.message;
			form.hidden = true;
			receipt.hidden = false;
			receipt.focus();
		} catch {
			error.textContent = 'The site did not respond. Please try again.';
		} finally {
			submit.disabled = false;
			dialog.querySelector( '.round.close' ).disabled = false;
			form.removeAttribute( 'aria-busy' );
		}
	} );
	dialog.addEventListener( 'cancel', event => {
		if ( submit.disabled ) event.preventDefault();
	} );

	dialog.addEventListener( 'close', () => {
		if ( receipt.hidden ) return;
		form.reset();
		form.hidden = false;
		receipt.hidden = true;
		title.textContent = 'Request a Tour';
		if ( ! Object.keys( schedule.private || {} ).length ) {
			find( '[value="private"]' ).disabled = true;
			if ( ! schedule.open ) {
				window.location.reload();
				return;
			}
			find( '[value="open"]' ).checked = true;
		}
		showDates();
	} );
} )();
