( () => {
	const get = selector => document.querySelector( selector );
	const all = selector => Array.from( document.querySelectorAll( selector ) );
	const { types, ajax, nonce, zone } = window.training;
	let sessions = window.training.sessions;
	const mobile = matchMedia( '(max-width: 700px)' );
	const timeZone = zone === 'America/Chicago' ? 'Central time' : zone.replaceAll( '_', ' ' );
	// The server sends local wall times. Keep them in the studio's time zone.
	const format = ( value, options ) => new Date( value.replace( ' ', 'T' ) + 'Z' )
		.toLocaleString( 'en-US', { ...options, timeZone: 'UTC' } );
	const day = start => start.slice( 0, 10 );
	const time = start => format( start, { hour: 'numeric', minute: '2-digit' } );
	const date = start => format( start, { weekday: 'short', month: 'short', day: 'numeric' } );
	const spots = n => ! n ? 'Full' : n === 1 ? '1 spot left' : n + ' spots left';
	const opening = type => sessions.find( item => item.remaining && ( ! type || item.type === type ) );
	const toggle = get( '#menu' );
	function menu( expanded ) {
		toggle.setAttribute( 'aria-expanded', String( expanded ) );
		get( '#nav' ).classList.toggle( 'open', expanded );
	}
	toggle.addEventListener( 'click', () => menu( toggle.getAttribute( 'aria-expanded' ) === 'false' ) );
	get( '#nav' ).addEventListener( 'click', () => menu( false ) );
	document.addEventListener( 'keydown', event => {
		if ( event.key === 'Escape' && get( '#nav' ).classList.contains( 'open' ) ) {
			menu( false );
			toggle.focus();
		}
	} );

	async function request( action, data = new FormData() ) {
		data.set( 'nonce', nonce );
		data.set( 'action', action );
		const response = await fetch( ajax, { method: 'POST', body: data } );
		const result = await response.json().catch( () => null );
		if ( ! result?.success ) {
			throw new Error( result?.data?.message || 'Unable to save changes. Refresh the page and try again.' );
		}
		return result.data;
	}
	const dates = get( '#dates' );
	const list = get( '#classes' );
	const upcoming = get( '#upcoming' );
	const prev = get( '.week .prev' );
	const next = get( '.week .next' );
	const status = get( '#schedule-status' );
	let active = '';
	let days = [];
	const count = () => mobile.matches ? 4 : 7;
	function showDay( key ) {
		active = key;
		for ( const button of dates.children ) {
			button.setAttribute( 'aria-pressed', String( button.dataset.day === key ) );
		}
		list.replaceChildren();
		for ( const item of sessions.filter( session => day( session.start ) === key ) ) {
			const type = types[ item.type ];
			const row = get( '#row' ).content.firstElementChild.cloneNode( true );
			const join = row.querySelector( 'button' );
			row.querySelector( 'h3' ).textContent = type.name;
			row.querySelector( '.time' ).textContent = time( item.start );
			row.querySelector( '.duration' ).textContent = item.minutes + ' min';
			row.querySelector( '.level' ).textContent = type.level;
			row.querySelector( '.price' ).textContent = '$' + type.price;
			row.querySelector( '.spots' ).textContent = spots( item.remaining );
			if ( ! item.remaining ) {
				row.classList.add( 'full' );
				join.disabled = item.type === 'private';
			}
			join.dataset.session = item.id;
			join.textContent = item.remaining ? 'Book a Session' : join.disabled ? 'Booked' : 'Join waitlist';
			join.setAttribute( 'aria-label', join.textContent + ' · ' + type.name + ' at ' + time( item.start ) );
			join.addEventListener( 'click', () => book( item ) );
			list.append( row );
		}
	}
	function showDates( index ) {
		const page = Math.floor( Math.max( 0, index ) / count() ) * count();
		dates.replaceChildren();
		for ( const key of days.slice( page, page + count() ) ) {
			const button = document.createElement( 'button' );
			const label = document.createElement( 'span' );
			const number = document.createElement( 'b' );
			button.type = 'button';
			button.dataset.day = key;
			label.textContent = format( key + ' 12:00', { weekday: 'short' } );
			number.textContent = format( key + ' 12:00', { day: 'numeric', month: 'short' } );
			button.append( label, number );
			button.addEventListener( 'click', () => showDay( key ) );
			dates.append( button );
		}
		prev.disabled = page === 0;
		next.disabled = page + count() >= days.length;
		showDay( days[ index ] || days[0] || '' );
	}
	prev.addEventListener( 'click', () => showDates( ( Math.floor( days.indexOf( active ) / count() ) - 1 ) * count() ) );
	next.addEventListener( 'click', () => showDates( ( Math.floor( days.indexOf( active ) / count() ) + 1 ) * count() ) );
	mobile.addEventListener( 'change', () => showDates( days.indexOf( active ) ) );

	function render( items ) {
		sessions = items;
		days = [ ...new Set( sessions.map( item => day( item.start ) ) ) ];
		get( '.week' ).hidden = ! days.length;
		status.textContent = days.length ? '' : 'No sessions are scheduled yet. Ask about the next class below.';
		showDates( days.indexOf( active ) );
		const first = opening();
		upcoming.hidden = ! first;
		if ( first ) {
			upcoming.querySelector( 'strong' ).textContent = types[ first.type ].name;
			upcoming.querySelector( '.when' ).textContent = date( first.start ) + ' · ' + time( first.start );
			upcoming.querySelector( '.terms' ).textContent = first.minutes + ' min · $' + types[ first.type ].price;
			upcoming.querySelector( '.availability' ).textContent = spots( first.remaining );
		}
		for ( const link of all( '#gallery [data-join]' ) ) {
			const type = link.dataset.join;
			const item = opening( type );
			link.querySelector( 'span' ).textContent = item ? 'Join a Class Like This' : 'Ask About the Next Class';
			link.closest( 'article' ).querySelector( '[data-length]' ).textContent = ( item?.minutes || types[ type ].minutes ) + ' min';
		}
	}
	let revision = 0;
	async function refresh() {
		const id = ++revision;
		try {
			const latest = await request( 'pt_availability' );
			if ( id === revision ) render( latest );
		} catch {
			if ( id === revision ) status.textContent = 'Could not refresh availability. Reload the page to try again.';
		}
	}
	render( sessions );
	document.addEventListener( 'visibilitychange', () => {
		if ( ! document.hidden && ! get( 'dialog[open]' ) ) refresh();
	} );
	for ( const anchor of all( 'a[href="#schedule"]' ) ) anchor.addEventListener( 'click', refresh );
	upcoming.addEventListener( 'click', () => book( opening() ) );

	const gallery = get( '#lightbox' );
	const photos = all( '#gallery .photo' );
	let current = 0;
	function showPhoto( index ) {
		current = ( index + photos.length ) % photos.length;
		const button = photos[ current ];
		const image = button.querySelector( 'img' );
		const card = button.closest( 'article' );
		gallery.querySelector( 'img' ).src = image.src;
		gallery.querySelector( 'img' ).alt = image.alt;
		gallery.querySelector( 'h3' ).textContent = types[ button.dataset.type ].name;
		gallery.querySelector( 'p' ).textContent = card.querySelector( '.caption' ).textContent;
		gallery.querySelector( '.pill span' ).textContent = card.querySelector( '[data-join] span' ).textContent;
	}
	photos.forEach( ( photo, index ) => photo.addEventListener( 'click', () => {
		showPhoto( index );
		gallery.showModal();
	} ) );
	gallery.querySelector( '.prev' ).addEventListener( 'click', () => showPhoto( current - 1 ) );
	gallery.querySelector( '.next' ).addEventListener( 'click', () => showPhoto( current + 1 ) );
	gallery.addEventListener( 'keydown', event => {
		if ( event.key === 'ArrowRight' ) showPhoto( current + 1 );
		if ( event.key === 'ArrowLeft' ) showPhoto( current - 1 );
	} );
	let touch;
	gallery.addEventListener( 'touchstart', event => {
		touch = event.touches.length === 1 ? event.touches[0] : null;
	}, { passive: true } );
	gallery.addEventListener( 'touchend', event => {
		if ( ! touch ) return;
		const end = event.changedTouches[0];
		const dx = touch.clientX - end.clientX;
		if ( Math.abs( dx ) > Math.max( 45, Math.abs( touch.clientY - end.clientY ) ) ) {
			showPhoto( current + ( dx > 0 ? 1 : -1 ) );
		}
		touch = null;
	} );
	function join( type ) {
		const item = opening( type );
		if ( item ) return book( item );
		const field = get( '#contact-form textarea' );
		if ( ! field.value ) field.value = 'When is your next ' + types[ type ].name + ' session?';
		get( '#contact' ).scrollIntoView();
		field.focus( { preventScroll: true } );
	}
	gallery.querySelector( '.pill' ).addEventListener( 'click', () => {
		gallery.close();
		join( photos[ current ].dataset.type );
	} );
	for ( const link of all( '#gallery [data-join]' ) ) link.addEventListener( 'click', () => join( link.dataset.join ) );
	for ( const close of all( 'dialog .close' ) ) close.addEventListener( 'click', () => close.closest( 'dialog' ).close() );

	const dialog = get( '#booking' );
	const form = get( '#booking-form' );
	const receipt = get( '#booking-result' );
	let selected;
	function book( item ) {
		selected = item;
		const type = types[ item.type ];
		const wait = ! item.remaining;
		form.reset();
		form.hidden = false;
		receipt.hidden = true;
		get( '#book-title' ).textContent = wait ? 'Join the waitlist' : 'Book a Session';
		get( '.summary h3' ).textContent = type.name;
		get( '.summary .timing' ).textContent = date( item.start ) + ' · ' + time( item.start ) + ' ' + timeZone;
		get( '.summary .terms' ).textContent = item.minutes + ' min · $' + type.price + ' · ' + spots( item.remaining );
		form.elements.session_id.value = item.id;
		form.elements.waitlist.value = wait ? '1' : '0';
		get( '#policy' ).textContent = wait
			? 'This group is full. Joining the waitlist does not reserve a place.'
			: item.type === 'private' ? 'The trainer will review your request for this private session.'
				: 'The trainer will review your request. If someone takes the last spot first, you’ll join the waitlist.';
		form.querySelector( 'button span' ).textContent = wait ? 'Join waitlist' : 'Request a spot';
		form.querySelector( '.response' ).textContent = '';
		dialog.showModal();
		dialog.scrollTop = 0;
	}
	get( '#other-times' ).addEventListener( 'click', () => dialog.close() );
	get( '#write-review' )?.addEventListener( 'click', () => {
		get( '#review-form .response' ).textContent = '';
		get( '#review-dialog' ).showModal();
	} );

	function handle( element, action ) {
		if ( ! element ) return;
		const submit = element.querySelector( '[type=submit]' );
		const notice = element.querySelector( '.response' );
		element.addEventListener( 'submit', async event => {
			event.preventDefault();
			if ( submit.disabled ) return;
			notice.textContent = 'Sending…';
			notice.classList.remove( 'error' );
			notice.classList.add( 'loading' );
			submit.disabled = true;
			const modal = element.closest( 'dialog' );
			if ( modal ) modal.querySelector( '.close' ).disabled = true;
			if ( element === form ) get( '#other-times' ).hidden = true;
			try {
				const data = new FormData( element );
				if ( element === form ) {
					data.set( 'type', selected.type );
					data.set( 'start', selected.start );
					data.set( 'minutes', selected.minutes );
					data.set( 'price', types[ selected.type ].price );
				}
				const result = await request( action, data );
				if ( element === form ) {
					revision++;
					render( result.sessions );
					form.hidden = true;
					receipt.hidden = false;
					get( '#book-title' ).textContent = result.status === 'waitlisted' ? 'On the waitlist' : 'Request received';
					get( '.summary .terms' ).textContent = selected.minutes + ' min · $' + types[ selected.type ].price;
					receipt.querySelector( 'p' ).textContent = result.message;
					receipt.focus();
					dialog.scrollTop = 0;
				} else {
					notice.textContent = result.message;
					notice.scrollIntoView( { block: 'nearest' } );
				}
				element.reset();
			} catch ( error ) {
				notice.classList.add( 'error' );
				notice.textContent = error instanceof TypeError ? 'Check your connection and try again.' : error.message;
				notice.scrollIntoView( { block: 'nearest' } );
				if ( element === form ) refresh();
			} finally {
				notice.classList.remove( 'loading' );
				submit.disabled = false;
				if ( modal ) modal.querySelector( '.close' ).disabled = false;
				if ( element === form ) get( '#other-times' ).hidden = false;
			}
		} );
		element.closest( 'dialog' )?.addEventListener( 'cancel', event => {
			if ( submit.disabled ) event.preventDefault();
		} );
	}
	handle( form, 'pt_book' );
	handle( get( '#review-form' ), 'pt_review' );
	handle( get( '#contact-form' ), 'pt_message' );
} )();
