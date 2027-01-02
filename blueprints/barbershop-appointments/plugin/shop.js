( () => {
	const find = selector => document.querySelector( selector );
	const all = selector => Array.from( document.querySelectorAll( selector ) );
	const nav = find( '#navigation' );
	const toggle = find( '.toggle' );
	function menu( open ) {
		toggle.setAttribute( 'aria-expanded', String( open ) );
		nav.classList.toggle( 'expanded', open );
	}
	toggle.addEventListener( 'click', () => menu( ! nav.classList.contains( 'expanded' ) ) );
	nav.addEventListener( 'click', () => menu( false ) );
	document.addEventListener( 'keydown', event => {
		if ( event.key === 'Escape' && nav.classList.contains( 'expanded' ) ) {
			menu( false );
			toggle.focus();
		}
	} );

	const gallery = find( '#gallery' );
	const photos = all( '[data-preview]' );
	const form = find( '#appointment' );
	const fields = form.elements;
	const services = Object.fromEntries( Array.from( fields.service.options, option => [
		option.value, { name: option.text, minutes: Number( option.dataset.minutes ), price: Number( option.dataset.price ) },
	] ) );
	const barbers = Object.fromEntries( Array.from( fields.barber.options, option => [ option.value, option.text ] ) );
	let current = 0;

	function showCut( index ) {
		current = ( index + photos.length ) % photos.length;
		const button = photos[ current ];
		const image = button.querySelector( 'img' );
		const cut = services[ button.dataset.preview ];
		const trigger = button.closest( 'article' ).querySelector( '[data-book]' );
		const enlarged = gallery.querySelector( 'img' );
		enlarged.src = image.src;
		enlarged.alt = image.alt;
		gallery.querySelector( 'h3' ).textContent = cut.name;
		gallery.querySelector( 'p' ).textContent = '$' + cut.price + ' · ' + cut.minutes + ' min · ' + barbers[ trigger.dataset.barber ];
		Object.assign( gallery.querySelector( '[data-book]' ).dataset, trigger.dataset );
	}
	photos.forEach( ( button, index ) => button.addEventListener( 'click', () => {
		showCut( index );
		gallery.showModal();
	} ) );
	gallery.querySelector( '.prev' ).addEventListener( 'click', () => showCut( current - 1 ) );
	gallery.querySelector( '.next' ).addEventListener( 'click', () => showCut( current + 1 ) );
	gallery.addEventListener( 'keydown', event => {
		if ( event.key === 'ArrowRight' ) showCut( current + 1 );
		if ( event.key === 'ArrowLeft' ) showCut( current - 1 );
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
			showCut( current + ( dx > 0 ? 1 : -1 ) );
		}
		touch = null;
	} );
	for ( const close of all( 'dialog .close' ) ) {
		close.addEventListener( 'click', () => close.closest( 'dialog' ).close() );
	}

	const dialog = find( '#booking' );
	const title = find( '#book-title' );
	const times = find( '#times' );
	const next = find( '#continue' );
	const contact = find( '#contact' );
	const receipt = find( '#receipt' );
	const error = form.querySelector( '.error' );
	const submit = form.querySelector( '[type="submit"]' );
	const selection = find( '#selection' );
	let calendar = {};
	let options = {};
	let selected = null;
	let refresh;
	const cost = value => '$' + value;
	function order() {
		const item = { ...services[ fields.service.value ] };
		if ( fields.beard.checked && ! fields.beard.disabled ) {
			item.name += ' + ' + services.beard.name;
			item.minutes += services.beard.minutes;
			item.price += services.beard.price;
		}
		return item;
	}
	function clock( time, add = 0 ) {
		const [ hours, minutes ] = time.split( ':' ).map( Number );
		const total = hours * 60 + minutes + add;
		const hour = Math.floor( total / 60 );
		return ( hour % 12 || 12 ) + ':' + String( total % 60 ).padStart( 2, '0' ) + ( hour >= 12 ? ' PM' : ' AM' );
	}

	// "First available" resolves to a real barber before the visitor continues.
	function available( barber, minutes ) {
		const result = {};
		for ( const [ date, day ] of Object.entries( calendar ) ) {
			const choices = {};
			for ( const [ id, starts ] of Object.entries( day.slots ) ) {
				if ( barber !== 'any' && barber !== id ) continue;
				for ( const [ start, free ] of Object.entries( starts ) ) {
					if ( free >= minutes && ! choices[ start ] ) choices[ start ] = id;
				}
			}
			if ( Object.keys( choices ).length ) result[ date ] = choices;
		}
		return result;
	}
	function updateNext() {
		const free = available( 'any', services.classic.minutes );
		const date = Object.keys( free )[0];
		find( '#next-slot' ).textContent = date
			? calendar[ date ].label + ' · ' + clock( Object.keys( free[ date ] ).sort()[0] )
			: 'No openings in the next 14 days';
	}
	function chooseTime( button ) {
		for ( const option of times.children ) option.setAttribute( 'aria-pressed', String( button === option ) );
		const day = fields.day.value;
		const time = button.dataset.time;
		const barber = options[ day ][ time ];
		selected = { day, time, barber };
		selection.textContent = barbers[ barber ] + ' · ' + clock( time ) + ' – ' + clock( time, order().minutes );
		next.disabled = false;
	}
	function showTimes( preferred = '' ) {
		selected = null;
		times.replaceChildren();
		next.disabled = true;
		const slots = options[ fields.day.value ];
		if ( ! slots ) {
			selection.textContent = 'No openings in the next 14 days. Try another barber or service.';
			return;
		}
		for ( const time of Object.keys( slots ).sort() ) {
			const button = document.createElement( 'button' );
			button.type = 'button';
			button.dataset.time = time;
			button.textContent = clock( time );
			button.addEventListener( 'click', () => chooseTime( button ) );
			times.append( button );
		}
		const first = Array.from( times.children ).find( el => el.dataset.time >= preferred ) || times.firstChild;
		chooseTime( first );
		times.scrollTop = first.offsetTop - times.firstChild.offsetTop;
	}
	function showDates() {
		const day = fields.day.value;
		const time = selected?.time || '';
		fields.beard.disabled = fields.service.value === 'beard';
		find( '.addon' ).hidden = fields.beard.disabled;
		if ( fields.beard.disabled ) fields.beard.checked = false;
		const item = order();
		find( '#duration' ).textContent = item.minutes + ' min';
		find( '#cost' ).textContent = cost( item.price );
		options = available( fields.barber.value, item.minutes );
		fields.day.replaceChildren();
		const dates = Object.keys( options );
		for ( const date of dates ) {
			fields.day.add( new Option( calendar[ date ].label, date ) );
		}
		fields.day.disabled = ! fields.day.length;
		// If a longer service no longer fits, suggest the next opening, even across days.
		if ( day && dates.length ) {
			const later = dates.find( date => date > day || ( date === day && Object.keys( options[ date ] ).some( start => start >= time ) ) );
			fields.day.value = later || dates[ dates.length - 1 ];
		}
		showTimes( day === fields.day.value ? time : '' );
	}
	for ( const field of [ fields.service, fields.beard, fields.barber ] ) field.addEventListener( 'change', showDates );
	fields.day.addEventListener( 'change', () => showTimes() );

	function showContact( open ) {
		title.textContent = open ? 'Your details' : 'Book a Cut';
		find( '#choose' ).hidden = open;
		contact.disabled = contact.hidden = ! open;
		dialog.scrollTop = 0;
	}
	async function reload() {
		refresh?.abort();
		refresh = new AbortController();
		const data = new FormData();
		data.set( 'action', 'ba_availability' );
		data.set( 'nonce', fields.nonce.value );
		form.setAttribute( 'aria-busy', 'true' );
		next.disabled = true;
		times.replaceChildren();
		selection.textContent = 'Checking openings…';
		try {
			const response = await fetch( form.action, { method: 'POST', body: data, signal: refresh.signal } );
			const result = await response.json();
			if ( ! result.success ) throw new Error();
			calendar = result.data;
			updateNext();
			showDates();
		} catch ( exception ) {
			if ( exception.name === 'AbortError' ) return;
			selection.textContent = 'Could not load openings. Please refresh the page.';
		}
		form.removeAttribute( 'aria-busy' );
	}
	for ( const button of all( '[data-book]' ) ) {
		button.addEventListener( 'click', () => {
			gallery.close();
			form.reset();
			form.hidden = false;
			receipt.hidden = true;
			error.textContent = '';
			fields.service.value = button.dataset.service || 'classic';
			fields.barber.value = button.dataset.barber || 'any';
			fields.day.replaceChildren();
			calendar = {};
			showContact( false );
			showDates();
			dialog.showModal();
			reload();
		} );
	}
	next.addEventListener( 'click', () => {
		if ( ! selected ) return;
		const item = order();
		const line = [ item.name, calendar[ selected.day ].label + ' · ' + selection.textContent, item.minutes + ' min · ' + cost( item.price ) ].join( '\n' );
		for ( const summary of dialog.querySelectorAll( '.summary' ) ) summary.textContent = line;
		error.textContent = '';
		showContact( true );
		form.querySelector( '[name=name]' ).focus();
	} );
	find( '#back' ).addEventListener( 'click', () => {
		error.textContent = '';
		showContact( false );
		next.focus();
	} );
	dialog.addEventListener( 'cancel', event => {
		if ( submit.disabled ) event.preventDefault();
	} );
	form.addEventListener( 'submit', async event => {
		event.preventDefault();
		if ( ! selected || submit.disabled || contact.hidden ) return;
		const item = order();
		const data = new FormData( form );
		data.set( 'action', 'ba_book' );
		data.set( 'barber', selected.barber );
		data.set( 'time', selected.time );
		data.set( 'minutes', item.minutes );
		data.set( 'price', item.price );
		error.textContent = '';
		const lock = busy => {
			submit.disabled = find( '#back' ).disabled = dialog.querySelector( '.close' ).disabled = busy;
		};
		lock( true );
		try {
			const response = await fetch( form.action, { method: 'POST', body: data } );
			const result = await response.json();
			if ( ! result.success ) {
				if ( response.status === 409 ) {
					showContact( false );
					await reload();
				}
				error.textContent = result.data?.message || 'Could not save your request. Please try again.';
				error.scrollIntoView( { block: 'nearest' } );
				return;
			}
			title.textContent = 'Request received';
			form.hidden = true;
			receipt.hidden = false;
			receipt.querySelector( '.message' ).textContent = result.data.message;
			receipt.focus();
			dialog.scrollTop = 0;
			await reload();
		} catch {
			error.textContent = 'Could not reach the shop. Check your connection and try again.';
		} finally {
			lock( false );
		}
	} );
} )();
