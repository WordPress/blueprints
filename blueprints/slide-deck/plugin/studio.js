( () => {
	document.body.classList.toggle( 'pg-embedded', window.self !== window.top );
	const find = ( selector ) => document.querySelector( selector );
	document.querySelectorAll( '[data-help]' ).forEach( ( button ) => {
		button.onclick = () => {
			const dialog = document.getElementById( button.dataset.help );
			dialog.showModal();
			dialog.querySelector( 'h2' ).focus();
		};
	} );

	// Include the slide heading in the live announcement without repeating it visually.
	function announce( output, slide, number, total ) {
		const title = document.createElement( 'span' );
		title.className = 'screen-reader-text';
		title.textContent = ' ' + ( slide.querySelector( 'h2' )?.textContent || '' );
		output.replaceChildren( number + ' / ' + total, title );
	}

	// Keep the submitter's value in the POST while blocking repeated clicks.
	document.querySelectorAll( '.pg-gallery form' ).forEach( ( form ) => {
		form.addEventListener( 'submit', ( event ) => {
			if ( form.hasAttribute( 'aria-busy' ) ) {
				event.preventDefault();
				return;
			}
			form.setAttribute( 'aria-busy', 'true' );
		} );
		window.addEventListener( 'pageshow', () => form.removeAttribute( 'aria-busy' ) );
	} );

	function parsePlan( raw ) {
		const plan = JSON.parse( raw );
		const integer = ( value, min, max ) => Number.isInteger( value ) && value >= min && value <= max;
		const text = ( value, max, required = false ) => typeof value === 'string' &&
			Array.from( value ).length <= max && ( ! required || value.trim() ) && ! /[\u0000-\u001f\u007f]/.test( value );

		if ( plan?.type !== 'wordcamp-presentation-plan' || plan.schemaVersion !== 1 ||
			! text( plan.title, 120, true ) || ! text( plan.audience, 140 ) ||
			! Array.isArray( plan.objectives ) || plan.objectives.length > 5 ||
			! plan.objectives.every( ( item ) => text( item, 240, true ) ) ||
			! integer( plan.durationSeconds, 60, 14400 ) || ! integer( plan.questionsSeconds ?? 0, 0, 3600 ) ||
			! Array.isArray( plan.sections ) || ! integer( plan.sections.length, 1, 60 ) ||
			! plan.sections.every( ( item ) => typeof item?.id === 'string' && /^[a-z0-9-]{1,64}$/.test( item.id ) &&
				text( item.title, 1000, true ) && integer( item.durationSeconds, 1, 14400 ) ) ||
			new Set( plan.sections.map( ( item ) => item.id ) ).size !== plan.sections.length ||
			plan.sections.reduce( ( total, item ) => total + item.durationSeconds, 0 ) !== plan.durationSeconds ) {
			throw new Error( 'Invalid plan' );
		}
		// Submit only the public plan fields, even if a file contains extra notes.
		const { schemaVersion, type, title, audience, objectives, durationSeconds, questionsSeconds } = plan;
		const sections = plan.sections.map( ( { id, title, durationSeconds } ) => ( { id, title, durationSeconds } ) );
		return { schemaVersion, type, title, audience, objectives, durationSeconds, questionsSeconds, sections };
	}

	const planFile = find( '#pg-plan-file' );
	if ( planFile ) {
		const data = find( '#pg-plan-data' );
		const preview = find( '#pg-plan-preview' );
		const status = find( '#pg-plan-status' );
		const create = find( '#pg-plan-create' );
		const time = ( seconds ) => Math.floor( seconds / 60 ) + ':' + String( seconds % 60 ).padStart( 2, '0' );
		let generation = 0;

		async function readPlan() {
			const current = ++generation;
			data.value = '';
			preview.replaceChildren();
			create.disabled = true;
			status.textContent = '';
			const file = planFile.files[ 0 ];
			if ( ! file ) return;
			try {
				if ( file.size > 32768 ) throw new Error( 'File too large' );
				const raw = await file.text();
				if ( current !== generation ) return;
				const plan = parsePlan( raw );
				const count = plan.sections.length;
				const heading = document.createElement( 'strong' );
				heading.textContent = plan.title;
				status.append( heading, [
					count + ( count === 1 ? ' section' : ' sections' ),
					time( plan.durationSeconds ) + ' talk',
					plan.questionsSeconds && time( plan.questionsSeconds ) + ' Q&A',
				].filter( Boolean ).join( ' · ' ) );
				if ( plan.audience ) status.append( document.createElement( 'br' ), 'Audience: ' + plan.audience );
				if ( plan.objectives.length ) status.append( document.createElement( 'br' ), 'Objectives: ' + plan.objectives.join( ' / ' ) );
				for ( const section of plan.sections ) {
					const item = document.createElement( 'li' );
					const duration = document.createElement( 'span' );
					duration.textContent = time( section.durationSeconds );
					item.append( duration, section.title );
					preview.append( item );
				}
				data.value = JSON.stringify( plan );
				create.disabled = false;
			} catch {
				if ( current === generation ) {
					status.textContent = 'Invalid or unsupported presentation plan. Choose a JSON file from Export plan in Talk Rehearsal (up to 32 KB).';
				}
			}
		}
		planFile.addEventListener( 'change', readPlan );
		window.addEventListener( 'pageshow', readPlan );
	}

	function onSwipe( surface, move ) {
		let start;
		surface.addEventListener( 'touchstart', ( event ) => {
			start = event.touches.length === 1 ? event.touches[ 0 ] : null;
		}, { passive: true } );
		surface.addEventListener( 'touchcancel', () => { start = null; } );
		surface.addEventListener( 'touchend', ( event ) => {
			if ( ! start ) return;
			const end = event.changedTouches[ 0 ];
			const dx = end.clientX - start.clientX;
			if ( Math.abs( dx ) > Math.max( 45, Math.abs( end.clientY - start.clientY ) ) ) {
				move( dx < 0 ? 1 : -1 );
			}
			start = null;
		} );
	}

	const reducedMotion = window.matchMedia( '(prefers-reduced-motion: reduce)' );
	const picker = find( '.pg-picker' );
	if ( picker ) {
		const form = picker.closest( 'form' );
		const starter = find( '#pg-starter' );
		const stage = find( '.pg-stage' );
		const strip = find( '.pg-strip' );
		const pager = find( '.pg-pager' );
		const [ back, forward ] = pager.querySelectorAll( 'button' );
		const styleName = find( '.pg-style-name' );
		let slides;
		let current = 0;

		function show( index, animate = true ) {
			const direction = index < current ? -1 : 1;
			current = ( index + slides.length ) % slides.length;
			const slide = slides[ current ].cloneNode( true );
			slide.dataset.design = form.elements.design.value;
			stage.replaceChildren( slide );
			if ( animate && ! reducedMotion.matches && slide.animate ) {
				slide.animate( [ { opacity: .6, transform: 'translateX(' + direction * 4 + '%)' }, { opacity: 1, transform: 'none' } ], {
					duration: 190, easing: 'ease-out',
				} );
			}
			strip.querySelector( '[aria-current]' )?.removeAttribute( 'aria-current' );
			const frame = strip.children[ current ];
			const button = frame.querySelector( 'button' );
			button.setAttribute( 'aria-current', 'true' );
			strip.scrollLeft = frame.offsetLeft - ( strip.clientWidth - button.clientWidth ) / 2;
			announce( pager.querySelector( 'output' ), slide, current + 1, slides.length );
		}

		function updateStyleName() {
			styleName.textContent = find( '.pg-choice :checked ~ strong' ).textContent;
		}

		function selectTemplate() {
			slides = document.getElementById( 'pg-example-' + starter.value ).content.children;
			updateStyleName();
			strip.replaceChildren();
			Array.from( slides ).forEach( ( slide, index ) => {
				const frame = document.createElement( 'div' );
				const thumbnail = slide.cloneNode( true );
				thumbnail.dataset.design = form.elements.design.value;
				thumbnail.inert = true;
				const button = document.createElement( 'button' );
				button.type = 'button';
				button.setAttribute( 'aria-label', ( index + 1 ) + '. ' + slide.querySelector( 'h2' ).textContent );
				button.onclick = () => show( index );
				frame.append( thumbnail, button );
				strip.append( frame );
			} );
			show( 0, false );
		}

		starter.addEventListener( 'change', selectTemplate );
		find( '.pg-choices' ).addEventListener( 'change', () => {
			updateStyleName();
			picker.querySelectorAll( '.pg-slide' ).forEach( ( slide ) => {
				slide.dataset.design = form.elements.design.value;
			} );
		} );
		back.onclick = () => show( current - 1 );
		forward.onclick = () => show( current + 1 );
		selectTemplate();

		const preview = find( '.pg-preview' );
		const canvas = preview.parentElement;
		const dialog = find( '#pg-lightbox' );
		const expand = find( '#pg-expand' );
		const [ expandLabel, closeLabel ] = expand.children;

		// Move the existing preview so the selected slide and its controls stay in sync.
		expand.onclick = () => {
			if ( dialog.open ) {
				dialog.close();
				return;
			}
			dialog.append( preview );
			expandLabel.hidden = true;
			closeLabel.hidden = false;
			dialog.showModal();
			show( current, false );
			expand.focus();
		};
		dialog.addEventListener( 'close', () => {
			canvas.append( preview );
			expandLabel.hidden = false;
			closeLabel.hidden = true;
			show( current, false );
			expand.focus();
		} );
		preview.addEventListener( 'keydown', ( event ) => {
			if ( event.altKey || event.ctrlKey || event.metaKey ) return;
			const target = {
				ArrowRight: current + 1, ArrowLeft: current - 1, Home: 0, End: slides.length - 1,
			}[ event.key ];
			if ( target === undefined ) return;
			event.preventDefault();
			show( target );
			if ( strip.contains( event.target ) ) {
				strip.querySelector( '[aria-current]' ).focus( { preventScroll: true } );
			}
		} );
		onSwipe( stage, ( direction ) => show( current + direction ) );
		find( '.pg-alternatives a' ).onclick = () => {
			find( '#pg-plan-design' ).value = form.elements.design.value;
		};

		picker.addEventListener( 'keydown', ( event ) => {
			if ( event.key === 'Enter' && event.target.matches( '[name="design"]' ) ) {
				event.preventDefault();
				form.requestSubmit( picker.querySelector( '[value="starter"]' ) );
			}
		} );
		window.addEventListener( 'pageshow', ( event ) => {
			if ( event.persisted ) {
				selectTemplate();
			}
		} );
	}

	const deck = find( '.pg-deck' );
	if ( ! deck ) {
		return;
	}

	const slides = Array.from( deck.querySelectorAll( ':scope > .pg-slide' ) );
	const controls = find( '.pg-controls' );
	const present = find( '#pg-present' );
	const previous = find( '#pg-prev' );
	const next = find( '#pg-next' );
	const full = find( '#pg-full' );
	const jump = find( '#pg-jump' );
	const effect = find( '#pg-transition' );
	const pickerLabel = effect.closest( 'label' );
	let current = 0;
	let animation;

	function updateMotion() {
		pickerLabel.hidden = slides.length < 2 || ! document.startViewTransition || reducedMotion.matches;
		if ( reducedMotion.matches ) {
			animation?.skipTransition();
		}
	}
	updateMotion();
	if ( document.startViewTransition ) {
		reducedMotion.addEventListener( 'change', updateMotion );
	}

	find( '#pg-print' ).onclick = () => window.print();
	present.disabled = ! slides.length;
	full.hidden = ! document.fullscreenEnabled;

	slides.forEach( ( slide, index ) => {
		const title = slide.querySelector( 'h1,h2,h3,h4,h5,h6' )?.textContent || '';
		jump.add( new Option( ( index + 1 ) + '. ' + title, index ) );
	} );
	jump.onchange = () => go( jump.selectedIndex );

	function showSlide() {
		jump.selectedIndex = current;
		deck.querySelector( '.pg-active' )?.classList.remove( 'pg-active' );
		slides[ current ].classList.add( 'pg-active' );
		previous.setAttribute( 'aria-disabled', String( current === 0 ) );
		next.setAttribute( 'aria-disabled', String( current === slides.length - 1 ) );
		announce( controls.querySelector( 'output' ), slides[ current ], current + 1, slides.length );
		window.scrollTo( 0, 0 );
	}

	function go( index ) {
		const target = Math.min( slides.length - 1, Math.max( 0, index ) );
		if ( target === current ) {
			return;
		}

		const backwards = target < current;
		current = target;
		animation?.skipTransition();
		if ( pickerLabel.hidden || effect.value === 'none' ) {
			showSlide();
			return;
		}

		deck.dataset.transition = effect.value === 'slide' && backwards ? 'back' : effect.value;
		// A second key press or Exit can supersede a pending snapshot.
		const transition = document.startViewTransition( () => {
			if ( animation === transition ) {
				showSlide();
			}
		} );
		animation = transition;
		// Skipping a snapshot rejects ready, but the DOM update still runs.
		transition.ready.catch( () => {} );
		transition.finished.then( () => {
			if ( animation === transition ) {
				animation = null;
			}
		} );
	}

	present.onclick = () => {
		document.body.classList.add( 'pg-playing' );
		controls.hidden = false;
		current = 0;
		showSlide();
		find( '#pg-exit' ).focus();
	};

	async function exit() {
		animation?.skipTransition();
		animation = null;
		delete deck.dataset.transition;
		if ( document.fullscreenElement ) {
			await document.exitFullscreen();
		}
		document.body.classList.remove( 'pg-playing' );
		controls.hidden = true;
		slides[ current ].tabIndex = -1;
		slides[ current ].focus( { preventScroll: true } );
		slides[ current ].scrollIntoView( { block: 'center' } );
	}

	previous.onclick = () => go( current - 1 );
	next.onclick = () => go( current + 1 );
	find( '#pg-exit' ).onclick = exit;
	full.onclick = async () => {
		try {
			if ( document.fullscreenElement ) {
				await document.exitFullscreen();
			} else {
				await document.documentElement.requestFullscreen();
			}
		} catch {
			// Embedded hosts may deny fullscreen even when the API is present.
			full.hidden = true;
		}
	};

	document.addEventListener( 'keydown', ( event ) => {
		if ( controls.hidden || event.altKey || event.ctrlKey || event.metaKey ||
			event.target.closest( 'input, textarea, [contenteditable]' ) ||
			( event.target === jump && event.key !== 'Escape' ) ) {
			return;
		}
		switch ( event.key ) {
			case 'ArrowRight':
			case 'PageDown':
				go( current + 1 );
				break;
			case 'ArrowLeft':
			case 'PageUp':
				go( current - 1 );
				break;
			case 'Home':
				go( 0 );
				break;
			case 'End':
				go( slides.length - 1 );
				break;
			case 'Escape':
				exit();
				break;
			default:
				return;
		}
		event.preventDefault();
	} );

	onSwipe( deck, ( direction ) => {
		if ( ! controls.hidden ) go( current + direction );
	} );
} )();
