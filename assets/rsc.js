jQuery(function($){
	
	function expandEvent(e){
		e.preventDefault();
		$(this).toggleClass('is-active');
		let bg = $(this).css('background-color');
		$('.rsc-triangle', this).css('border-top-color', bg);
	}

	function collapseEventsOutsideTable(e){
		if($(e.target).closest('.rsc-calendar').length){
			return;
		}
		$('.rsc-calendar-event.is-active').removeClass('is-active');
	}
	
	// Delegate so events still expand after the admin preview is reloaded.
	$(document).on('click', '.rsc-calendar-event', expandEvent);
	$(document).on('click', collapseEventsOutsideTable);
});
