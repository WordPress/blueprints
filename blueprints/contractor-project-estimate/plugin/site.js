( () => {
	const get = selector => document.querySelector( selector );
	const all = selector => Array.from( document.querySelectorAll( selector ) );
	const nav = get( '#nav' );
	const toggle = get( '#menu' );
	function menu( open ) {
		nav.classList.toggle( 'open', open );
		toggle.setAttribute( 'aria-expanded', String( open ) );
	}
	toggle.addEventListener( 'click', () => menu( ! nav.classList.contains( 'open' ) ) );
	nav.addEventListener( 'click', () => menu( false ) );
	document.addEventListener( 'keydown', event => {
		if ( event.key === 'Escape' && nav.classList.contains( 'open' ) ) {
			menu( false );
			toggle.focus();
		}
	} );

	const cards = all( '.gallery article' );
	const pairs = all( '.showcase .pair' );
	const slider = get( '#split' );
	const compare = get( '#compare' );
	const start = get( '#start' );
	let project = 0;
	function divide() {
		compare.style.setProperty( '--split', slider.value + '%' );
		slider.setAttribute( 'aria-valuetext', slider.value + '% before, ' + ( 100 - slider.value ) + '% after' );
		const edge = compare.clientWidth < 600 ? 26 : 18;
		compare.querySelector( '.left' ).hidden = Number( slider.value ) < edge;
		compare.querySelector( '.right' ).hidden = Number( slider.value ) > 100 - edge;
	}
	function selectProject( index ) {
		project = ( index + pairs.length ) % pairs.length;
		pairs.forEach( ( pair, i ) => { pair.hidden = i !== project; } );
		const card = cards[ project ];
		const title = get( '#current-project' );
		title.textContent = card.querySelector( 'h3' ).textContent;
		title.href = '#' + card.id;
		start.dataset.service = card.dataset.kind;
		start.dataset.project = card.dataset.id;
		get( '#counter' ).textContent = [ project + 1, cards.length ].map( n => String( n ).padStart( 2, '0' ) ).join( ' / ' );
		slider.value = 36;
		divide();
	}
	if ( slider ) {
		slider.addEventListener( 'input', divide );
		new ResizeObserver( divide ).observe( compare );
		compare.querySelector( '.prev' )?.addEventListener( 'click', () => selectProject( project - 1 ) );
		compare.querySelector( '.next' )?.addEventListener( 'click', () => selectProject( project + 1 ) );
		cards.forEach( ( card, index ) => card.querySelector( '.preview' ).addEventListener( 'click', () => {
			selectProject( index );
			slider.focus( { preventScroll: true } );
		} ) );
		selectProject( 0 );
	}

	const reviews = all( '#reviews figure' );
	let review = 0;
	function showReview( index ) {
		review = ( index + reviews.length ) % reviews.length;
		reviews.forEach( ( entry, i ) => { entry.hidden = review !== i; } );
	}
	get( '#reviews .prev' )?.addEventListener( 'click', () => showReview( review - 1 ) );
	get( '#reviews .next' )?.addEventListener( 'click', () => showReview( review + 1 ) );

	const form = get( '#estimate-form' );
	const fields = form.elements;
	const details = get( '#details' );
	const location = get( '#location' );
	const match = get( '#match' );
	const error = get( '#estimate-error' );
	const restart = get( '#restart' );
	const receipt = get( '#receipt' );
	function service( id ) {
		const roof = fields.service.value === 'roofing';
		get( '#roof' ).hidden = fields.roof_job.disabled = ! roof;
		const choices = cards.filter( card => card.dataset.kind === fields.service.value );
		const card = choices.find( item => item.dataset.id === id ) || choices[0];
		fields.project.value = card?.dataset.id || '';
		match.hidden = ! card;
		if ( card ) {
			match.querySelector( 'strong' ).textContent = card.querySelector( 'h3' ).textContent;
			match.querySelector( 'img' ).src = card.querySelector( 'img' ).src;
			match.querySelector( 'a' ).href = '#' + card.id;
		}
	}
	function method() {
		const phone = fields.method.value === 'phone';
		get( '#contact-label' ).textContent = phone ? 'Phone number' : 'Email address';
		fields.contact.type = fields.contact.autocomplete = phone ? 'tel' : 'email';
		fields.contact.maxLength = phone ? 32 : 254;
	}
	function step( contact ) {
		error.textContent = '';
		restart.hidden = true;
		location.hidden = contact;
		details.disabled = details.hidden = ! contact;
		if ( contact ) {
			const choice = fields.service.value === 'roofing' ? fields.roof_job : fields.service;
			get( '.summary strong' ).textContent = choice.selectedOptions[0].text + ' · ' + fields.zip.value;
		}
	}
	function begin( link ) {
		if ( form.hasAttribute( 'aria-busy' ) ) return;
		if ( receipt.hidden === false ) {
			form.reset();
			fields.ticket.value = '';
			method();
		}
		form.hidden = false;
		receipt.hidden = true;
		step( false );
		if ( link ) fields.service.value = link.dataset.service;
		service( link?.dataset.project );
	}
	for ( const link of all( '[data-service]' ) ) link.addEventListener( 'click', () => begin( link ) );
	get( '#again' ).addEventListener( 'click', () => {
		begin();
		fields.service.focus();
	} );
	fields.service.addEventListener( 'change', () => service() );
	fields.method.addEventListener( 'change', () => {
		fields.contact.value = '';
		method();
	} );
	get( '#edit' ).addEventListener( 'click', () => {
		step( false );
		fields.zip.focus();
	} );
	restart.addEventListener( 'click', () => {
		fields.ticket.value = '';
		step( false );
		fields.zip.focus();
	} );
	service();

	form.addEventListener( 'submit', async event => {
		event.preventDefault();
		if ( form.hasAttribute( 'aria-busy' ) ) return;
		const checking = details.hidden;
		const data = new FormData( form );
		data.set( 'action', checking ? 'oak_area' : 'oak_estimate' );
		const button = get( checking ? '#check-area' : '#send' );
		const label = button.firstChild.nodeValue;
		button.firstChild.nodeValue = checking ? 'Checking…' : 'Sending…';
		error.textContent = '';
		restart.hidden = true;
		form.setAttribute( 'aria-busy', 'true' );
		form.inert = true;
		try {
			const response = await fetch( form.action, { method: 'POST', body: data } );
			const result = await response.json();
			if ( ! result.success ) {
				if ( result.data?.location ) step( false );
				if ( response.status === 422 ) get( '#zip-list' ).open = true;
				error.textContent = result.data?.message || 'Check your details and try again.';
				restart.hidden = ! result.data?.reference;
			} else if ( checking ) {
				// Rechecking coverage is still part of the same request.
				if ( ! fields.ticket.value ) fields.ticket.value = result.data.ticket;
				step( true );
			} else {
				get( '#reference' ).textContent = result.data.reference + ' · ' + get( '.summary strong' ).textContent;
				form.hidden = true;
				receipt.hidden = false;
				receipt.focus();
				receipt.scrollIntoView( { block: 'center' } );
			}
		} catch {
			error.textContent = 'Could not reach the contractor. Check your connection and try again.';
		} finally {
			button.firstChild.nodeValue = label;
			form.inert = false;
			form.removeAttribute( 'aria-busy' );
			if ( error.textContent ) {
				if ( ! restart.hidden ) restart.focus();
				error.scrollIntoView( { block: 'nearest' } );
			} else if ( checking ) {
				fields.scope.focus( { preventScroll: true } );
				details.scrollIntoView( { block: 'start' } );
			}
		}
	} );
} )();
