<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

require_once SMJP_RSC_DIR_INCLUDES.'/Presentation/widget.php';
if(!class_exists('sandmanjp\ReallySimpleCalendar\widget', false)){
	class_alias('sandmanjp\ReallySimpleCalendar\Presentation\widget', 'sandmanjp\ReallySimpleCalendar\widget');
}
