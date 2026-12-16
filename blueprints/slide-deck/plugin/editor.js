( ( wp ) => {
	const { createElement: el } = wp.element;
	const { __ } = wp.i18n;
	const { PluginDocumentSettingPanel, PluginMoreMenuItem } = wp.editor;

	// Only subscribe slide Groups. Changing design never edits their saved blocks.
	wp.hooks.addFilter( 'editor.BlockListBlock', 'slide-deck/design', ( Block ) => {
		function Slide( props ) {
			const design = wp.data.useSelect( ( select ) =>
				select( 'core/editor' ).getEditedPostAttribute( 'meta' )?.pg_design, [] );
			return el( Block, {
				...props,
				wrapperProps: { ...props.wrapperProps, 'data-design': design || undefined },
			} );
		}
		return ( props ) => el(
			props.name === 'core/group' && /(?:^|\s)pg-slide(?:\s|$)/.test( props.attributes.className ) ? Slide : Block,
			props
		);
	} );

	function DeckSetting( { field, label, options, help } ) {
		const value = wp.data.useSelect( ( select ) =>
			select( 'core/editor' ).getEditedPostAttribute( 'meta' )?.[ field ], [ field ] );
		const { editPost } = wp.data.useDispatch( 'core/editor' );

		return el( wp.components.SelectControl, {
			label, help,
			value: value ?? Object.keys( options )[ 0 ],
			options: Object.entries( options ).map( ( [ value, label ] ) => ( { value, label } ) ),
			onChange: ( choice ) => editPost( { meta: { [ field ]: choice } } ),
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
				el( DeckSetting, {
					field: 'pg_design',
					label: __( 'Deck style', 'slide-deck' ),
					options: pgStudio.designs,
					help: __( 'Applies to all slides, including new patterns.', 'slide-deck' ),
				} ),
				el( DeckSetting, {
					field: 'pg_transition',
					label: __( 'Slide transition', 'slide-deck' ),
					options: pgStudio.transitions,
					help: __( 'Applies in Present mode. Reduced motion turns animations off.', 'slide-deck' ),
				} ),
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
