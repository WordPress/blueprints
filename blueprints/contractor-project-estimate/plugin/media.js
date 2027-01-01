for ( const picker of document.querySelectorAll( '.oak-media' ) ) {
	const button = picker.querySelector( 'button' );
	button.addEventListener( 'click', () => {
		const frame = wp.media( {
			title: button.textContent, button: { text: 'Use photo' },
			library: { type: 'image' }, multiple: false,
		} );
		frame.on( 'select', () => {
			const image = frame.state().get( 'selection' ).first().toJSON();
			picker.querySelector( 'input' ).value = image.id;
			picker.querySelector( 'img' ).src = image.sizes?.medium?.url || image.url;
		} );
		frame.open();
	} );
}
