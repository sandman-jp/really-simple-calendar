(function($){
/*
 * Keys of events that were locked when the list was shown.
 */
var lockedEvents = {};

function rememberLockedEvents(){
	lockedEvents = {};
	$('[name^="smjp_rs_calendar_event_number["]').each(function(){
		let match = String(this.name).match(/\[(\d+)\]$/);
		if(match && this.hasAttribute('readonly') && !this.disabled){
			lockedEvents[match[1]] = true;
		}
	});
}

function eventLabelErrorNotice(message){
	return $('<div class="error rsc-event-label-error" role="alert"></div>').append($('<p></p>').text(message));
}

function blankLabel(label){
	return String(label || '').replace(/[\s\u3000\u00a0]+/g, '') === '';
}

/*
 * Matches SaveEvents::row_is_started() for the starter row and a cleared last row.
 */
function unusedEventRow(fields){
	if(fields.number !== ''){
		return false;
	}
	for(let name of ['label', 'date', 'last', 'class', 'repeat', 'exclude']){
		let values = [].concat(fields[name] || []);
		if(values.some(function(v){ return !blankLabel(v); })){
			return false;
		}
	}
	let custom = fields.custom_label_selected || '';
	if(custom !== '' && custom !== 'simple'){
		return false;
	}
	let text = String(fields.text_color || '').toLowerCase();
	let bg = String(fields.bg_color || '').toLowerCase();
	if((text !== '' && text !== '#ffffff') || (bg !== '' && bg !== '#999999')){
		return false;
	}
	if(fields.visible === '0' || (fields.lock && fields.lock !== '0')){
		return false;
	}
	return true;
}

function showEventLabelError(key, message){
	let $field = $('#event-settings tr[data-time="'+key+'"]');
	let $image = $field.find('.rsc-event-custom-label-image-button');
	let $target = $image.length ? $image.first() : $field.find('[name="smjp_rs_calendar_event_label['+key+']"]').first();
	let field = $target.get(0);
	if(!field){
		let $notice = $('.error.rsc-event-label-error');
		if($notice.length && typeof $notice.get(0).scrollIntoView === 'function'){
			$notice.get(0).scrollIntoView({block: 'center'});
		}
		return;
	}
	$target.closest('.rsc-event-unit').find('.rsc-event-label-error-inline').remove();
	$target.closest('.rsc-event-unit').append(
		$('<p class="rsc-event-label-error rsc-event-label-error-inline" role="alert"></p>').text(message)
	);
	field.focus();
	if(typeof field.scrollIntoView === 'function'){
		field.scrollIntoView({block: 'center'});
	}
}

/*
 * Check that each editable event has a display name.
 * The server repeats this check for previews and saves.
 */
function validateEventLabels(form, preview){
	let keys = [];
	let events = {};
	
	$('.rsc-event-label-error').remove();
	
	for(let i=0; i<form.length; i++){
		let match = String(form[i].name || '').match(/^smjp_rs_calendar_event_([a-z_]+)\[(\d+)\](\[\])?$/);
		if(!match){
			continue;
		}
		let name = match[1];
		let key = match[2];
		events[key] = events[key] || {};
		if(name === 'number'){
			keys.push(key);
		}
		if(match[3]){
			events[key][name] = [].concat(events[key][name] || [], String(form[i].value || ''));
		}else{
			events[key][name] = String(form[i].value || '');
		}
	}
	
	for(let i=0; i<keys.length; i++){
		let key = keys[i];
		let fields = events[key];
		if(lockedEvents[key] && (typeof fields.lock === 'undefined' || (fields.lock !== '' && fields.lock !== '0'))){
			continue;
		}
		if(unusedEventRow(fields)){
			continue;
		}
		
		let label = fields.label || '';
		let $row = $('#event-settings tr[data-time="'+key+'"]');
		let hidden = !$row.children('td').length;
		let isImage = hidden
			? (SMJP_RSC.hiddenImageEvents || []).indexOf(key) !== -1
			: $row.find('.rsc-event-custom-label-image-button').length > 0;
		let message = '';
		
		if(isImage){
			if(!/^<img\s[^<>]*>$/i.test(label.trim()) && !/^[1-9][0-9]*$/.test(label)){
				message = SMJP_RSC.EVENT_IMAGE_REQUIRED;
			}
		}else if(blankLabel(label)){
			message = SMJP_RSC.EVENT_LABEL_REQUIRED;
		}
		
		if(message === ''){
			continue;
		}
		
		let $notice = eventLabelErrorNotice(message);
		if(preview){
			$('#rsc-calendar-message').empty().append($notice);
		}else{
			$notice.insertBefore($('.rsc-general-setting > .nav-tab-wrapper').first());
		}
		
		let $panel = $('#event-settings');
		if($panel.length && !$panel.is(':visible')){
			$('.rsc-general-setting .nav-tab[href="#event-settings"]').trigger('click');
		}
		
		if(hidden && SMJP_RSC.revealEventRow){
			SMJP_RSC.revealEventRow(key, fields).always(function(){
				showEventLabelError(key, message);
			});
		}else{
			showEventLabelError(key, message);
		}
		
		return false;
	}
	
	return true;
}

function reloadCalendar(old_form, action='smjp_rsc_get_calendar'){
	if(!validateEventLabels(old_form, true)){
		return;
	}
	
	let new_form = [];
	
	let value_arr = {};
	let _nonce_name = false;
	let _panel_name = false;
	
	for(let i=0; i<=old_form.length; i++){
		let input = old_form[i];
		
		if(typeof input != 'undefined'){
			if(input['name'] == 'smjp_rsc_preview_settings_nonce'){
				_nonce_name = input['value'];
			}else if(input['name'] == 'smjp_rsc_setting'){
				_panel_name = input['value'];
			}else if(input['name'].match(/\[\]$/)){
				let new_name = input['name'].replace(/\[\]$/, '');
				//配列のデータのするのは分けておく
				if(typeof value_arr[new_name] == 'undefined'){
					value_arr[new_name] = [];
				}
				value_arr[new_name].push(input['value']);
				
			}else{
				new_form.push(input);
			}
		}
	}
	
	if(!_nonce_name || _nonce_name == ''){
		return;
	}
	
	for(let o in value_arr){
		new_form.push({name: o, value: value_arr[o]});
	}
	let $ = jQuery;
	$('#rsc-calendar-wrap').css('opacity', .5);
	$('#rsc-calendar-message').html('');
	
	setTimeout(function(){
			$.ajax({
				url: ajaxurl,
				data: {
					action: action,
					// One JSON field keeps event lists under max_input_vars.
					smjp_rsc_data: JSON.stringify(new_form),
					_nonce_name: _nonce_name,
					_panel_name: _panel_name,
				},
				dataType: 'json',
				type: 'post',
			}).then(function(res){
				if(res.success){
					$('#rsc-calendar-message').html('<div class="updated"><p>'+SMJP_RSC.CALENDAR_LOAD_SUCCESS+'</p></div>');
					$('#rsc-calendar-wrap').html(res.data);
				}else{
					$('#rsc-calendar-message').html('<div class="error"><p>'+res.data+'</p></div>');
				}
				let $style = $('style', $('#rsc-calendar-wrap'));
				
				$('#smjp_rsc_css-inline-css').text($style.text());
				$style.remove();
				
				$('#rsc-calendar-wrap').css('opacity', 1);
			}, function(error){
				$('#rsc-calendar-message').html('<div class="error"><p>'+SMJP_RSC.CALENDAR_LOAD_FAILED+'</p></div>');
			});
	}, 100);

	
}

function toggleReadonly(e){
	let $td = $(this).parents('tr').find('td');
	let $parent = $(this).parents('td');
	if($parent.length){
		$td = $td.not($parent.get(0));
	}
	
	let error = 0;
	$('input, select, textarea', $td).find('[required]').each(function(e){
		if($(this).val() == ''){
			this.reportValidity();
			error = 1;
		}
	});
	
	if(error){
		e.preventDefault();
		$(this).prop('checked', false);
		return false;
	}
	
	var $target = $('input, button, select, textarea, .rsc-event-exclude-list', $td);
	
	if($(this).prop('checked')){
		$target.attr('readonly', true);
	}else{
		$target.attr('readonly', false);
	}
}

	SMJP_RSC.reloadCalendar = reloadCalendar;
	SMJP_RSC.validateEventLabels = validateEventLabels;
	SMJP_RSC.toggleReadonly = toggleReadonly;

	$(function(){
	
	$('.rsc-reload-button').click(function(e){
		e.preventDefault();
	});
	
	rememberLockedEvents();
	$('#event-settings').on('rscFilteredEventList', rememberLockedEvents);
	$(document).on('input change', '[name^="smjp_rs_calendar_event_label["], .rsc-event-custom-label-select', function(){
		$(this).closest('tr').find('.rsc-event-label-error-inline').remove();
	});
	
	
	if($('.rsc-ajax-update').length && $('.rsc-calendar-form').length){
		
		var form_val = $('.rsc-ajax-update').serialize();
		var $form = $('.rsc-ajax-update');
		
		$form.bind('update',function(e){
			if($(this).serialize() != form_val){
				//if changed
				form_val = $(this).serialize();
				
				let old_form = $('.rsc-calendar-form').serializeArray();
				reloadCalendar(old_form);
			}
		});
		
		$('.rsc-reload-button').click(function(){
			let old_form = $('.rsc-calendar-form').serializeArray();
			reloadCalendar(old_form);
		});
	}
	
	
	
	//common
	$('.rsc-lock-inputs input').change(toggleReadonly);
	
	//view settings
	$('.rsc-calendar-form').submit(function(e){
		let $form = $(this);
		
		if($form.find('[name^="smjp_rs_calendar_event_number"]').length && !validateEventLabels($form.serializeArray(), false)){
			e.preventDefault();
			return false;
		}
		
		// Keep large event lists under max_input_vars by posting one JSON field.
		if($form.find('[name^="smjp_rs_calendar_event_number"]').length){
			try{
				let payload = [];
				$form.serializeArray().forEach(function(item){
					if(item.name.indexOf('smjp_rs_calendar_') === 0){
						payload.push(item);
					}
				});
				$form.find('[name="smjp_rsc_event_payload"]').remove();
				$('<input type="hidden" name="smjp_rsc_event_payload">').val(JSON.stringify(payload)).appendTo($form);
				$form.find('[name^="smjp_rs_calendar_"]').prop('disabled', true);
			}catch(err){
				e.preventDefault();
				return false;
			}
		}
		
		$form.find('input:hidden').not('[type="hidden"]').not('.rsc-lock-inputs input').each(function(i){
			$(this).val('');
			$(this).prop('disabled', true);
		});
	});
	
	//build settings
	$('#rsc-calendar-type').change(function(){
		$('.rsc-period-unit').hide();
		let val = $(this).val();
		$('.rsc-period-'+val).show();
	});
	$('#rsc-calendar-type').change();
	
	$(document).on('input', '#calendar_period_last, input[name*="period_last"]', function(){
		let val = String($(this).val());
		if(val !== '' && !/^\d+$/.test(val)){
			$(this).val(val.replace(/[^\d]/g, ''));
		}
	});
	
	function syncFeatureCapabilityRows(){
		$('input[type="checkbox"][data-rsc-capability-section]').each(function(){
			let section = $(this).attr('data-rsc-capability-section');
			let $row = $('tr[data-rsc-capability-section="'+section+'"]');
			if(!section || !$row.length){
				return;
			}
			if($(this).prop('checked')){
				$row.removeAttr('hidden');
			}else{
				$row.attr('hidden', 'hidden');
			}
		});
	}
	
	$(document).on('change', 'input[type="checkbox"][data-rsc-capability-section]', syncFeatureCapabilityRows);
	syncFeatureCapabilityRows();

	function isTooltipFocusable(el){
		let tag = el.tagName;
		return tag === 'A' || tag === 'BUTTON' || tag === 'INPUT' || tag === 'SELECT' || tag === 'TEXTAREA' || el.hasAttribute('tabindex');
	}

	function adoptTooltip(el){
		if(!el || el.nodeType !== 1 || !el.closest('.rsc-table')){
			return;
		}

		let title = el.getAttribute('title');
		if(title === null || title === ''){
			return;
		}

		el.setAttribute('data-tooltip', title);
		el.removeAttribute('title');

		if(!el.getAttribute('aria-label') && !String(el.textContent || '').trim()){
			el.setAttribute('aria-label', title);
		}

		if(!isTooltipFocusable(el)){
			el.setAttribute('tabindex', '0');
		}
	}

	function adoptTooltips(root){
		if(!root || root.nodeType !== 1){
			return;
		}
		if(root.matches('.rsc-table [title]')){
			adoptTooltip(root);
		}
		root.querySelectorAll('.rsc-table [title]').forEach(adoptTooltip);
	}

	adoptTooltips(document.body);

	new MutationObserver(function(mutations){
		mutations.forEach(function(mutation){
			if(mutation.type === 'attributes'){
				adoptTooltip(mutation.target);
				return;
			}
			mutation.addedNodes.forEach(function(node){
				adoptTooltips(node);
			});
		});
	}).observe(document.body, {
		childList: true,
		subtree: true,
		attributes: true,
		attributeFilter: ['title']
	});

	function closeOpenTooltips(except){
		$('.rsc-table .rsc-tooltip-open').each(function(){
			if(this !== except){
				this.classList.remove('rsc-tooltip-open');
			}
		});
	}

	function placeTooltip(el){
		let text = el.getAttribute('data-tooltip') || '';
		if(!text){
			return;
		}

		let probe = document.createElement('span');
		probe.textContent = text;
		probe.style.cssText = 'position:absolute;left:-9999px;top:0;visibility:hidden;box-sizing:border-box;padding:4px 8px;font-size:12px;line-height:1.4;white-space:normal;width:max-content;max-width:min(240px,70vw);';
		document.body.appendChild(probe);
		let width = probe.getBoundingClientRect().width;
		probe.remove();

		let rect = el.getBoundingClientRect();
		let left = rect.left + rect.width / 2 - width / 2;
		let shift = 0;
		let pad = 8;
		if(left < pad){
			shift = pad - left;
		}else if(left + width > window.innerWidth - pad){
			shift = window.innerWidth - pad - (left + width);
		}
		el.style.setProperty('--rsc-tooltip-shift', shift + 'px');
	}

	$(document).on('mouseenter focusin', '.rsc-table [data-tooltip]', function(){
		placeTooltip(this);
	});

	$(document).on('click', '.rsc-table [data-tooltip]', function(){
		if(!window.matchMedia('(hover: none), (pointer: coarse)').matches){
			return;
		}
		let open = this.classList.contains('rsc-tooltip-open');
		closeOpenTooltips(this);
		this.classList.toggle('rsc-tooltip-open', !open);
		if(open){
			this.blur();
		}else{
			placeTooltip(this);
		}
	});

	$(document).on('click', function(e){
		if(!$(e.target).closest('.rsc-table [data-tooltip]').length){
			closeOpenTooltips();
		}
	});
	
	});
})(jQuery);
