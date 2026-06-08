( function ( blocks, element, blockEditor, components, serverSideRender, i18n ) {
	const { registerBlockType } = blocks;
	const { createElement: el, Fragment } = element;
	const { useBlockProps, InspectorControls } = blockEditor;
	const { PanelBody, SelectControl, RangeControl } = components;
	const { __ } = i18n;

	registerBlockType( 'partner-directory/partners', {
		save: function () {
			return null;
		},
		edit: function ( props ) {
			const { attributes, setAttributes } = props;
			const blockProps = useBlockProps( { className: 'partner-directory-editor' } );

			const categoryOptions = [
				{ label: __( 'All categories', 'partner-directory' ), value: '' },
			];

			if ( window.partnerDirectoryBlockData && window.partnerDirectoryBlockData.categories ) {
				window.partnerDirectoryBlockData.categories.forEach( function ( category ) {
					categoryOptions.push( {
						label: category.name,
						value: category.slug,
					} );
				} );
			}

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Display Settings', 'partner-directory' ), initialOpen: true },
						el( SelectControl, {
							label: __( 'Category filter', 'partner-directory' ),
							value: attributes.categoryFilter,
							options: categoryOptions,
							onChange: function ( value ) {
								setAttributes( { categoryFilter: value } );
							},
						} ),
						el( RangeControl, {
							label: __( 'Columns', 'partner-directory' ),
							value: attributes.columns,
							onChange: function ( value ) {
								setAttributes( { columns: value } );
							},
							min: 1,
							max: 6,
						} )
					)
				),
				el(
					'div',
					blockProps,
					el( serverSideRender, {
						block: 'partner-directory/partners',
						attributes: attributes,
					} )
				)
			);
		},
	} );
} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.serverSideRender,
	window.wp.i18n
);
