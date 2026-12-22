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
		/*
		if (cl_uploader) {
			cl_uploader.open();
			return;
		}
		*/
		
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
		
		// var id = $(this).data('event-id');
		var id = $(this).closest('tr[data-time]').data('time');
		
		cl_uploader.on("select", function() {
			var images = cl_uploader.state().get("selection");
			
			images.each(function(file){
				let url = file.attributes.sizes.thumbnail.url;
				$('input[name="smjp_rs_calendar_event_label['+id+']"]').val(file.id);
				$('#rsc-event-custom-label-image-'+id).attr('src', url);
				$('#rsc-event-custom-label-image-'+id).parent().addClass('has-image');
				/*
				$("input:text[name=<?php echo $name; ?>]").val("");
				$("#<?php echo $name; ?>_thumbnail").empty();
				$("input:text[name=<?php echo $name; ?>]").val(file.attributes.sizes.full.url);
				$("#<?php echo $name; ?>_thumbnail").append('<img src="'+file.attributes.sizes.full.url+'" />');
				*/
			});
			
		});
		cl_uploader.open();
	}
	
	function smjp_rsc_cl_remove_image(e){
		e.preventDefault();
		var id = $(this).data('event-id');
		$(this).siblings().attr('src', '');
		$(this).parent().removeClass('has-image');
	}
	
	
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