jQuery(function($){
	
	function bindCustomLabelControls($scope){
		$scope = $scope && $scope.length ? $scope : $(document);
		$scope.find('.rsc-event-custom-label-select').off('change', loadLabelField).on('change', loadLabelField);
		$scope.find('.rsc-event-custom-label-image-button').off('click', smjp_rsc_cl_select_image).on('click', smjp_rsc_cl_select_image);
		$scope.find('.rsc-event-custom-label-image-remove').off('click', smjp_rsc_cl_remove_image).on('click', smjp_rsc_cl_remove_image);
	}
	
	function loadLabelField(e){
		let type = $(this).val();
		var id = $(this).data('id');
		let action = 'smjp_rsc_get_custom_label_field';
		
		let val = $('#smjp_rsc_save_settings_nonce').val();
		$.ajax({
			url: ajaxurl,
			data: {
				action: action,
				smjp_rsc_data: {type: type, id: id},
				_nonce_val: val,
				post_ID: $('#post_ID').val() || '',
			},
			dataType: 'json',
			type: 'post',
		}).then(function(res){
			
			if(res.success){
				let $field = $('#rsc-event-label-field-'+id);
				$field.html(res.data);
				// Empty display names are reported by SMJP_RSC.validateEventLabels.
				$field.find('[required]').removeAttr('required');
				bindCustomLabelControls($field);
			}
		});
	}
	
	// Ask before deleting a custom label that events use. Copied rows get a new key.
	SMJP_RSC.confirmRemoveRow = function($tr){
		let messages = SMJP_RSC.customLabelDeleteMessages || {};
		let key = String($tr.attr('data-time') || '');
		if(!Object.prototype.hasOwnProperty.call(messages, key)){
			return true;
		}
		return window.confirm(messages[key]);
	};
	
	//image uploader
	var cl_uploader;
	bindCustomLabelControls($('#event-settings'));
	
	function smjp_rsc_cl_select_image(e){
		e.preventDefault();
		cl_uploader = wp.media({
			title: "画像を選択してください",
			library: {
				type: "image"
			},
			button: {
				text: "画像の選択"
			},
			multiple: false
		});
		
		var id = $(this).closest('tr[data-time]').data('time');
		var inputName = $(this).attr('data-input-name') || ('smjp_rs_calendar_event_label['+id+']');
		var $wrap = $(this).closest('.rsc-event-pair-child, .rsc-event-unit, tr[data-time]');
		
		cl_uploader.on("select", function() {
			var images = cl_uploader.state().get("selection");
			
			images.each(function(file){
				let sizes = file.attributes.sizes || {};
				let url = sizes.thumbnail ? sizes.thumbnail.url : file.attributes.url;
				let img = document.createElement('img');
				img.setAttribute('src', sizes.full ? sizes.full.url : file.attributes.url);
				img.setAttribute('alt', file.attributes.alt || '');
				img.setAttribute('class', 'wp-image-'+file.id);
				$('input[name="'+inputName+'"]').val(img.outerHTML);
				$wrap.find('.rsc-event-custom-label-image').attr('src', url);
				$wrap.find('.rsc-event-custom-label-image-wrap').addClass('has-image');
				$('tr[data-time="'+id+'"] .rsc-event-label-error-inline').remove();
			});
			
		});
		cl_uploader.open();
	}
	
	function smjp_rsc_cl_remove_image(e){
		e.preventDefault();
		let inputName = $(this).attr('data-input-name') || '';
		$(this).siblings().attr('src', '');
		$(this).parent().removeClass('has-image');
		if(inputName){
			$('input[name="'+inputName+'"]').val('');
		}else{
			$(this).closest('tr[data-time]').find('input[name^="smjp_rs_calendar_event_label["]').val('');
		}
	}
	
	$(document).on('rscRevealEventItem', 'tr[data-time]', function(){
		bindCustomLabelControls($(this));
	});
	
	// Filter replaces the event list HTML, so the new rows need the same controls.
	$('#event-settings').on('rscFilteredEventList', function(e, $list){
		bindCustomLabelControls($list && $list.length ? $list : $(this));
	});
	
	$('#event-settings').bind('rscAddEventItem', function(e, data){
		
		let $tr = data[0];
		let now = data[1];
		
		$tr.find('[id]').each(function(e){
			let new_id = $(this).attr('id').replace(/\-x$/, '-'+now);
			$(this).attr('id', new_id)
		});
		
		$tr.find('[data-event-id]').each(function(e){
			$(this).attr('data-event-id', now);
		});
		
		$('[data-id]', $tr).attr('data-id', now);
		
		bindCustomLabelControls($tr);
	});
	
	
	$('#event-settings').bind('rscAddEventCopy', function(e, data){
		
		let $tr = data[0];
		let now = data[1];
		let old = data[2];
		
		$tr.find('[id]').each(function(e){
			let new_id = $(this).attr('id').replace(old, now);
			$(this).attr('id', new_id)
		});
		
		$tr.find('[data-event-id]').each(function(e){
			$(this).attr('data-event-id', now);
		});
		
		
	});
});