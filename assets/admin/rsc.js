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

function formatTimeLabel(start, end){
	start = String(start || '');
	end = String(end || '');
	if(!start){
		return '';
	}
	return end ? (start + ' ~ ' + end) : start;
}

function displayEventLabel(label){
	let text = String(label || '');
	try{
		let data = JSON.parse(text);
		if(data && typeof data === 'object'){
			if(Array.isArray(data)){
				return formatTimeLabel(data[0], data[1]);
			}
			if('pair_first' in data || 'pair_second' in data){
				return formatPairLabel(data);
			}
			if('time_start' in data || 'time_end' in data){
				return formatTimeLabel(data.time_start, data.time_end);
			}
		}
	}catch(e){}
	return text;
}

function formatPairChild(value){
	if(value && typeof value === 'object'){
		if('pair_first' in value || 'pair_second' in value){
			return formatPairLabel(value);
		}
		if('time_start' in value || 'time_end' in value){
			return formatTimeLabel(value.time_start, value.time_end);
		}
	}
	return String(value || '');
}

function pairChildIsImage(value){
	let text = String(value || '').trim();
	return /^<img\s[^<>]*>$/i.test(text) || /^[1-9][0-9]*$/.test(text);
}

function formatPairLabel(data){
	let first = formatPairChild(data.pair_first);
	let second = formatPairChild(data.pair_second);
	if(!first && !second){
		return '';
	}
	if(!second){
		return first;
	}
	if(!first){
		return pairChildIsImage(data.pair_second) ? second : ('(' + second + ')');
	}
	if(pairChildIsImage(data.pair_second)){
		return first + ' ' + second;
	}
	return first + ' (' + second + ')';
}

function timeEndBeforeStart(start, end){
	start = String(start || '');
	end = String(end || '');
	return start !== '' && end !== '' && end < start;
}

/*
 * Stored time label: JSON object, JSON list, or the older "HH:MM ~ HH:MM" string.
 */
function parseStoredTimeLabel(label){
	let empty = {start: '', end: ''};
	if(label && typeof label === 'object'){
		if(Array.isArray(label)){
			return {
				start: String(label[0] || ''),
				end: String(label[1] || ''),
			};
		}
		if('time_start' in label || 'time_end' in label){
			return {
				start: String(label.time_start || ''),
				end: String(label.time_end || ''),
			};
		}
		return empty;
	}
	
	let text = String(label || '').trim();
	if(!text){
		return empty;
	}
	
	try{
		let data = JSON.parse(text);
		if(data && typeof data === 'object'){
			return parseStoredTimeLabel(data);
		}
	}catch(e){}
	
	let match = text.match(/^(\d{2}:\d{2}(?::\d{2})?)\s*~\s*(\d{2}:\d{2}(?::\d{2})?)$/);
	if(match){
		return {start: match[1], end: match[2]};
	}
	match = text.match(/^(\d{2}:\d{2}(?::\d{2})?)$/);
	if(match){
		return {start: match[1], end: ''};
	}
	
	return empty;
}

function clockMinute(value){
	let match = String(value || '').match(/^(\d{2}:\d{2})/);
	return match ? match[1] : '';
}

function storedTimeEndBeforeStart(label){
	let parts = parseStoredTimeLabel(label);
	return timeEndBeforeStart(clockMinute(parts.start), clockMinute(parts.end));
}

function pairChildTimeEndBeforeStart(value, config){
	let type = config && config.type ? String(config.type) : '';
	
	if(type === 'pair' || (!type && value && typeof value === 'object' && ('pair_first' in value || 'pair_second' in value))){
		let nested = value;
		if(typeof value === 'string'){
			try{
				nested = JSON.parse(value);
			}catch(e){
				nested = null;
			}
		}
		if(nested && typeof nested === 'object'){
			return pairChildTimeEndBeforeStart(nested.pair_first, config && config.first)
				|| pairChildTimeEndBeforeStart(nested.pair_second, config && config.second);
		}
		return false;
	}
	
	if(type === 'time'){
		return storedTimeEndBeforeStart(value);
	}
	
	if(!type && value && typeof value === 'object' && ('time_start' in value || 'time_end' in value)){
		return timeEndBeforeStart(value.time_start, value.time_end);
	}
	
	return false;
}

function hiddenPairTypeTree(fields){
	let clId = String((fields && fields.custom_label_selected) || '');
	let types = SMJP_RSC.customLabelPairTypes || {};
	return clId && types[clId] ? types[clId] : null;
}

function pairChildBlank(value){
	if(value && typeof value === 'object'){
		if('pair_first' in value || 'pair_second' in value){
			return pairChildBlank(value.pair_first) || pairChildBlank(value.pair_second);
		}
		if('time_start' in value || 'time_end' in value){
			return blankLabel(value.time_start);
		}
	}
	let text = String(value || '');
	if(pairChildIsImage(text)){
		return false;
	}
	return blankLabel(text);
}

function readPairInputs($row, key){
	let data = {pair_first: '', pair_second: ''};
	if(!$row || !$row.length){
		return data;
	}
	$row.find('[name^="smjp_rs_calendar_event_label['+key+']"]').each(function(){
		let name = String(this.name || '');
		let match = name.match(/^smjp_rs_calendar_event_label\[\d+\]((?:\[(?:pair_first|pair_second|time_start|time_end)\])+)$/);
		if(!match){
			return;
		}
		if(this.type === 'radio' && !this.checked){
			return;
		}
		let path = match[1].match(/pair_first|pair_second|time_start|time_end/g) || [];
		let cursor = data;
		for(let i=0; i<path.length; i++){
			let part = path[i];
			if(i === path.length - 1){
				cursor[part] = String(this.value || '');
			}else{
				if(!cursor[part] || typeof cursor[part] !== 'object'){
					cursor[part] = {};
				}
				cursor = cursor[part];
			}
		}
	});
	return data;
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
	let $target = $image.length ? $image.first() : $field.find('[name="smjp_rs_calendar_event_label['+key+']"], [name="smjp_rs_calendar_event_label['+key+'][time_start]"], [name^="smjp_rs_calendar_event_label['+key+']"]').first();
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
		let match = String(form[i].name || '').match(/^smjp_rs_calendar_event_([a-z_]+)\[(\d+)\](?:\[((?:pair_first|pair_second|time_start|time_end)(?:\]\[(?:pair_first|pair_second|time_start|time_end))*)\])?(\[\])?$/);
		if(!match){
			continue;
		}
		let name = match[1];
		let key = match[2];
		events[key] = events[key] || {};
		if(name === 'number'){
			keys.push(key);
		}
		if(name === 'label' && match[3]){
			events[key].label_tree = events[key].label_tree || {};
			let path = match[3].split('][');
			let cursor = events[key].label_tree;
			for(let p=0; p<path.length; p++){
				if(p === path.length - 1){
					cursor[path[p]] = String(form[i].value || '');
				}else{
					cursor[path[p]] = cursor[path[p]] || {};
					cursor = cursor[path[p]];
				}
			}
		}else if(match[3] && !match[3].includes('pair_')){
			events[key][match[3]] = String(form[i].value || '');
		}else if(match[4]){
			events[key][name] = [].concat(events[key][name] || [], String(form[i].value || ''));
		}else{
			events[key][name] = String(form[i].value || '');
		}
	}
	
	for(let key in events){
		if(!Object.prototype.hasOwnProperty.call(events, key) || events[key].label){
			continue;
		}
		if(events[key].label_tree && (events[key].label_tree.pair_first !== undefined || events[key].label_tree.pair_second !== undefined)){
			events[key].label = JSON.stringify(events[key].label_tree);
			events[key].pair = events[key].label_tree;
		}else if(events[key].time_start || events[key].time_end){
			events[key].label = formatTimeLabel(events[key].time_start, events[key].time_end);
		}else if(events[key].label_tree && (events[key].label_tree.time_start || events[key].label_tree.time_end)){
			events[key].label = formatTimeLabel(events[key].label_tree.time_start, events[key].label_tree.time_end);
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
		
		let $row = $('#event-settings tr[data-time="'+key+'"]');
		let hidden = !$row.children('td').length;
		let pairData = fields.pair || null;
		if(!pairData && fields.label){
			try{
				let parsed = JSON.parse(String(fields.label));
				if(parsed && typeof parsed === 'object' && ('pair_first' in parsed || 'pair_second' in parsed)){
					pairData = parsed;
				}
			}catch(e){}
		}
		if(!pairData && !hidden && $row.find('.rsc-event-pair').length){
			pairData = readPairInputs($row, key);
		}
		let label = pairData ? formatPairLabel(pairData) : displayEventLabel(fields.label || '');
		let isPair = !!pairData || (!hidden && $row.find('.rsc-event-pair').length > 0);
		let isImage = !isPair && (hidden
			? (SMJP_RSC.hiddenImageEvents || []).indexOf(key) !== -1
			: $row.find('.rsc-event-custom-label-image-button').length > 0);
		let message = '';
		
		if(isPair){
			if(!pairData || pairChildBlank(pairData.pair_first) || pairChildBlank(pairData.pair_second)){
				let imageMissing = false;
				if(!hidden){
					['first', 'second'].forEach(function(side){
						let value = pairData ? (side === 'first' ? pairData.pair_first : pairData.pair_second) : '';
						if(pairChildBlank(value) && $row.find('[data-rsc-pair-side="'+side+'"] .rsc-event-custom-label-image-button').length){
							imageMissing = true;
						}
					});
				}
				message = imageMissing ? SMJP_RSC.EVENT_IMAGE_REQUIRED : SMJP_RSC.EVENT_LABEL_REQUIRED;
			}
		}else if(isImage){
			if(!/^<img\s[^<>]*>$/i.test(label.trim()) && !/^[1-9][0-9]*$/.test(label)){
				message = SMJP_RSC.EVENT_IMAGE_REQUIRED;
			}
		}else if(blankLabel(label)){
			message = SMJP_RSC.EVENT_LABEL_REQUIRED;
		}
		
		if(message === ''){
			let endBeforeStart = false;
			if(isPair){
				let pairConfig = hidden ? hiddenPairTypeTree(fields) : null;
				endBeforeStart = !!(pairData && pairChildTimeEndBeforeStart(pairData, pairConfig));
			}else if(fields.time_start || fields.time_end){
				endBeforeStart = timeEndBeforeStart(fields.time_start, fields.time_end);
			}else if(fields.label_tree){
				endBeforeStart = pairChildTimeEndBeforeStart(fields.label_tree);
			}else if(hidden && (SMJP_RSC.hiddenTimeEvents || []).indexOf(key) !== -1){
				endBeforeStart = storedTimeEndBeforeStart(fields.label);
			}
			if(endBeforeStart){
				message = SMJP_RSC.EVENT_TIME_END_BEFORE_START;
			}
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
	let submitting = false;
	let disabledOnSubmit = [];
	
	function restoreSubmittedForm(){
		submitting = false;
		disabledOnSubmit.forEach(function(item){
			item.el.disabled = false;
			if(typeof item.value !== 'undefined'){
				item.el.value = item.value;
			}
		});
		disabledOnSubmit = [];
		$('.rsc-calendar-form [name="smjp_rsc_event_payload"]').remove();
	}
	
	// The back/forward cache brings the page back as it was after submitting.
	$(window).on('pageshow', function(e){
		if(e.originalEvent && e.originalEvent.persisted){
			if(submitting){
				$(document).trigger('rscRestoredAfterSubmit');
			}
			restoreSubmittedForm();
		}
	});
	
	$('.rsc-calendar-form').submit(function(e){
		let $form = $(this);
		
		// The first submit disabled the inputs, so a second one would post an empty list.
		if(submitting){
			e.preventDefault();
			return false;
		}
		
		let isEventPanel = $form.find('[name="smjp_rsc_setting"]').val() === 'event';
		
		if((isEventPanel || $form.find('[name^="smjp_rs_calendar_event_number"]').length) && !validateEventLabels($form.serializeArray(), false)){
			e.preventDefault();
			return false;
		}
		
		// Keep large event lists under max_input_vars by posting one JSON field.
		// An empty list still posts the payload so every event can be deleted.
		if(isEventPanel || $form.find('[name^="smjp_rs_calendar_event_number"]').length){
			try{
				let payload = [];
				$form.serializeArray().forEach(function(item){
					if(item.name.indexOf('smjp_rs_calendar_') === 0){
						payload.push(item);
					}
				});
				$form.find('[name="smjp_rsc_event_payload"]').remove();
				$('<input type="hidden" name="smjp_rsc_event_payload">').val(JSON.stringify(payload)).appendTo($form);
				$form.find('[name^="smjp_rs_calendar_"]').each(function(){
					if(!this.disabled){
						disabledOnSubmit.push({el: this});
						this.disabled = true;
					}
				});
			}catch(err){
				restoreSubmittedForm();
				e.preventDefault();
				return false;
			}
		}
		
		$form.find('input:hidden').not('[type="hidden"]').not('.rsc-lock-inputs input').each(function(i){
			// Inputs already disabled keep their values so they can be restored.
			if(!this.disabled){
				disabledOnSubmit.push({el: this, value: this.value});
				$(this).val('');
				$(this).prop('disabled', true);
			}
		});
		
		submitting = true;
		// Another handler may still cancel this submit.
		setTimeout(function(){
			if(e.isDefaultPrevented() || (e.originalEvent && e.originalEvent.defaultPrevented)){
				restoreSubmittedForm();
			}
		}, 0);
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
