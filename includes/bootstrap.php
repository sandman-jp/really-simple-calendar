<?php
/*
 * Load order for the layered structure.
 * Old paths (calendar/event-*.php, admin/event.php, shortcode.php, widget.php)
 * remain as thin aliases for extensions and older requires.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$smjp_rsc_includes_dir = SMJP_RSC_DIR_INCLUDES;

// Persistence
require_once $smjp_rsc_includes_dir.'/Persistence/SettingsRepository.php';
require_once $smjp_rsc_includes_dir.'/Persistence/option_settings_repository.php';
require_once $smjp_rsc_includes_dir.'/Persistence/post_meta_settings_repository.php';
require_once $smjp_rsc_includes_dir.'/Persistence/Event/event-fields.php';
require_once $smjp_rsc_includes_dir.'/Persistence/Event/event-store.php';
require_once $smjp_rsc_includes_dir.'/Persistence/Event/event-writer.php';
require_once $smjp_rsc_includes_dir.'/Persistence/Event/event-post-types.php';
require_once $smjp_rsc_includes_dir.'/Persistence/settings.php';

// Domain
require_once $smjp_rsc_includes_dir.'/Domain/calendar_query.php';
require_once $smjp_rsc_includes_dir.'/Domain/view_range.php';
require_once $smjp_rsc_includes_dir.'/Domain/event.php';

// Application
require_once $smjp_rsc_includes_dir.'/Application/RenderCalendar.php';
require_once $smjp_rsc_includes_dir.'/Application/SaveSettings.php';
require_once $smjp_rsc_includes_dir.'/Application/SaveEvents.php';

// Compatibility aliases (old namespaces)
if(!class_exists('sandmanjp\ReallySimpleCalendar\calendar\event_fields', false)){
	class_alias('sandmanjp\ReallySimpleCalendar\Persistence\Event\event_fields', 'sandmanjp\ReallySimpleCalendar\calendar\event_fields');
}
if(!class_exists('sandmanjp\ReallySimpleCalendar\calendar\event_store', false)){
	class_alias('sandmanjp\ReallySimpleCalendar\Persistence\Event\event_store', 'sandmanjp\ReallySimpleCalendar\calendar\event_store');
}
if(!class_exists('sandmanjp\ReallySimpleCalendar\calendar\event_post_types', false)){
	class_alias('sandmanjp\ReallySimpleCalendar\Persistence\Event\event_post_types', 'sandmanjp\ReallySimpleCalendar\calendar\event_post_types');
}
if(!class_exists('sandmanjp\ReallySimpleCalendar\Admin\event_writer', false)){
	class_alias('sandmanjp\ReallySimpleCalendar\Persistence\Event\event_writer', 'sandmanjp\ReallySimpleCalendar\Admin\event_writer');
}

// Presentation + calendar engine
require_once $smjp_rsc_includes_dir.'/functions/template.php';
require_once $smjp_rsc_includes_dir.'/functions/calendar.php';
require_once $smjp_rsc_includes_dir.'/calendar/calendar.php';
require_once $smjp_rsc_includes_dir.'/Presentation/CalendarHtml.php';
require_once $smjp_rsc_includes_dir.'/Presentation/shortcode.php';

if(!class_exists('sandmanjp\ReallySimpleCalendar\shortcode', false)){
	class_alias('sandmanjp\ReallySimpleCalendar\Presentation\shortcode', 'sandmanjp\ReallySimpleCalendar\shortcode');
}
// widget.php extends WP_Widget — load on widgets_init (see ReallySimpleCalendar::widgets_init).

require_once $smjp_rsc_includes_dir.'/admin/admin.php';
require_once $smjp_rsc_includes_dir.'/extension.php';
