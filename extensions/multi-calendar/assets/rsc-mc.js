jQuery(function($){
	
	// The Publish box is no longer in the side column. Drop the reserved sidebar margin when that column has no boxes.
	function syncSideColumn(){
		$('#post-body').toggleClass('smjp-rsc-mc-no-side', $('#postbox-container-1 .postbox').length === 0);
	}
	syncSideColumn();
	$('.meta-box-sortables').on('sortstop', syncSideColumn);
	
	//tabs
	$('.rsc-general-setting .nav-tab[href^="#"]').click(function(e){
		e.preventDefault();
		$('.nav-tab-active').removeClass('nav-tab-active');
		$(this).addClass('nav-tab-active');
		$('.rsc-setting-panel').hide().removeClass('rsc-panel-open');
		let id = $(this).attr('href');
		$(id).show().addClass('rsc-panel-open');
	});
	
	$('[name="save"], [name="saveasdraft"], #publish').click(function(e){
		//e.preventDefault();
		
		let now = Date.now();
		let values = $('#post').serializeArray();
		if(!SMJP_RSC.validateEventLabels(values, false)){
			e.preventDefault();
			setTimeout(function(){
				$('#publish, #save-post').removeClass('disabled');
				$('#publishing-action .spinner, #minor-publishing .spinner, .smjp-rsc-mc-save-draft .spinner').removeClass('is-active');
			}, 0);
			return false;
		}
		let calendar_val = {update_time: now, data: []};
		
		for(let i=0; i<values.length; i++){
			if(values[i].name.match(/^smjp_rs_calendar/)){
				calendar_val.data.push(values[i]);
				$('[name="'+values[i].name+'"]').prop('disabled', true);
			}
		}
		
		// Keep img tags in labels away from WordPress's post_content filters.
		calendar_val = JSON.stringify(calendar_val).replace(/</g, '\\u003c').replace(/>/g, '\\u003e').replace(/&/g, '\\u0026');
		
		let $elm = $('<input type="hidden" name="post_content">');
		$elm.val(calendar_val);
		$('#post').append($elm);
		
		let $elm2 = $('<input type="hidden" name="smjp_rsc_update_time" value="'+now+'">');
		$('#post').append($elm2);
	});
	
	function toggleGeneralEvents(){
		if($('#rsc-hide-general-events').prop('checked')){
			$('.rsc-table-list tr[disabled]').hide();
		}else{
			$('.rsc-table-list tr[disabled]').show();
		}
	}
	
	$('#rsc-hide-general-events').on('click change', toggleGeneralEvents);
	$('#event-settings').on('rscFilteredEventList', toggleGeneralEvents);
	toggleGeneralEvents();
	
	// On a calendar post, the shared stylesheet stays read-only after the lock is toggled.
	$(document).on('change', '.rsc-lock-inputs input', function(){
		let $td = $(this).closest('tr').find('td');
		if($('.rsc-calendar-style-post', $td).length){
			$('.rsc-calendar-style-main', $td).attr('readonly', true);
		}
	});
	
	$('.rsc-reload-button').click(function(e){
		let old_form = $('#post').serializeArray();
		let form = [];
		
		for(let i=0; i<old_form.length; i++){
			let $input = $('[name="'+old_form[i].name+'"]');
			if($input.length && !$input.prop('disabled')){
				form.push(old_form[i]);
			}
		}
		
		SMJP_RSC.reloadCalendar(form, 'smjp_rsc_mc_get_calendar');
	});

})