jQuery(function($){
	
	//replace label field
	$('.rsc-event-custom-label-select').change(loadLabelField);
	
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
			},
			dataType: 'json',
			type: 'post',
		}).then(function(res){
			
			if(res.success){
				let $field = $('#rsc-event-label-field-'+id);
				$field.html(res.data);
				// Empty display names are reported by SMJP_RSC.validateEventLabels.
				$field.find('[required]').removeAttr('required');
				$('.rsc-event-custom-label-image-button', $field).click(smjp_rsc_cl_select_image);
				
				$('.rsc-event-custom-label-image-remove', $field).click(smjp_rsc_cl_remove_image);
			}
		});
	}
	
	//image uploader
	var cl_uploader;
	$('.rsc-event-custom-label-image-button').click(smjp_rsc_cl_select_image);
	
	$('.rsc-event-custom-label-image-remove').click(smjp_rsc_cl_remove_image);
	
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
		
		cl_uploader.on("select", function() {
			var images = cl_uploader.state().get("selection");
			
			images.each(function(file){
				let sizes = file.attributes.sizes || {};
				let url = sizes.thumbnail ? sizes.thumbnail.url : file.attributes.url;
				let img = document.createElement('img');
				img.setAttribute('src', sizes.full ? sizes.full.url : file.attributes.url);
				img.setAttribute('alt', file.attributes.alt || '');
				img.setAttribute('class', 'wp-image-'+file.id);
				$('input[name="smjp_rs_calendar_event_label['+id+']"]').val(img.outerHTML);
				$('#rsc-event-custom-label-image-'+id).attr('src', url);
				$('#rsc-event-custom-label-image-'+id).parent().addClass('has-image');
				$('tr[data-time="'+id+'"] .rsc-event-label-error-inline').remove();
			});
			
		});
		cl_uploader.open();
	}
	
	function smjp_rsc_cl_remove_image(e){
		e.preventDefault();
		$(this).siblings().attr('src', '');
		$(this).parent().removeClass('has-image');
		$(this).closest('tr[data-time]').find('input[name^="smjp_rs_calendar_event_label["]').val('');
	}
	
	$(document).on('rscRevealEventItem', 'tr[data-time]', function(){
		let $row = $(this);
		$row.find('.rsc-event-custom-label-select').change(loadLabelField);
		$row.find('.rsc-event-custom-label-image-button').click(smjp_rsc_cl_select_image);
		$row.find('.rsc-event-custom-label-image-remove').click(smjp_rsc_cl_remove_image);
	});
	
	// The first event row is cleared in place when it is deleted.
	$(document).on('rscClearEventItem', 'tr[data-time]', function(){
		let $select = $(this).find('.rsc-event-custom-label-select');
		if($select.length && $select.val() !== 'simple'){
			$select.val('simple');
			loadLabelField.call($select.get(0));
		}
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
		
		$('.rsc-event-custom-label-select', $tr).change(loadLabelField);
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