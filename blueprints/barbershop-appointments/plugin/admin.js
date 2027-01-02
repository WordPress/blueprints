// Use the WordPress Media Library so existing image descriptions stay editable.
for ( const picker of document.querySelectorAll( '#ba-settings .ba-photo' ) ) {
	const button = picker.querySelector( 'button' );
	button.addEventListener( 'click', () => {
		const frame = wp.media( {
			title: button.textContent,
			button: { text: 'Use photo' },
			library: { type: 'image' },
			multiple: false,
		} );
		frame.on( 'select', () => {
			const photo = frame.state().get( 'selection' ).first().toJSON();
			picker.querySelector( 'input' ).value = photo.id;
			picker.querySelector( 'img' ).src = photo.sizes?.thumbnail?.url || photo.url;
		} );
		frame.open();
	} );
}
