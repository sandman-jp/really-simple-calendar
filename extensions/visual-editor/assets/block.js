(function(blocks, element, blockEditor, components, i18n, serverSideRender){
	var el = element.createElement;
	var calendars = (window.SMJP_RSC_VE_BLOCK && SMJP_RSC_VE_BLOCK.calendars) ? SMJP_RSC_VE_BLOCK.calendars : [];
	
	blocks.registerBlockType('really-simple-calendar/calendar', {
		apiVersion: 2,
		title: i18n.__('Really Simple Calendar', 'really-simple-calendar'),
		icon: 'calendar-alt',
		category: 'widgets',
		attributes: {
			calendarId: {
				type: 'number',
				default: 0,
			},
		},
		edit: function(props){
			var options = calendars.map(function(calendar){
				return {
					label: calendar.title,
					value: String(calendar.id),
				};
			});
			
			return el(
				'div',
				blockEditor.useBlockProps ? blockEditor.useBlockProps() : {},
				el(
					blockEditor.InspectorControls,
					{},
					el(
						components.PanelBody,
						{ title: i18n.__('Calendar', 'really-simple-calendar'), initialOpen: true },
						el(components.SelectControl, {
							label: i18n.__('Calendar', 'really-simple-calendar'),
							value: String(props.attributes.calendarId || 0),
							options: options,
							onChange: function(value){
								props.setAttributes({ calendarId: parseInt(value, 10) || 0 });
							},
						})
					)
				),
				el(serverSideRender, {
					block: 'really-simple-calendar/calendar',
					attributes: props.attributes,
				})
			);
		},
		save: function(){
			return null;
		},
	});
})(window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n, window.wp.serverSideRender);
