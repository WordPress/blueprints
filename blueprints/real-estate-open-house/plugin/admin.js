// Use WordPress's native ordering and selection controls for the listing photos.
( () => {
	for ( const group of document.querySelectorAll( '.oh-editor .oh-media' ) ) {
		const input = group.querySelector( 'input' );
		const preview = group.querySelector( '.oh-images' );
		const choose = group.querySelector( '.oh-choose' );

		function showImages( images ) {
			input.value = images.map( ( image ) => image.id ).join( ',' ) || '0';
			preview.replaceChildren();
			for ( const image of images ) {
				const figure = document.createElement( 'figure' );
				const thumb = document.createElement( 'img' );
				thumb.src = image.sizes?.thumbnail?.url || image.url;
				thumb.alt = image.alt || '';
				const title = document.createElement( 'figcaption' );
				title.textContent = image.title;
				figure.append( thumb, title );
				preview.append( figure );
			}
		}

		choose.addEventListener( 'click', () => {
			if ( input.name === 'photos' ) {
				const gallery = wp.media.gallery.edit( '[gallery ids="' + input.value + '"]' );
				gallery.state( 'gallery-edit' ).on( 'update', ( selection ) => {
					if ( selection.length ) {
						showImages( selection.toJSON() );
					}
				} );
				return;
			}
			const picker = wp.media( {
				title: choose.textContent,
				button: { text: 'Use image' },
				library: { type: 'image' },
				multiple: false,
			} );
			picker.on( 'select', () => showImages( picker.state().get( 'selection' ).toJSON() ) );
			picker.open();
		} );

		group.querySelector( '.oh-reset' )?.addEventListener( 'click', () => showImages( [] ) );
	}
} )();
