<?php

namespace sandmanjp\ReallySimpleCalendar\calendar;

use sandmanjp\ReallySimpleCalendar\Domain\event as domain_event;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}


if(!class_exists('sandmanjp\ReallySimpleCalendar\Calendar\event')):

class event extends setting{
	public $options;
	
	private $_nums;
	private $_labels;
	private $_visibles;
	private $_classes;
	private $_dates;
	private $_lasts;
	private $_repeats;
	private $_excludes;
	private $_text_colors;
	private $_bg_colors;
	
	private $_days = array();
	private $_weeks = array();
	private $_event_filters = array();
	
	function get_option($key){
		$opt = get_option($key);
		$opt = apply_filters('smjp_rsc_get_option', $opt, $key);
		$opt = apply_filters('smjp_rsc_get_option_'.$key, $opt);
		
		if(isset($this->options[$key])){
			
			if(is_array($this->options[$key])){
				// Event preview keeps the rows still on the form, including an empty list.
				// Locked rows do not post disabled weekday, exclude, and color fields,
				// so those values stay from the saved list.
				if(!empty($this->options['preview_event_list']) && strpos($key, SMJP_RS_CALENDAR.'_event') === 0){
					$opt = $this->preview_event_field($key, $opt, $this->options);
				}else{
					foreach($this->options[$key] as $k=>$v){
						if(!is_array($opt)){
							$opt = array();
						}
						$opt[$k] = $v;
					}
				}
			}else{
				$opt = $this->options[$key];
			}
		}
		
		return $opt;
	}
	
	/*
	 * Posted preview values for rows that remain, with saved values for fields the form did not send.
	 */
	private function preview_event_field($key, $saved, $posted){
		$number_field = SMJP_RS_CALENDAR.'_event_number';
		$nums = (isset($posted[$number_field]) && is_array($posted[$number_field])) ? $posted[$number_field] : array();
		
		if($key === $number_field){
			return $nums;
		}
		
		if(!is_array($saved)){
			$saved = array();
		}
		$posted_field = (isset($posted[$key]) && is_array($posted[$key])) ? $posted[$key] : array();
		$merged = array();
		
		foreach($nums as $event_key=>$unused){
			if(array_key_exists($event_key, $posted_field)){
				$merged[$event_key] = $posted_field[$event_key];
			}else if(array_key_exists($event_key, $saved)){
				$merged[$event_key] = $saved[$event_key];
			}
		}
		
		return $merged;
	}
	
	function set_events($args){
		$this->clear_event_filters();
		
		$this->options = array();
		
		$this->_nums = array();
		$this->_labels = array();
		$this->_visibles = array();
		$this->_classes = array();
		$this->_dates = array();
		$this->_lasts = array();
		$this->_repeats = array();
		$this->_excludes = array();
		$this->_text_colors = array();
		$this->_bg_colors = array();
		$this->_weeks = array();
		$this->_days = array();
		
		foreach($args as $k=>$v){
			$this->options[$k] = $v;
		}
		
		$this->_weeks = array_fill(0, 7, array());
		
		if(empty($this->_nums)){
			$this->_nums = $this->get_option(SMJP_RS_CALENDAR.'_event_number');
			if(!$this->_nums){
				return;
			}
		}
		
		if(empty($this->_dates)){
			$this->_dates = $this->get_option(SMJP_RS_CALENDAR.'_event_date');
		}
		if(empty($this->_lasts)){
			$this->_lasts = $this->get_option(SMJP_RS_CALENDAR.'_event_last');
		}
		if(empty($this->_repeats)){
			$this->_repeats = $this->get_option(SMJP_RS_CALENDAR.'_event_repeat');
		}
		if(empty($this->_excludes)){
			$this->_excludes = $this->get_option(SMJP_RS_CALENDAR.'_event_exclude');
		}
		
		
		if(!is_array($this->_nums)){
			return;
		}
		foreach(array('_dates', '_lasts', '_repeats', '_excludes') as $prop){
			if(!is_array($this->$prop)){
				$this->$prop = array();
			}
		}
		
		$this->_exclude_common_events_if_disabled();
		
		if(empty($this->_nums)){
			return;
		}
		
		foreach($this->_nums as $k=>$n){
			
			if($this->_is_hidden($k)){
				continue;
			}
			
			$date = isset($this->_dates[$k]) ? $this->_dates[$k] : '';
			$last = isset($this->_lasts[$k]) ? $this->_lasts[$k] : '';
			$repeat = isset($this->_repeats[$k]) ? $this->_repeats[$k] : array();
			
			//最初の値はほぼ必ず空なので、後々用に削っとく
			if(isset($repeat[0]) && $repeat[0] === ''){
				unset($this->_repeats[$k][0]);
				unset($repeat[0]);
			}
			
			if(empty($repeat) && !empty($date)){
				
				if(!empty($last)){
					//曜日指定がなく、期間があるのは全曜日にフックする
					for($i=0; $i<7; $i++){
						$dw_name = strtolower(jddayofweek($i-1, 2)); //ジュリアン日は月曜日から始まるので
						$this->_weeks[$i][] = $k;
						$this->_register_event_filter('smjp_rsc_get_td_value_'.$dw_name);
					}
				}else{
					//single event
					$dt = \DateTime::createFromFormat('!Y-m-d', $date, wp_timezone());
					if(!$dt || $dt->format('Y-m-d') !== $date){
						continue;
					}
					$time_id = $dt->format('U');
					$this->_days[$time_id][] = $k;
					$this->_register_event_filter('smjp_rsc_get_td_value_'.(int)$time_id);
				}
			}
			
			
			//くり返し
			for($i=0; $i<7; $i++){
				
				if(is_array($repeat) && in_array($i, $repeat)){
					
					$dw_name = strtolower(jddayofweek($i-1, 2)); //ジュリアン日は月曜日から始まるので
					
					$this->_weeks[$i][] = $k;
					$this->_register_event_filter('smjp_rsc_get_td_value_'.$dw_name);
				}
			}
			
		};
	}
	
	function clear_event_filters(){
		foreach($this->_event_filters as $hook){
			remove_filter($hook, array($this, 'add_event'), 10);
		}
		$this->_event_filters = array();
	}
	
	private function _register_event_filter($hook){
		if(in_array($hook, $this->_event_filters, true)){
			return;
		}
		
		add_filter($hook, array($this, 'add_event'), 10, 2);
		$this->_event_filters[] = $hook;
	}
	
	function add_event($html, $time_id){
		return $this->_add_single_event($html, (int)$time_id);
	}
	
	/*
	 * Drop common (global) events from a Multi Calendar render when that calendar hides them.
	 * The main calendar always shows the common events.
	 */
	private function _exclude_common_events_if_disabled(){
		$calendar_id = \sandmanjp\ReallySimpleCalendar\Persistence\Event\event_store::current_calendar_id();
		if(!$calendar_id){
			return;
		}
		
		if(smjp_rsc_view_common_events_enabled($this->get_option(SMJP_RS_CALENDAR.'_view_common_events'))){
			return;
		}
		
		$global_nums = \sandmanjp\ReallySimpleCalendar\Persistence\Event\event_store::global_store()->get_field(SMJP_RS_CALENDAR.'_event_number');
		if(!is_array($global_nums) || empty($global_nums)){
			return;
		}
		
		$calendar_nums = \sandmanjp\ReallySimpleCalendar\Persistence\Event\event_store::calendar_store($calendar_id)->get_field(SMJP_RS_CALENDAR.'_event_number');
		if(!is_array($calendar_nums)){
			$calendar_nums = array();
		}
		
		foreach($this->_nums as $k=>$n){
			if(isset($global_nums[$k]) && !isset($calendar_nums[$k])){
				unset($this->_nums[$k], $this->_dates[$k], $this->_lasts[$k], $this->_repeats[$k], $this->_excludes[$k]);
			}
		}
	}
	
	private function _is_hidden($key){
		if(empty($this->_visibles)){
			$this->_visibles = $this->get_option(SMJP_RS_CALENDAR.'_event_visible');
		}
		if(!is_array($this->_visibles)){
			$this->_visibles = array();
		}
		
		return isset($this->_visibles[$key]) && (string)$this->_visibles[$key] === '0';
	}
	
	private function _create_event($events, $time_id){
		$html = '';
		
		foreach($events as $k):
			if($this->_is_hidden($k)){
				continue;
			}
			$domain = new domain_event();
			$domain->key = $k;
			$domain->date = !empty($this->_dates[$k]) ? $this->_dates[$k] : '';
			$domain->last = !empty($this->_lasts[$k]) ? $this->_lasts[$k] : '';
			$domain->excludes = !empty($this->_excludes[$k]) ? $this->_excludes[$k] : array();
			if(!$domain->occurs_on_time($time_id)){
				continue;
			}
			
			if(empty($this->_labels)){
				$this->_labels = $this->get_option(SMJP_RS_CALENDAR.'_event_label');
			}
			$label = isset($this->_labels[$k]) ? (string)$this->_labels[$k] : '';
			
			if(empty($this->_classes)){
				$this->_classes = $this->get_option(SMJP_RS_CALENDAR.'_event_class');
			}
			
			//クラスか色指定か
			$style = '';
			$class = '';
			if(empty($this->_classes[$k])){
				if(empty($this->_text_colors)){
					$this->_text_colors = $this->get_option(SMJP_RS_CALENDAR.'_event_text_color');
				}
				$text_color = !empty($this->_text_colors[$k]) ? sanitize_hex_color($this->_text_colors[$k]) : '';
				
				if(empty($this->_bg_colors)){
					$this->_bg_colors = $this->get_option(SMJP_RS_CALENDAR.'_event_bg_color');
				}
				$bg_color = !empty($this->_bg_colors[$k]) ? sanitize_hex_color($this->_bg_colors[$k]) : '';
				
				$styles = array();
				if($text_color){
					$styles[] = 'color:'.$text_color;
				}
				if($bg_color){
					$styles[] = 'background-color:'.$bg_color;
				}
				if($styles){
					$style = implode(';', $styles).';';
				}
			}else{
				$class = $this->_classes[$k];
			}
			
			$value = nl2br($label);
			$value = apply_filters('smjp_rsc_render_event_label', $value, $k);
			$image_html = smjp_rsc_image_label_html_if_unresolved($value, $label, $k);
			if($image_html !== ''){
				$value = $image_html;
			}else{
				$time_text = smjp_rsc_time_label_text_if_unresolved($value, $label);
				if($time_text !== ''){
					$value = $time_text;
				}else{
					$pair_html = smjp_rsc_pair_label_html_if_unresolved($value, $label, $k);
					if($pair_html !== ''){
						$value = $pair_html;
					}
				}
			}
			$title = smjp_rsc_get_event_label_title($label, $k);
			
			$allowed = wp_kses_allowed_html('post');
			$allowed = array_merge($allowed, array(
				'img' => array(
					'src' => true,
					'alt' => true,
					'title' => true,
					'id' => true,
					'class' => true,
				),
			));
			
			$event_attrs = apply_filters('smjp_rsc_calendar_event_attrs', '', $k);
			
			ob_start();
		?>
		<span class="rsc-calendar-event-wrapper rsc-calendar-event-<?php echo esc_attr($k); ?>"<?php echo $event_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filter must return escaped attributes. ?>><span class="rsc-calendar-event <?php echo esc_attr($class); ?>" title="<?php echo esc_attr($title); ?>"<?php echo $style !== '' ? ' style="'.esc_attr($style).'"' : ''; ?>><span class="rsc-calendar-event-title"><?php echo wp_kses($value, $allowed); ?></span><span class="rsc-triangle"></span></span></span>
		<?php
			$html .= ob_get_clean();
			
		endforeach;
		
		return $html;
	}
	
	private function _add_single_event($html, $time_id){
			
		$days = array();
		if(isset($this->_days[$time_id])){
			$days = $this->_days[$time_id];
		}
		
		$repeats = $this->_weeks[wp_date('w', (int)$time_id)];
		
		
		$html = '';
		
		$html .= $this->_create_event($repeats, (int)$time_id);
		$html .= $this->_create_event($days, (int)$time_id);
			
		
		$html = apply_filters('smjp_rsc_add_event', $html);
		
		return $html;
		
	}
}

endif;
