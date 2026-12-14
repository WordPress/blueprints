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

	const picker = find( '.pg-picker' );
	if ( picker ) {
		const choices = picker.querySelectorAll( '[name="starter"]' );
		const previews = picker.querySelectorAll( '[data-starter]' );
		const pager = find( '.pg-pager' );
		const [ back, forward ] = pager.querySelectorAll( 'button' );
		let selected;
		let current = 0;

		function show( index ) {
			const slides = selected.children;
			current = ( index + slides.length ) % slides.length;
			Array.from( slides ).forEach( ( slide, i ) => {
				slide.hidden = i !== current;
			} );
			announce( pager.querySelector( 'output' ), slides[ current ], current + 1, slides.length );
		}

		function selectTemplate() {
			const choice = picker.querySelector( ':checked' );
			previews.forEach( ( preview ) => {
				preview.hidden = preview.dataset.starter !== choice.value;
				if ( ! preview.hidden ) {
					selected = preview;
				}
			} );
			show( 0 );
		}

		choices.forEach( ( choice ) => choice.addEventListener( 'change', selectTemplate ) );
		back.onclick = () => show( current - 1 );
		forward.onclick = () => show( current + 1 );
		selectTemplate();
		pager.hidden = false;

		const form = picker.closest( 'form' );
		// The separate blank deck button comes first in the form.
		picker.addEventListener( 'keydown', ( event ) => {
			if ( event.key === 'Enter' && event.target.matches( '[name="starter"]' ) ) {
				event.preventDefault();
				form.requestSubmit( picker.querySelector( '[value="starter"]' ) );
			}
		} );
		form.addEventListener( 'submit', ( event ) => {
			if ( form.hasAttribute( 'aria-busy' ) ) {
				event.preventDefault();
				return;
			}
			form.setAttribute( 'aria-busy', 'true' );
		} );
		window.addEventListener( 'pageshow', () => {
			form.removeAttribute( 'aria-busy' );
			if ( selected.dataset.starter !== picker.querySelector( ':checked' ).value ) {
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
	const effect = find( '#pg-transition' );
	const pickerLabel = effect.closest( 'label' );
	const reducedMotion = window.matchMedia( '(prefers-reduced-motion: reduce)' );
	let current = 0;
	let animation;
	let touch;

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

	function showSlide() {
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
			event.target.closest( 'input, textarea, select, [contenteditable]' ) ) {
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

	deck.addEventListener( 'touchstart', ( event ) => {
		touch = ! controls.hidden && event.touches.length === 1 ? event.touches[ 0 ] : null;
	}, { passive: true } );
	deck.addEventListener( 'touchend', ( event ) => {
		if ( ! touch || controls.hidden ) {
			return;
		}
		const end = event.changedTouches[ 0 ];
		const dx = end.clientX - touch.clientX;
		if ( Math.abs( dx ) > Math.max( 45, Math.abs( end.clientY - touch.clientY ) ) ) {
			go( current + ( dx < 0 ? 1 : -1 ) );
		}
		touch = null;
	} );
} )();
