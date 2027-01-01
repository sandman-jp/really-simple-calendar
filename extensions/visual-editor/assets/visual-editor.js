jQuery(function($){
	
	function stopEditorClick(e){
		e.stopPropagation();
	}
	
	function pairChildValue($child){
		let type = $child.attr('data-rsc-pair-type') || '';
		if(type === 'pair'){
			return pairValue($child.children('.rsc-ve-pair').first());
		}
		if(type === 'time'){
			let $times = $('.rsc-ve-input[type="time"]', $child);
			let start = $times.filter('[data-rsc-time="start"]').val() || '';
			let end = $times.filter('[data-rsc-time="end"]').val() || '';
			return {time_start: start, time_end: end};
		}
		let $input = $('.rsc-ve-input', $child);
		if($input.is(':radio')){
			return $input.filter(':checked').val() || '';
		}
		return $input.val() || '';
	}
	
	function pairValue($pair){
		return {
			pair_first: pairChildValue($pair.children('.rsc-ve-pair-child[data-rsc-pair-side="first"]').first()),
			pair_second: pairChildValue($pair.children('.rsc-ve-pair-child[data-rsc-pair-side="second"]').first()),
		};
	}
	
	function timeEndBeforeStart(start, end){
		start = String(start || '');
		end = String(end || '');
		return start !== '' && end !== '' && end < start;
	}
	
	function valueTimeEndBeforeStart(value){
		if(value && typeof value === 'object'){
			if('pair_first' in value || 'pair_second' in value){
				return valueTimeEndBeforeStart(value.pair_first) || valueTimeEndBeforeStart(value.pair_second);
			}
			if('time_start' in value || 'time_end' in value){
				return timeEndBeforeStart(value.time_start, value.time_end);
			}
		}
		return false;
	}
	
	function editorTimeEndBeforeStart($editor){
		let $pair = $('.rsc-ve-pair', $editor).first();
		if($pair.length){
			return valueTimeEndBeforeStart(pairValue($pair));
		}
		let $times = $('.rsc-ve-input[type="time"]', $editor);
		if($times.length){
			let start = $times.filter('[data-rsc-time="start"]').val() || '';
			let end = $times.filter('[data-rsc-time="end"]').val() || '';
			return timeEndBeforeStart(start, end);
		}
		return false;
	}
	
	function fieldValue($editor){
		let $pair = $('.rsc-ve-pair', $editor).first();
		if($pair.length){
			return JSON.stringify(pairValue($pair));
		}
		let $times = $('.rsc-ve-input[type="time"]', $editor);
		if($times.length){
			let start = $times.filter('[data-rsc-time="start"]').val() || '';
			let end = $times.filter('[data-rsc-time="end"]').val() || '';
			if(!start){
				return '';
			}
			return end ? (start + ' ~ ' + end) : start;
		}
		let $input = $('.rsc-ve-input', $editor);
		if($input.is(':radio')){
			return $input.filter(':checked').val() || '';
		}
		return $input.val() || '';
	}
	
	function parseTimeLabel(value){
		let text = String(value || '');
		try{
			let data = JSON.parse(text);
			if(data && typeof data === 'object'){
				if(Array.isArray(data)){
					return {
						start: data[0] ? String(data[0]) : '',
						end: data[1] ? String(data[1]) : '',
					};
				}
				if('time_start' in data || 'time_end' in data){
					return {
						start: data.time_start ? String(data.time_start) : '',
						end: data.time_end ? String(data.time_end) : '',
					};
				}
			}
		}catch(e){}
		
		let match = text.match(/^(\d{2}:\d{2})(?:\s*~\s*(\d{2}:\d{2}))?$/);
		return {
			start: match ? match[1] : '',
			end: match && match[2] ? match[2] : '',
		};
	}
	
	function syncEventForm(inputName, value){
		$('[name="'+inputName+'"]').each(function(){
			let $field = $(this);
			if($field.is(':radio')){
				$field.prop('checked', $field.val() === value);
			}else{
				$field.val(value);
			}
		});
		
		let time = parseTimeLabel(value);
		let keyMatch = String(inputName || '').match(/\[(\d+)\]$/);
		if(!keyMatch){
			return;
		}
		$('[name="smjp_rs_calendar_event_label['+keyMatch[1]+'][time_start]"]').val(time.start);
		$('[name="smjp_rs_calendar_event_label['+keyMatch[1]+'][time_end]"]').val(time.end);
		
		try{
			let pair = JSON.parse(String(value || ''));
			if(pair && typeof pair === 'object' && ('pair_first' in pair || 'pair_second' in pair)){
				syncPairForm(keyMatch[1], pair, '');
			}
		}catch(e){}
	}
	
	function syncPairForm(key, data, prefix){
		['pair_first', 'pair_second'].forEach(function(side){
			let value = data[side];
			let namePrefix = 'smjp_rs_calendar_event_label['+key+']'+prefix+'['+side+']';
			if(value && typeof value === 'object' && ('pair_first' in value || 'pair_second' in value)){
				syncPairForm(key, value, prefix+'['+side+']');
				return;
			}
			if(value && typeof value === 'object' && ('time_start' in value || 'time_end' in value)){
				$('[name="'+namePrefix+'[time_start]"]').val(value.time_start || '');
				$('[name="'+namePrefix+'[time_end]"]').val(value.time_end || '');
				return;
			}
			$('[name="'+namePrefix+'"]').each(function(){
				let $field = $(this);
				if($field.is(':radio')){
					$field.prop('checked', $field.val() === String(value || ''));
				}else{
					$field.val(value || '');
				}
			});
		});
	}
	
	function updateEventTitle($target, html){
		let $title = $('.rsc-calendar-event-title', $target).first();
		if(!$title.length){
			$title = $('<span class="rsc-calendar-event-title"></span>');
			let $triangle = $('.rsc-triangle', $target).first();
			if($triangle.length){
				$triangle.before($title);
			}else{
				$target.prepend($title);
			}
		}
		$title.html(html);
	}
	
	function closeSavedEvents(key){
		$('.rsc-calendar-event-wrapper[data-rsc-ve-key="'+key+'"] .rsc-calendar-event').each(function(){
			let $target = $(this);
			$('.rsc-ve-editor', $target).remove();
			$target.removeClass('is-active');
			resetEventContainment($target);
		});
	}
	
	function resetEventContainment($event){
		$event.css({
			transform: '',
			width: '',
			left: '',
			marginLeft: '',
			maxHeight: '',
			overflow: ''
		});
		$('.rsc-ve-editor', $event).css({
			maxHeight: '',
			overflow: ''
		});
	}
	
	function eventBox(event){
		let rect = event.getBoundingClientRect();
		let triangle = event.querySelector('.rsc-triangle');
		if(!triangle){
			return rect;
		}
		let tri = triangle.getBoundingClientRect();
		return {
			left: Math.min(rect.left, tri.left),
			right: Math.max(rect.right, tri.right),
			top: Math.min(rect.top, tri.top),
			bottom: Math.max(rect.bottom, tri.bottom),
			width: Math.max(rect.right, tri.right) - Math.min(rect.left, tri.left),
			height: Math.max(rect.bottom, tri.bottom) - Math.min(rect.top, tri.top)
		};
	}
	
	function containEventInTable($event){
		let event = $event[0];
		let table = event.closest('table.rsc-calendar');
		if(!table || !$event.hasClass('is-active')){
			return;
		}
		
		event.style.transition = 'none';
		resetEventContainment($event);
		
		let tableRect = table.getBoundingClientRect();
		let box = eventBox(event);
		let $editor = $('.rsc-ve-editor', $event);
		
		if(box.width > tableRect.width){
			event.style.width = tableRect.width + 'px';
			box = eventBox(event);
		}
		
		if($editor.length && box.height > tableRect.height){
			let extra = box.height - tableRect.height;
			let editorHeight = $editor[0].getBoundingClientRect().height;
			$editor.css({
				maxHeight: Math.max(80, editorHeight - extra) + 'px',
				overflow: 'auto'
			});
			box = eventBox(event);
		}
		
		let dx = 0;
		let dy = 0;
		if(box.left < tableRect.left){
			dx = tableRect.left - box.left;
		}
		if(box.right + dx > tableRect.right){
			dx = tableRect.right - box.right;
		}
		if(box.top < tableRect.top){
			dy = tableRect.top - box.top;
		}
		if(box.bottom + dy > tableRect.bottom){
			dy = tableRect.bottom - box.bottom;
		}
		
		if(dx || dy){
			event.style.transform = 'translate('+dx+'px, '+dy+'px)';
		}
		
		event.style.transition = '';
	}
	
	function occurrenceTime($wrapper){
		let time = $wrapper.closest('td').attr('data-time');
		return time ? String(time) : '';
	}
	
	function hideRepeatConfirm($editor){
		$('.rsc-ve-repeat-confirm', $editor).attr('hidden', true);
		$('.rsc-ve-save', $editor).show();
	}
	
	function showRepeatConfirm($editor){
		$('.rsc-ve-save', $editor).hide();
		$('.rsc-ve-repeat-confirm', $editor).removeAttr('hidden');
		containEventInTable($editor.closest('.rsc-calendar-event'));
	}
	
	function replaceSplitEvents($wrapper, data){
		let key = $wrapper.attr('data-rsc-ve-key');
		let calendar = $wrapper.attr('data-rsc-ve-calendar');
		let time = occurrenceTime($wrapper);
		
		$('.rsc-calendar-event-wrapper[data-rsc-ve-key="'+key+'"]').each(function(){
			let $target = $(this);
			let targetCalendar = $target.attr('data-rsc-ve-calendar');
			if(occurrenceTime($target) !== time){
				return;
			}
			if(data.store === 'calendar' && targetCalendar !== calendar){
				return;
			}
			
			let $replacement = $(data.eventHtml.trim());
			$replacement.attr('data-rsc-ve-calendar', targetCalendar);
			$target.replaceWith($replacement);
		});
	}
	
	function saveEditor($editor, split){
		let $event = $editor.closest('.rsc-calendar-event');
		let $wrapper = $event.closest('.rsc-calendar-event-wrapper');
		let $status = $('.rsc-ve-status', $editor);
		let $buttons = $('.rsc-ve-save, .rsc-ve-split, .rsc-ve-save-all', $editor);
		
		if($editor.data('rsc-ve-saving')){
			return;
		}
		if(editorTimeEndBeforeStart($editor)){
			$status.text(SMJP_RSC_VE.timeEndBeforeStart || SMJP_RSC_VE.failed);
			return;
		}
		$editor.data('rsc-ve-saving', true);
		$buttons.prop('disabled', true);
		$status.text(SMJP_RSC_VE.saving);
		
		$.ajax({
			url: SMJP_RSC_VE.ajaxUrl || ajaxurl,
			type: 'post',
			dataType: 'json',
			data: {
				action: 'smjp_rsc_ve_save_event_label',
				nonce: SMJP_RSC_VE.nonce,
				event_key: $wrapper.data('rsc-ve-key'),
				calendar_id: $wrapper.data('rsc-ve-calendar') || 0,
				label: fieldValue($editor),
				split: split ? '1' : '0',
				event_time: occurrenceTime($wrapper),
			},
		}).then(function(res){
			if(!res.success){
				$status.text(res.data || SMJP_RSC_VE.failed);
				$editor.data('rsc-ve-saving', false);
				$buttons.prop('disabled', false);
				hideRepeatConfirm($editor);
				return;
			}
			
			if(res.data.split && res.data.eventHtml){
				replaceSplitEvents($wrapper, res.data);
				return;
			}
			
			$status.text(SMJP_RSC_VE.saved);
			syncEventForm(res.data.inputName, res.data.label);
			
			let key = $wrapper.data('rsc-ve-key');
			$('.rsc-calendar-event-wrapper[data-rsc-ve-key="'+key+'"] .rsc-calendar-event').each(function(){
				updateEventTitle($(this), res.data.html);
			});
			
			window.setTimeout(function(){
				closeSavedEvents(key);
			}, 1500);
		}).fail(function(){
			$status.text(SMJP_RSC_VE.failed);
			$editor.data('rsc-ve-saving', false);
			$buttons.prop('disabled', false);
			hideRepeatConfirm($editor);
		});
	}
	
	function loadEditor($event){
		let $wrapper = $event.closest('.rsc-calendar-event-wrapper');
		let key = $wrapper.data('rsc-ve-key');
		if(!key || $('.rsc-ve-editor', $event).length){
			return;
		}
		
		$.ajax({
			url: SMJP_RSC_VE.ajaxUrl || ajaxurl,
			type: 'post',
			dataType: 'json',
			data: {
				action: 'smjp_rsc_ve_get_event_editor',
				nonce: SMJP_RSC_VE.nonce,
				event_key: key,
				calendar_id: $wrapper.data('rsc-ve-calendar') || 0,
			},
		}).then(function(res){
			if(!res.success || !$event.hasClass('is-active')){
				return;
			}
			$event.append(res.data);
			$('.rsc-ve-editor', $event).css('border-color', $event.css('background-color'));
			containEventInTable($event);
			$('.rsc-ve-image-preview', $event).on('load', function(){
				if($event.hasClass('is-active')){
					containEventInTable($event);
				}
			}).each(function(){
				if(this.complete){
					containEventInTable($event);
				}
			});
		});
	}
	
	$(document).on('click', '.rsc-calendar-event', function(){
		let $event = $(this);
		window.setTimeout(function(){
			if($event.hasClass('is-active')){
				containEventInTable($event);
				loadEditor($event);
			}else{
				$('.rsc-ve-editor', $event).remove();
				resetEventContainment($event);
			}
		}, 0);
	});
	
	$(window).on('resize', function(){
		$('.rsc-calendar-event.is-active').each(function(){
			containEventInTable($(this));
		});
	});
	
	$(document).on('click', function(){
		window.setTimeout(function(){
			$('.rsc-calendar-event').each(function(){
				if(!$(this).hasClass('is-active')){
					resetEventContainment($(this));
				}
			});
		}, 0);
	});
	
	$(document).on('click mousedown', '.rsc-ve-editor', stopEditorClick);
	
	$(document).on('click', '.rsc-ve-save', function(e){
		e.preventDefault();
		e.stopPropagation();
		
		let $editor = $(this).closest('.rsc-ve-editor');
		if($editor.attr('data-rsc-ve-repeating') === '1'){
			showRepeatConfirm($editor);
			return;
		}
		
		saveEditor($editor, false);
	});
	
	$(document).on('click', '.rsc-ve-split', function(e){
		e.preventDefault();
		e.stopPropagation();
		saveEditor($(this).closest('.rsc-ve-editor'), true);
	});
	
	$(document).on('click', '.rsc-ve-save-all', function(e){
		e.preventDefault();
		e.stopPropagation();
		saveEditor($(this).closest('.rsc-ve-editor'), false);
	});
	
	$(document).on('click', '.rsc-ve-image-button', function(e){
		e.preventDefault();
		e.stopPropagation();
		
		let $editor = $(this).closest('.rsc-ve-editor');
		let $scope = $(this).closest('.rsc-ve-pair-child, .rsc-ve-editor');
		let media = (window.wp && wp.media) ? wp.media : (window.parent && window.parent.wp ? window.parent.wp.media : null);
		if(!media){
			return;
		}
		let frame = media({
			title: SMJP_RSC_VE.chooseImageTitle,
			library: { type: 'image' },
			button: { text: SMJP_RSC_VE.chooseImage },
			multiple: false,
		});
		
		frame.on('select', function(){
			let file = frame.state().get('selection').first();
			let url = file.get('sizes') && file.get('sizes').thumbnail ? file.get('sizes').thumbnail.url : file.get('url');
			let sizes = file.get('sizes') || {};
			let img = document.createElement('img');
			img.setAttribute('src', sizes.full ? sizes.full.url : file.get('url'));
			img.setAttribute('alt', file.get('alt') || '');
			img.setAttribute('class', 'wp-image-'+file.id);
			$('.rsc-ve-input', $scope).val(img.outerHTML);
			$('.rsc-ve-image-preview', $scope).attr('src', url);
			$('.rsc-ve-image', $scope).addClass('has-image');
			let $event = $editor.closest('.rsc-calendar-event');
			let preview = $('.rsc-ve-image-preview', $scope)[0];
			if(preview && preview.complete){
				containEventInTable($event);
			}else if(preview){
				$(preview).one('load', function(){
					containEventInTable($event);
				});
			}
		});
		
		frame.open();
	});
	
	$(document).on('click', '.rsc-ve-image-remove', function(e){
		e.preventDefault();
		e.stopPropagation();
		
		let $editor = $(this).closest('.rsc-ve-editor');
		let $scope = $(this).closest('.rsc-ve-pair-child, .rsc-ve-editor');
		$('.rsc-ve-input', $scope).val('');
		$('.rsc-ve-image-preview', $scope).attr('src', '');
		$('.rsc-ve-image', $scope).removeClass('has-image');
		containEventInTable($editor.closest('.rsc-calendar-event'));
	});
});
