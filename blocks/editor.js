( function ( wp ) {
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var ToggleControl = wp.components.ToggleControl;
	var ServerSideRender = wp.serverSideRender;

	function makeEdit( name, panelTitle, toggles ) {
		return function ( props ) {
			var controls = toggles.map( function ( toggle ) {
				return el( ToggleControl, {
					key: toggle.attr,
					label: toggle.label,
					checked: !! props.attributes[ toggle.attr ],
					onChange: function ( value ) {
						var change = {};
						change[ toggle.attr ] = value;
						props.setAttributes( change );
					}
				} );
			} );
			var blockProps = wp.blockEditor.useBlockProps();
			var preview = ServerSideRender ?
				el( ServerSideRender, { block: name, attributes: props.attributes } ) :
				el( 'p', {}, __( 'Preview unavailable in this editor.', 'crumbguard' ) );
			return el(
				'div',
				blockProps,
				el( InspectorControls, {}, el( PanelBody, { title: panelTitle, initialOpen: true }, controls ) ),
				preview
			);
		};
	}

	wp.blocks.registerBlockType( 'crumbguard/full-page', {
		edit: makeEdit( 'crumbguard/full-page', __( 'Sections', 'crumbguard' ), [
			{ attr: 'showWhat', label: __( 'What are cookies', 'crumbguard' ) },
			{ attr: 'showHow', label: __( 'How we use cookies', 'crumbguard' ) },
			{ attr: 'showManage', label: __( 'Managing cookies', 'crumbguard' ) },
			{ attr: 'showLegal', label: __( 'Legal basis', 'crumbguard' ) },
			{ attr: 'showRights', label: __( 'Your rights', 'crumbguard' ) },
			{ attr: 'showConsent', label: __( 'Your consent', 'crumbguard' ) }
		] ),
		save: function () {
			return null;
		}
	} );

	wp.blocks.registerBlockType( 'crumbguard/cookies-table', {
		edit: makeEdit( 'crumbguard/cookies-table', __( 'Settings', 'crumbguard' ), [
			{ attr: 'showSettingsLink', label: __( 'Show link to change settings', 'crumbguard' ) }
		] ),
		save: function () {
			return null;
		}
	} );
}( window.wp ) );
