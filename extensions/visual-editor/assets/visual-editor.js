jQuery(function($){
	
	function stopEditorClick(e){
		e.stopPropagation();
	}
	
	function fieldValue($editor){
		let $input = $('.rsc-ve-input', $editor);
		if($input.is(':radio')){
			return $input.filter(':checked').val() || '';
		}
		return $input.val() || '';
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
		let $event = $editor.closest('.rsc-calendar-event');
		let $wrapper = $event.closest('.rsc-calendar-event-wrapper');
		let $status = $('.rsc-ve-status', $editor);
		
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
			},
		}).then(function(res){
			if(!res.success){
				$status.text(res.data || SMJP_RSC_VE.failed);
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
		});
	});
	
	$(document).on('click', '.rsc-ve-image-button', function(e){
		e.preventDefault();
		e.stopPropagation();
		
		let $editor = $(this).closest('.rsc-ve-editor');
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
			$('.rsc-ve-input', $editor).val(file.id);
			$('.rsc-ve-image-preview', $editor).attr('src', url);
			$('.rsc-ve-image', $editor).addClass('has-image');
			let $event = $editor.closest('.rsc-calendar-event');
			let preview = $('.rsc-ve-image-preview', $editor)[0];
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
		$('.rsc-ve-input', $editor).val('');
		$('.rsc-ve-image-preview', $editor).attr('src', '');
		$('.rsc-ve-image', $editor).removeClass('has-image');
		containEventInTable($editor.closest('.rsc-calendar-event'));
	});
});
