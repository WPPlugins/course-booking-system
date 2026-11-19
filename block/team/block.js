( function ( blocks, element, serverSideRender, blockEditor, components, i18n ) {
	var __ = i18n.__,
		el = element.createElement,
		registerBlockType = blocks.registerBlockType,
		ServerSideRender = serverSideRender,
		useBlockProps = blockEditor.useBlockProps,
		InspectorControls = blockEditor.InspectorControls,
		BlockControls = element.BlockControls,
		PanelBody = components.PanelBody,
		SelectControl = components.SelectControl;
		NumberControl = components.__experimentalNumberControl;

	registerBlockType( 'course-booking-system/team', {
		apiVersion: 3,
		title: __( 'Team', 'course-booking-system' ),
		description: __( 'Display the team that gives courses.', 'course-booking-system' ),
		icon: 'admin-users',
		category: 'widgets',
		supports: {
			align: true,
			alignWide: true
		},
		attributes: {
			category: {
				type: 'array',
				default: []
			}
		},

		edit: function ( props ) {
			var blockProps = useBlockProps();

			// Get course categotory taxonomy for select options
			const taxonomies = wp.data.select( 'core' ).getEntityRecords( 'taxonomy', 'course_category', {per_page: -1} );
			const options = [];
			jQuery.each( taxonomies, function( key, val ) {
				options.push( { value: val.id, label: val.name } );
			});

			return [
				el( 'div', blockProps,
					el( ServerSideRender, {
						block: 'course-booking-system/team',
						attributes: props.attributes,
					} )
				),
				el( InspectorControls, { key: 'setting' },
					el( PanelBody, {
						title: __( 'Team Attributes', 'course-booking-system' ),
						className: 'block-team-attributes',
						initialOpen: true
					},
					el( 'p', {}, __( 'Configure the team according to your needs.', 'course-booking-system' ) ),
					el( SelectControl, {
						label: __( 'Course Category', 'course-booking-system' ),
						value: props.attributes.category,
						multiple: true,
						options: options,
						onChange: function ( newCategory ) {
							props.setAttributes( { category: newCategory } )
						}
					}))
				)
			]
		},
	} );
} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.serverSideRender,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.i18n
);
