( ( wp ) => {
	const { createElement: el } = wp.element;
	const { __ } = wp.i18n;
	const { PluginDocumentSettingPanel, PluginMoreMenuItem } = wp.editor;

	function TransitionControl() {
		const value = wp.data.useSelect( ( select ) =>
			select( 'core/editor' ).getEditedPostAttribute( 'meta' )?.pg_transition, [] );
		const { editPost } = wp.data.useDispatch( 'core/editor' );

		return el( wp.components.SelectControl, {
			label: __( 'Slide transition', 'slide-deck' ),
			value: value || 'none',
			options: Object.entries( pgStudio.transitions ).map( ( [ value, label ] ) => ( { value, label } ) ),
			onChange: ( pg_transition ) => editPost( { meta: { pg_transition } } ),
			help: __( 'Applies in Present mode. Reduced motion turns animations off.', 'slide-deck' ),
			__next40pxDefaultSize: true,
			__nextHasNoMarginBottom: true,
		} );
	}

	wp.plugins.registerPlugin( 'slide-deck-studio', {
		icon: 'slides',
		render: () => el( wp.element.Fragment, null,
			el( PluginMoreMenuItem, {
				icon: 'slides',
				onClick: () => window.location.assign( pgStudio.gallery ),
			}, __( 'Slide Deck Studio', 'slide-deck' ) ),
			el( PluginDocumentSettingPanel, {
				name: 'slide-guide',
				title: __( 'Slide Deck Studio', 'slide-deck' ),
			},
				el( TransitionControl ),
				el( 'p', null, __( 'Insert a layout from Patterns → Slides. Use List View to reorder slide groups.', 'slide-deck' ) ),
				el( 'p', null, __( 'Select two or more slide groups and create an unsynced pattern to save a deck template.', 'slide-deck' ) ),
				el( 'p', null, __( 'Save your changes, then preview the deck to present or print.', 'slide-deck' ) ),
				el( wp.components.Button, {
					variant: 'secondary',
					href: pgStudio.gallery,
				}, __( 'Back to gallery', 'slide-deck' ) )
			)
		),
	} );
} )( window.wp );
