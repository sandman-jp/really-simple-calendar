jQuery(function($){
	//event settings
	function eventFieldLocked($field){
		if(!$field.length){
			return false;
		}
		
		return $field.is('[readonly], :disabled') || $field.closest('tr').is('[disabled]');
	}
	
	function isEmptyListSubmit($el){
		let name = String($el.attr('name') || '');
		if(!$el.is('input[type="hidden"]') || String($el.val() || '') !== ''){
			return false;
		}
		
		return name.indexOf('_event_repeat') !== -1 || name.indexOf('_event_exclude') !== -1;
	}
	
	function setRestrictedControls($scope, restricted, $trigger){
		let locked = eventFieldLocked($trigger);
		
		$scope.find('input, select, textarea, button').each(function(){
			let $el = $(this);
			
			// Editable rows still submit empty repeat/exclude placeholders when Last is empty.
			if(restricted && !locked && isEmptyListSubmit($el)){
				$el.prop('disabled', false);
				return;
			}
			
			if(restricted || locked){
				$el.prop('disabled', true);
				return;
			}
			
			if(!$el.is('[readonly]')){
				$el.prop('disabled', false);
			}
		});
	}
	
	function resetEventRepeatDays($td){
		$td.find('.rsc-event-unit-repeat input[type="checkbox"]').prop('checked', false);
	}
	
	function syncEventColorRestriction($td){
		let $className = $td.find('.rsc-event-class-name');
		let $color = $td.find('.rsc-event-unit-color');
		
		if(!$color.length){
			return;
		}
		
		let restricted = $className.length > 0 && String($className.val() || '') !== '';
		$color.toggleClass('rsc-event-input-restricted', restricted);
		setRestrictedControls($color, restricted, $className);
	}
	
	function emptyEventExcludeList($td){
		$td.find('.rsc-event-exclude-list .rsc-event-exclude-value').remove();
	}
	
	function resetEventRepeatUnit($td){
		let $repeat = $td.find('.rsc-event-unit-repeat');
		
		if(!$repeat.length){
			return;
		}
		
		$repeat.find('input').each(function(){
			let $input = $(this);
			let type = String($input.attr('type') || '').toLowerCase();
			
			if(type === 'checkbox' || type === 'radio'){
				$input.prop('checked', false);
			}else if(type !== 'hidden'){
				$input.val('');
			}
		});
		
		emptyEventExcludeList($td);
	}
	
	function syncEventRepeatRestriction($td){
		let $last = $td.find('.rsc-calendar-event-last');
		let $repeat = $td.find('.rsc-event-unit-repeat');
		
		if(!$repeat.length){
			return;
		}
		
		let restricted = !$last.length || String($last.val() || '') === '';
		let $list = $repeat.find('.rsc-event-exclude-list');
		
		$repeat.toggleClass('rsc-event-input-restricted', restricted);
		setRestrictedControls($repeat, restricted, $last);
		
		if(restricted || eventFieldLocked($last)){
			$list.attr('disabled', 'disabled');
		}else if(!$list.is('[readonly]')){
			$list.removeAttr('disabled');
		}
		
		if(restricted){
			emptyEventExcludeList($td);
			if(!eventFieldLocked($last)){
				resetEventRepeatDays($td);
			}
		}
	}
	
	function syncEventRowRestrictions($row){
		$row.find('td').each(function(){
			let $td = $(this);
			syncEventColorRestriction($td);
			syncEventRepeatRestriction($td);
			$td.find('.rsc-calendar-event-last').each(function(){
				$(this).data('rscLastWasEmpty', String($(this).val() || '') === '');
			});
		});
	}
	
	function syncEventListRestrictions($list){
		$list.find('tr').each(function(){
			syncEventRowRestrictions($(this));
		});
	}
	
	$(document).on('input change', '.rsc-event-class-name', function(){
		syncEventColorRestriction($(this).closest('td'));
	});
	
	$(document).on('input change', '.rsc-calendar-event-last', function(){
		let $last = $(this);
		let $td = $last.closest('td');
		let wasEmpty = $last.data('rscLastWasEmpty');
		let isEmpty = String($last.val() || '') === '';
		
		if(typeof wasEmpty === 'undefined'){
			wasEmpty = isEmpty;
		}
		
		if(wasEmpty && !isEmpty){
			syncEventRepeatRestriction($td);
			resetEventRepeatUnit($td);
		}else if(isEmpty){
			emptyEventExcludeList($td);
			resetEventRepeatDays($td);
		}
		
		$last.data('rscLastWasEmpty', isEmpty);
		syncEventRepeatRestriction($td);
	});
	
	$(document).on('change', '.rsc-lock-inputs input', function(){
		syncEventRowRestrictions($(this).closest('tr'));
	});
	
	function setEventLowerOpen($toggle, open, animate){
		let $wrap = $toggle.closest('.rsc-event-lower-toggle');
		let $button = $wrap.find('.rsc-event-lower-toggle-button');
		if(!$button.length){
			$button = $toggle;
		}
		let $lower = $wrap.siblings('.rsc-event-lower-collapsible');
		let $icon = $button.find('.dashicons');
		let label = open ? $button.attr('data-close-label') : $button.attr('data-open-label');
		
		$button.attr('aria-expanded', open ? 'true' : 'false');
		$button.attr('aria-label', label);
		$button.attr('title', label);
		$icon.toggleClass('dashicons-arrow-up-alt2', open);
		$icon.toggleClass('dashicons-arrow-down-alt2', !open);
		
		$lower.stop(true, true);
		if(open){
			$lower.addClass('is-open');
			if(animate){
				$lower.slideDown(200, function(){
					$lower.css('display', '');
				});
			}else{
				$lower.css('display', '');
			}
		}else if(animate){
			$lower.slideUp(200, function(){
				$lower.removeClass('is-open');
				$lower.css('display', '');
			});
		}else{
			$lower.removeClass('is-open');
			$lower.css('display', '');
		}
	}
	
	function closeEventLower($row){
		let $toggle = $row.find('.rsc-event-lower-toggle-button');
		if($toggle.length){
			setEventLowerOpen($toggle, false, false);
		}
	}
	
	function revealCopiedRow($row){
		let $cells = $row.children('th, td');
		
		$cells.each(function(){
			$(this).wrapInner('<div class="rsc-copied-row-inner"></div>');
		});
		
		let $inners = $row.find('.rsc-copied-row-inner');
		$inners.hide();
		$inners.slideDown(280, function(){
			let $inner = $(this);
			$inner.replaceWith($inner.contents());
		});
		
		let row = $row.get(0);
		if(row && typeof row.scrollIntoView === 'function'){
			row.scrollIntoView({behavior: 'smooth', block: 'nearest'});
		}
	}
	
	function finishRemoveEventColumn($list, $tr){
		$tr.remove();
		
		//番号振り直し
		$list.find('tr').each(function(i){
			$(this).find('.rsc-col-index').text(i);
		});
	}
	
	function removeEventColumn(e){
		e.preventDefault();
		
		if($(this).attr('readonly')){
			return;
		}
		
		let $list = $(this).parents('.rsc-table-list');
		
		let $tr = 	$(this).parents('tr:first');
		let isEventRow = $tr.find('input[name*="smjp_rs_calendar_event_number"]').length > 0;
		
		if(isEventRow){
			if($tr.hasClass('rsc-row-deleting')){
				return;
			}
			
			$tr.addClass('rsc-row-deleting');
			$tr.animate({opacity: 0}, 300, function(){
				finishRemoveEventColumn($list, $tr);
			});
			return;
		}
		
		if(typeof SMJP_RSC.confirmRemoveRow === 'function' && !SMJP_RSC.confirmRemoveRow($tr)){
			return;
		}
		
		finishRemoveEventColumn($list, $tr);
	}
	
	/*
	 * Add one excluded date. Each date is sent as an item of 
	 * smjp_rs_calendar_event_exclude[time][].
	 * Return false when the date is empty, wrong format or already added.
	 */
	function addExcludeDate(time, date){
		
		if(!/^\d{4}-\d{2}-\d{2}$/.test(date)){
			return false;
		}
		
		let $item = $('<span class="rsc-event-exclude-value"></span>');
		let $list = $('tr[data-time="'+time+'"] .rsc-event-exclude-list');
		let attr = ($list.attr('disabled') || $list.attr('readonly')) ? 'disabled="disabled"' : '';
		
		let exists = false;
		$list.find('input').each(function(){
			if($(this).val() === date){
				exists = true;
			}
		});
		if(exists){
			return false;
		}
		
		$item.append('<input type="hidden" name="smjp_rs_calendar_event_exclude['+time+'][]" value="'+date+'" '+attr+'>');
		$item.append('<span class="rsc-event-exclude-date-item">'+date+'<button class="rsc-event-exclude-close"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="M12 13.06l3.712 3.713 1.061-1.06L13.061 12l3.712-3.712-1.06-1.06L12 10.938 8.288 7.227l-1.061 1.06L10.939 12l-3.712 3.712 1.06 1.061L12 13.061z"></path></svg></button></span>');
		$list.append($item);
		
		$('.rsc-event-exclude-close', $item).click(function(e){
			e.preventDefault();
			$(this).parents('.rsc-event-exclude-value').remove();
		});
		
		//sort by date
		let items = $list.children('.rsc-event-exclude-value').get().sort(function(a, b){
			let x = $('input', a).val();
			let y = $('input', b).val();
			return x < y ? -1 : (x > y ? 1 : 0);
		});
		$list.append(items);
		
		return true;
	}
	
	// Pick dates one after another. The picker is cleared after each date is added.
	function onChangeExcludeDate(e){
		e.preventDefault();
		
		// use the row's time, so that copied rows add to their own list.
		let time = $(this).closest('tr').attr('data-time');
		
		if($(this).prop('disabled')){
			$(this).val('');
			return;
		}
		
		addExcludeDate(time, $(this).val());
		$(this).val('');
	}
	$(document).on('change', '.rsc-event-exclude-date', onChangeExcludeDate);
	
	function initExcludeList(list){
		if(typeof list == 'undefined' || !list){
			return;
		}
		for(let o in list){
			let dates = list[o];
			for(let i=0; i<dates.length; i++){
				addExcludeDate(o, dates[i]);
			}
		}
	}
	
	if(typeof rsc_event_exclude_list != 'undefined'){
		initExcludeList(rsc_event_exclude_list);
	}
	
	syncEventListRestrictions($('.rsc-table-body'));
	
	$(document).on('click', '.rsc-col-delete', removeEventColumn);
	
	$(document).on('click', '.rsc-event-lower-toggle-button', function(e){
		e.preventDefault();
		setEventLowerOpen($(this), $(this).attr('aria-expanded') !== 'true', true);
	});
	
	function visibleInput($btn){
		return $btn.siblings('input[type="hidden"]').first();
	}

	function setEventVisible($btn, visible){
		let $input = visibleInput($btn);
		let $icon = $btn.find('.dashicons');
		let label = visible ? $btn.attr('data-hide-label') : $btn.attr('data-show-label');
		
		$input.val(visible ? '1' : '0');
		$icon.toggleClass('dashicons-visibility', visible);
		$icon.toggleClass('dashicons-hidden', !visible);
		$btn.attr('title', label);
		$btn.attr('aria-label', label);
		$btn.attr('aria-pressed', visible ? 'true' : 'false');
	}
	
	$(document).on('click', '.rsc-col-visible', function(e){
		e.preventDefault();
		
		if($(this).attr('readonly')){
			return;
		}
		
		let visible = visibleInput($(this)).val() !== '0';
		setEventVisible($(this), !visible);
	});
	
	/*
	 * Values of the event list, used to notice unsaved edits, additions, and deletions.
	 * Hidden rows may sit outside the table body, so the whole wrapper is read.
	 */
	function eventListSnapshot(){
		let values = [];
		$('#event-settings .rsc-table-list-wrapper').find('[name^="smjp_rs_calendar_event_"]').each(function(){
			if((this.type === 'checkbox' || this.type === 'radio') && !this.checked){
				return;
			}
			if($(this).closest('tr').hasClass('rsc-row-deleting')){
				return;
			}
			values.push([this.name, $(this).val()]);
		});
		return JSON.stringify(values);
	}
	
	let savedEventList = eventListSnapshot();
	
	// After returning to a submitted page, what is saved is unknown until the list is reloaded.
	$(document).on('rscRestoredAfterSubmit', function(){
		savedEventList = null;
	});
	
	function hasUnsavedEventChanges(){
		return eventListSnapshot() !== savedEventList;
	}
	
	function filterEventList(e){
		if(e){
			e.preventDefault();
		}
		
		let $list = $('.rsc-table-body');
		if(!$list.length){
			return;
		}
		
		let nonce = $('#smjp_rsc_save_settings_nonce').val();
		if(!nonce){
			return;
		}
		
		// The filtered list is rebuilt from saved events.
		if(hasUnsavedEventChanges() && !window.confirm(SMJP_RSC.EVENT_FILTER_UNSAVED)){
			return;
		}
		let requestedEventList = eventListSnapshot();
		
		let postId = $('#post_ID').val() || '';
		let action = (typeof SMJP_RSC != 'undefined' && SMJP_RSC.SMJP_RSC_FILTER_EVENTS)
			? SMJP_RSC.SMJP_RSC_FILTER_EVENTS
			: 'smjp_rsc_filter_events';
		
		$list.css('opacity', .5);
		
		$.ajax({
			url: ajaxurl,
			type: 'post',
			dataType: 'json',
			data: {
				action: action,
				_nonce_val: nonce,
				search_from: $('#rsc-search-from').val() || '',
				search_to: $('#rsc-search-to').val() || '',
				search_order: $('#rsc-search-order').val() || '',
				post_ID: postId
			}
		}).then(function(res){
			if(res.success && res.data && typeof res.data.html != 'undefined'){
				// Edits made while waiting need their own confirmation.
				if(eventListSnapshot() !== requestedEventList && hasUnsavedEventChanges() && !window.confirm(SMJP_RSC.EVENT_FILTER_UNSAVED)){
					$list.css('opacity', 1);
					return;
				}
				$list.html(res.data.html);
				SMJP_RSC.hiddenImageEvents = res.data.images || [];
				SMJP_RSC.hiddenTimeEvents = res.data.times || [];
				initExcludeList(res.data.excludes || {});
				$list.find('.rsc-lock-inputs input').off('change').change(SMJP_RSC.toggleReadonly);
				syncEventListRestrictions($list);
				$('#event-settings').trigger('rscFilteredEventList', [$list]);
				savedEventList = eventListSnapshot();
			}else{
				window.alert((res && res.data) ? res.data : (SMJP_RSC.EVENT_FILTER_FAILED || 'Filter failed'));
			}
			$list.css('opacity', 1);
		}, function(){
			window.alert(SMJP_RSC.EVENT_FILTER_FAILED || 'Filter failed');
			$list.css('opacity', 1);
		});
	}
	
	$(document).on('click', '.rsc-event-filter-button', filterEventList);
	
	// Show one event hidden by the period filter without reloading the other rows.
	SMJP_RSC.revealEventRow = function(key, fields){
		let $list = $('#event-settings .rsc-table-body');
		let $stash = $list.children('tr[data-time="'+key+'"]');
		let deferred = $.Deferred();
		if(!$stash.length){
			return deferred.reject().promise();
		}
		
		$.ajax({
			url: ajaxurl,
			type: 'post',
			dataType: 'json',
			data: {
				action: (typeof SMJP_RSC != 'undefined' && SMJP_RSC.SMJP_RSC_FILTER_EVENTS) ? SMJP_RSC.SMJP_RSC_FILTER_EVENTS : 'smjp_rsc_filter_events',
				_nonce_val: $('#smjp_rsc_save_settings_nonce').val(),
				post_ID: $('#post_ID').val() || '',
				event_key: key
			}
		}).then(function(res){
			let $row = res.success && res.data ? $($.parseHTML(res.data.html)).filter('tr').first() : $();
			if(!$row.length || !$stash.closest('body').length || $stash.children('td').length){
				deferred.reject();
				return;
			}
			
			let wasClean = !hasUnsavedEventChanges();
			let $wrapper = $('#event-settings .rsc-table-list-wrapper');
			$wrapper.find('input[type="hidden"][name$="['+key+']"], input[type="hidden"][name$="['+key+'][]"]').filter(function(){
				return !$(this).closest('td').length;
			}).remove();
			$stash.replaceWith($row);
			
			let start = fields.date || fields.last || '';
			let end = fields.last || fields.date || '';
			let $from = $('#rsc-search-from');
			let $to = $('#rsc-search-to');
			if(start && $from.val() && start < $from.val()){
				$from.val(start);
			}
			if(end && $to.val() && end > $to.val()){
				$to.val(end);
			}
			
			initExcludeList(res.data.excludes || {});
			$row.find('.rsc-lock-inputs input').change(SMJP_RSC.toggleReadonly);
			closeEventLower($row);
			syncEventRowRestrictions($row);
			$list.children('tr').each(function(i){
				$(this).find('.rsc-col-index').text(i);
			});
			SMJP_RSC.hiddenImageEvents = (SMJP_RSC.hiddenImageEvents || []).filter(function(k){ return k !== key; });
			SMJP_RSC.hiddenTimeEvents = (SMJP_RSC.hiddenTimeEvents || []).filter(function(k){ return k !== key; });
			$row.trigger('rscRevealEventItem');
			if(wasClean){
				savedEventList = eventListSnapshot();
			}
			deferred.resolve($row);
		}, function(){
			deferred.reject();
		});
		
		return deferred.promise();
	};
	
	$('.rsc-add-button').click(function(e){
		e.preventDefault();
		
		let $list = $(this).parents('table').find('.rsc-table-body');
		
		let $copy = $($('#event-column-template').html());
		
		$list.append($copy);
		let index = Date.now();
		
		let data = $copy.attr('data-time');
		
		if(typeof data != 'undefined'){
			data = data.replace('x', index);
			$copy.attr('data-time', data);
		}
		
		$copy.find('.rsc-col-index').text($copy.index());
		$copy.find('input, select, textarea').each(function(i){
			let name = $(this).attr('name');
			if(typeof name != 'undefined'){
				name = name.replace('[x]', '['+index+']');
				$(this).attr('name', name);
			}else{
				data = $(this).attr('data-time');
				if(typeof data != 'undefined'){
					data = data.replace('x', index);
					$(this).attr('data-time', data);
				}
			}
		});
		
		closeEventLower($copy);
		syncEventRowRestrictions($copy);
		
		$('#event-settings').trigger('rscAddEventItem', [[$copy, index]]);
		
		//番号振り直し
		$('tr', $list).each(function(i){
			$(this).find('.rsc-col-index').text(i);
		});
		
		$('.rsc-table-list-wrapper').animate({scrollTop: $('.rsc-table-list').height()});
	});
	
	
	$('#event-settings').bind('rscAddEventItem', function(e, data){
		
		// data is array($tr, time) 
		let $copy = data[0];
		
		$('.rsc-lock-inputs input', $copy).change(SMJP_RSC.toggleReadonly);
		
	});
	
	
	$(document).on('click', '.rsc-col-copy', function(e){
		e.preventDefault();
		let $tr = $(this).parents('tr');
		let time = $tr.attr('data-time');
		
		let $new_tr = $tr.clone(true);
		let now = Date.now();
		
		$new_tr.find('[name]').each(function(i){
			let new_name = $(this).attr('name').replace(time, now);
			$(this).attr('name', new_name);
		});
		
		$new_tr.attr('data-time', now);
		$new_tr.find('[name^="smjp_rs_calendar_event_number["]').val('1');
		$tr.after($new_tr);
		
		$('#event-settings').trigger('rscAddEventCopy', [[$new_tr, now, time]]);
		
		let $list = $(this).closest('.rsc-table-body');
		//番号振り直し
		$('tr', $list).each(function(i){
			$(this).find('.rsc-col-index').text(i);
		});
		
		closeEventLower($new_tr);
		syncEventRowRestrictions($new_tr);
		revealCopiedRow($new_tr);
	});
});
