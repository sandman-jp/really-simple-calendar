<?php
namespace sandmanjp\ReallySimpleCalendar\Admin\Panel;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if(!class_exists('sandmanjp\ReallySimpleCalendar\Admin\config')):
	
class config extends panel{
	
	public $name = 'config';
	public $info = 'Admin Only';
	
	public $fields = array(
		SMJP_RS_CALENDAR.'_event_fields',
		SMJP_RS_CALENDAR.'_extensions',
		SMJP_RS_CALENDAR.'_capability',
	);
	
	public $lock_fields = array();
	
	private $_default_capability;
	
	public $use_preview = false;
	
	function __construct(){
	
		$this->_default_capability = smjp_rsc_get_default_capabilities();
	}
	
	function get_label(){
		return esc_html__('Configuration', 'really-simple-calendar');
	}
	
	function echo($settings){
		
		$class = $this->name;
		
		$capability = !empty($settings[SMJP_RS_CALENDAR.'_capability']) ? $settings[SMJP_RS_CALENDAR.'_capability'] : $this->_default_capability;
		
		$roles = get_editable_roles();
	?>
	
	<h2><?php esc_html_e('Extension Settings', 'really-simple-calendar'); ?></h2>
	<table class="form-table rsc-table">
		<?php $extensions = smjp_rsc_sanitize_extensions(get_option(SMJP_RS_CALENDAR.'_extensions')); ?>
		<tr>
			<th><label for="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_event_fields"><?php esc_html_e('Advanced Event Field', 'really-simple-calendar'); ?></label></th>
			<td>
				<input type="hidden" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_event_fields" value="simple">
				<input 
					type="checkbox" 
					id="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_event_fields" 
					name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_event_fields" 
					value="advanced" 
					<?php checked(get_option(SMJP_RS_CALENDAR.'_event_fields'), 'advanced'); ?>
					>
			</td>
		</tr>
		
		<?php foreach(smjp_rsc_get_allowed_extensions() as $extension=>$label): ?>
		<tr>
			<th><label for="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_extensions_<?php echo esc_attr($extension); ?>"><?php echo esc_html(smjp_rsc_get_extension_label($extension)); ?></label></th>
			<td>
				<input type="hidden" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_extensions[<?php echo esc_attr($extension); ?>]" value="">
				<input 
					type="checkbox" 
					id="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_extensions_<?php echo esc_attr($extension); ?>" 
					name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_extensions[<?php echo esc_attr($extension); ?>]" 
					value="1"
					<?php
					$capability_section = smjp_rsc_get_extension_capability_section($extension);
					if($capability_section !== ''){
						echo ' data-rsc-capability-section="'.esc_attr($capability_section).'"';
					}
					?>
					<?php checked($extensions[$extension], '1'); ?>
					>
			</td>
		</tr>
		<?php endforeach; ?>
		
	</table>
	
	<h2><?php esc_html_e('Manage Capability', 'really-simple-calendar'); ?></h2>
	<table class="form-table rsc-table-list rsc-table-each">

			<?php 
			$capability = apply_filters('smjp_rsc_get_user_capability', $capability);
			$sections = smjp_rsc_get_capability_sections();
			$section_extensions = array();
			foreach(smjp_rsc_get_allowed_extensions() as $extension=>$label){
				$section = smjp_rsc_get_extension_capability_section($extension);
				if($section !== ''){
					$section_extensions[$section] = $extension;
				}
			}
			?>
			<?php
			$capability_roles = array();
			foreach($roles as $role_key=>$role){
				if('administrator' != $role_key){
					$capability_roles[$role_key] = $role;
				}
			}
			?>
			<tr>
				<th></th>
				<?php foreach($capability_roles as $role_key=>$role): ?>
				<th><?php echo esc_html(translate_user_role($role['name'])); ?></th>
				<?php endforeach; ?>
			</tr>
			<?php foreach($sections as $kk=>$vv): ?>
				<?php
				$section_hidden = isset($section_extensions[$kk]) && empty($extensions[$section_extensions[$kk]]);
				?>
				<tr<?php echo isset($section_extensions[$kk]) ? ' data-rsc-capability-section="'.esc_attr($kk).'"' : ''; ?><?php echo $section_hidden ? ' hidden' : ''; ?>>
					<th><?php echo esc_html($vv); ?></th>
					<?php
					$cap_types = array(
						'read' => __('Read', 'really-simple-calendar'),
						'edit' => __('Edit', 'really-simple-calendar'),
						'manage' => __('Settings', 'really-simple-calendar'),
					);
					$cap_types = apply_filters('smjp_rsc_get_capability_types', $cap_types, $kk);
					unset($cap_types['full']);
					foreach($capability_roles as $k=>$v):
						$rsc_cap = smjp_rsc_get_role_capability($capability, 'rsc', $k);
						$choices = smjp_rsc_get_capability_choices_for_role($kk, $k, $rsc_cap);
						$role_cap_types = array();
						foreach($choices as $choice){
							if(isset($cap_types[$choice])){
								$role_cap_types[$choice] = $cap_types[$choice];
							}
						}
						$cap = smjp_rsc_get_role_capability($capability, $kk, $k);
					?>
					<td><?php if(empty($role_cap_types)): ?>
						&mdash;
					<?php else: ?>
					<label>
						<select name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_capability[<?php echo esc_attr($kk); ?>][<?php echo esc_attr($k); ?>]">
						<?php if($kk === 'cl' || $kk === 've'): ?>
						<option value="" <?php selected('', $cap); ?>>&mdash;</option>
						<?php endif; ?>
						<?php foreach($role_cap_types as $kkk=>$vvv): ?>
						<option value="<?php echo esc_attr($kkk); ?>" <?php selected($kkk, $cap); ?>><?php echo esc_html($vvv); ?></option>
						<?php endforeach; ?>
						
					</select></label>
					<?php endif; ?></td>
					<?php endforeach; ?>
				</tr>
			<?php endforeach; ?>
			
	</table>

	<?php
	}
}

endif;
