<?php
/**
 * Save, preview, and period filter paths used by the admin screens.
 */

use sandmanjp\ReallySimpleCalendar\Admin\admin;
use sandmanjp\ReallySimpleCalendar\Admin\ajax;
use sandmanjp\ReallySimpleCalendar\Admin\setting;
use sandmanjp\ReallySimpleCalendar\Admin\Panel\custom_label;
use sandmanjp\ReallySimpleCalendar\Admin\Panel\event;
use sandmanjp\ReallySimpleCalendar\custom_label\Admin\cl_event;
use sandmanjp\ReallySimpleCalendar\multi_calendar\multi_calendar;
use sandmanjp\ReallySimpleCalendar\multi_calendar\Admin\mc_ajax;
use sandmanjp\ReallySimpleCalendar\multi_calendar\Admin\mc_setting;
use sandmanjp\ReallySimpleCalendar\Persistence\Event\event_store;
use sandmanjp\ReallySimpleCalendar\Persistence\Event\event_writer;

class Test_Admin_Save_Paths extends RSC_UnitTestCase {

	const CL_ID = '5001';

	/** @var multi_calendar */
	private $mc;

	public static function wpSetUpBeforeClass( $factory ) {
		require_once SMJP_RSC_DIR . '/extensions/custom-label/custom-label.php';
		require_once SMJP_RSC_DIR . '/extensions/multi-calendar/multi-calendar.php';
		require_once SMJP_RSC_MC_DIR . '/admin/mc-setting.php';
		require_once SMJP_RSC_MC_DIR . '/admin/mc-ajax.php';
	}

	public function set_up() {
		parent::set_up();
		$GLOBALS['post'] = null;

		// Run the admin constructors that are skipped outside wp-admin.
		set_current_screen( 'dashboard' );
		$this->set_admin( new admin() );
		new cl_event();
		add_filter( 'smjp_rsc_get_admin_manage_panel', array( $GLOBALS['smjp_rsc_cl'], 'admin_add_panel' ) );
		// Hooks added once per class are lost when another test class ran first.
		remove_all_filters( 'smjp_rsc_get_option' );
		$this->mc = new multi_calendar();
		$this->mc->register();
		add_filter( 'smjp_rsc_before_get_calendar', array( $GLOBALS['smjp_rsc_cl'], 'load_fields' ) );
		$this->mc->ajax    = new mc_ajax();
		$this->mc->setting = new mc_setting();

		update_option( SMJP_RS_CALENDAR . '_event_fields', 'advanced' );
		foreach ( $this->january_view() as $key => $value ) {
			update_option( $key, $value );
		}
		update_option( SMJP_RS_CALENDAR . '_custom_label_number', array( self::CL_ID => '1' ) );
		update_option( SMJP_RS_CALENDAR . '_custom_label_name', array( self::CL_ID => 'Meeting' ) );
		update_option( SMJP_RS_CALENDAR . '_custom_label_type', array( self::CL_ID => 'textfield' ) );
	}

	public function tear_down() {
		$_GET     = array();
		$_POST    = array();
		$_REQUEST = array();
		$GLOBALS['post'] = null;
		$this->set_admin( null );
		set_current_screen( 'front' );
		parent::tear_down();
	}

	public function test_event_panel_marks_the_list_and_frees_the_starter_row() {
		ob_start();
		( new event() )->echo( array() );
		$html = ob_get_clean();

		$this->assertStringContainsString( 'name="' . SMJP_RS_CALENDAR . '_list_submitted" value="event"', $html );
		$this->assertDoesNotMatchRegularExpression( '/<input[^>]*_event_label\[\d+\][^>]*required/', $html );
	}

	public function test_marked_empty_save_deletes_every_event() {
		$this->add_event( $this->global_writer(), '8001', 'Gone', '2027-01-10' );

		$this->assertSame( '1', $this->save_events( array( $this->marker() ) ) );
		$this->assertSame( array(), $this->stored( 'number' ) );
	}

	public function test_unmarked_empty_save_keeps_events() {
		$this->add_event( $this->global_writer(), '8001', 'Kept', '2027-01-10' );

		$this->assertSame( 'invalid', $this->save_events( array() ) );
		$this->assertSame( 'invalid', $this->save_panel( 'event', array() ) );
		$this->assertSame( array( 8001 => 'Kept' ), $this->stored( 'label' ) );
	}

	public function test_untouched_starter_row_saves_and_blank_label_is_rejected() {
		$starter = array(
			$this->marker(),
			$this->item( 'number', '8001', '' ),
			$this->item( 'label', '8001', '' ),
			$this->item( 'date', '8001', '' ),
		);
		$this->assertSame( '1', $this->save_events( $starter ) );
		$this->assertSame( array(), $this->stored( 'number' ) );

		$starter[3] = $this->item( 'date', '8001', '2027-01-10' );
		$this->assertSame( 'empty_label', $this->save_events( $starter ) );
		$this->assertSame( array(), $this->stored( 'number' ) );
	}

	public function test_preview_empties_only_a_marked_list() {
		$this->add_event( $this->global_writer(), '8001', 'PreviewRow', '2027-01-10' );

		$this->assertStringContainsString( 'PreviewRow', $this->preview( array() ) );
		$this->assertStringContainsString( 'PreviewRow', $this->preview( array( $this->item( 'label', '8001', '' ) ) ) );
		$this->assertStringNotContainsString( 'PreviewRow', $this->preview( array( $this->marker() ) ) );
	}

	public function test_filtered_save_keeps_hidden_rows_and_custom_labels() {
		$this->add_filter_rows( $this->global_writer() );

		$panel = new event();
		$this->assertSame(
			array(
				8002 => 1,
				8001 => 0,
			),
			$panel->get_filtered_num( $this->store_settings( $this->global_store() ), '2027-01-01', '', '' )
		);

		$form = $this->filtered_form( 0 );
		$this->assertContains( $this->item( 'custom_label_selected', '8001', self::CL_ID ), $form );

		$this->assertSame( '1', $this->save_events( array_merge( array( $this->marker() ), $this->without_row( $form, '8002' ) ) ) );
		$this->assert_hidden_row_kept( 0 );
	}

	public function test_settings_user_save_keeps_locked_rows() {
		$this->add_locked_rows( $this->global_writer() );
		$this->become_settings_user();

		$form = array(
			$this->marker(),
			$this->item( 'number', '8001', '1' ),
			$this->item( 'label', '8001', 'Changed' ),
		);
		$this->assertSame( '1', $this->save_events( $form ) );
		$this->assertSame( array( 8001 => 'Locked' ), $this->stored( 'label' ) );

		$this->assertSame( '1', $this->save_events( array( $this->marker() ) ) );
		$this->assertSame( array( 8001 => 'Locked' ), $this->stored( 'label' ) );
	}

	public function test_custom_label_list_empties_only_when_marked() {
		$key = SMJP_RS_CALENDAR . '_custom_label_number';

		$this->assertSame( 'missing_list', $this->save_panel( 'custom_label', array() ) );
		$this->assertSame( array( self::CL_ID => '1' ), get_option( $key ) );

		$this->assertSame( '1', $this->save_panel( 'custom_label', array( SMJP_RS_CALENDAR . '_list_submitted' => 'custom_label' ) ) );
		$this->assertSame( array(), get_option( $key ) );
		$this->assertSame( array(), get_option( SMJP_RS_CALENDAR . '_custom_label_name' ) );
	}

	public function test_custom_label_usage_counts_common_and_calendar_events() {
		$calendar_id = $this->create_calendar();
		$this->add_event( $this->global_writer(), '8001', 'Common', '2027-01-10', array( 'custom_label_selected' => self::CL_ID ) );
		$this->add_event( event_writer::for_calendar( $calendar_id ), '8002', 'Own', '2027-01-10', array( 'custom_label_selected' => self::CL_ID ) );

		$counts = ( new custom_label() )->get_usage_counts();
		$this->assertSame( 2, $counts[ self::CL_ID ] );
	}

	public function test_multi_calendar_delete_all_keeps_common_events() {
		$calendar_id = $this->create_calendar();
		$this->add_event( $this->global_writer(), '8001', 'Common', '2027-01-10' );
		$this->add_event( event_writer::for_calendar( $calendar_id ), '8002', 'Own', '2027-01-11' );

		$this->save_calendar( $calendar_id, array( $this->marker() ) );

		$this->assertSame( array(), $this->stored( 'number', $calendar_id ) );
		$this->assertSame( array( 8001 => 'Common' ), $this->stored( 'label' ) );
	}

	public function test_multi_calendar_unmarked_save_keeps_events() {
		$calendar_id = $this->create_calendar();
		$this->add_event( event_writer::for_calendar( $calendar_id ), '8002', 'Own', '2027-01-11' );

		$this->save_calendar(
			$calendar_id,
			array(
				array(
					'name'  => SMJP_RS_CALENDAR . '_view_common_events',
					'value' => '0',
				),
				$this->item( 'label', '8002', '' ),
			)
		);

		$this->assertSame( array( 8002 => 'Own' ), $this->stored( 'label', $calendar_id ) );
		$this->assertSame( '0', get_post_meta( $calendar_id, SMJP_RS_CALENDAR . '_view_common_events', true ) );
	}

	public function test_multi_calendar_preview_empties_only_a_marked_list() {
		$calendar_id = $this->create_calendar();
		$this->add_event( $this->global_writer(), '8001', 'CommonRow', '2027-01-10' );
		$this->add_event( event_writer::for_calendar( $calendar_id ), '8002', 'OwnRow', '2027-01-11' );

		$this->assertStringContainsString( 'OwnRow', $this->mc_preview( $calendar_id, array() ) );
		$this->assertStringContainsString( 'OwnRow', $this->mc_preview( $calendar_id, array( $this->item( 'label', '8002', '' ) ) ) );

		$html = $this->mc_preview( $calendar_id, array( $this->marker() ) );
		$this->assertStringNotContainsString( 'OwnRow', $html );
		$this->assertStringContainsString( 'CommonRow', $html );
	}

	public function test_multi_calendar_filtered_save_keeps_hidden_rows_and_custom_labels() {
		$calendar_id = $this->create_calendar();
		$this->add_event( $this->global_writer(), '8000', 'Common', '2027-01-10' );
		$this->add_filter_rows( event_writer::for_calendar( $calendar_id ) );

		$form = $this->filtered_form( $calendar_id );
		$this->assertContains( $this->item( 'custom_label_selected', '8001', self::CL_ID ), $form );
		$this->assertNotContains( $this->item( 'number', '8000', '1' ), $form );

		$this->save_calendar( $calendar_id, array_merge( array( $this->marker() ), $this->without_row( $form, '8002' ) ) );
		$this->assert_hidden_row_kept( $calendar_id );
	}

	/**
	 * @dataProvider common_event_cases
	 */
	public function test_multi_calendar_settings_user_keeps_locked_rows( $common ) {
		$calendar_id = $this->create_calendar();
		$this->add_common_event( $common );
		$common_before = $this->store_settings( $this->reload_global_store() );
		$writer        = event_writer::for_calendar( $calendar_id );
		$this->add_locked_rows( $writer );
		$writer->save_field( $this->field( 'last' ), array( '8001' => '2027-01-31' ) );
		$writer->save_field( $this->field( 'repeat' ), array( '8001' => array( '1' ) ) );
		$this->become_settings_user();

		// A locked row stays on the form as read-only fields.
		$this->save_calendar(
			$calendar_id,
			array(
				$this->marker(),
				$this->item( 'number', '8001', '1' ),
				$this->item( 'label', '8001', 'Changed' ),
				$this->item( 'date', '8001', '2027-01-20' ),
				$this->item( 'number', '8002', '1' ),
				$this->item( 'label', '8002', 'Edited' ),
			)
		);

		$this->assertSame(
			array(
				8001 => 'Locked',
				8002 => 'Edited',
			),
			$this->stored( 'label', $calendar_id )
		);
		$this->assertSame( '2027-01-10', $this->stored( 'date', $calendar_id )[8001] );
		$this->assertSame( '1', $this->stored( 'lock', $calendar_id )[8001] );
		$this->assertSame( array( '1' ), $this->stored( 'repeat', $calendar_id )[8001] );

		$this->save_calendar( $calendar_id, array( $this->marker() ) );

		$this->assertSame( array( 8001 => 'Locked' ), $this->stored( 'label', $calendar_id ) );
		$this->assertSame( $common_before, $this->store_settings( $this->reload_global_store() ) );
	}

	/**
	 * @dataProvider common_event_cases
	 */
	public function test_multi_calendar_admin_can_change_and_delete_locked_rows( $common ) {
		$calendar_id = $this->create_calendar();
		$this->add_common_event( $common );
		$common_before = $this->store_settings( $this->reload_global_store() );
		$this->add_locked_rows( event_writer::for_calendar( $calendar_id ) );

		$this->save_calendar(
			$calendar_id,
			array(
				$this->marker(),
				$this->item( 'number', '8001', '1' ),
				$this->item( 'lock', '8001', '0' ),
				$this->item( 'label', '8001', 'Changed' ),
			)
		);
		$this->assertSame( array( 8001 => 'Changed' ), $this->stored( 'label', $calendar_id ) );
		$this->assertSame( array( 8001 => '0' ), $this->stored( 'lock', $calendar_id ) );

		$this->save_calendar( $calendar_id, array( $this->marker() ) );
		$this->assertSame( array(), $this->stored( 'number', $calendar_id ) );
		$this->assertSame( $common_before, $this->store_settings( $this->reload_global_store() ) );
	}

	public function common_event_cases() {
		return array(
			'no common events'          => array( 'none' ),
			'common event without lock' => array( 'unset' ),
			'unlocked common event'     => array( '0' ),
			'locked common event'       => array( '1' ),
		);
	}

	private function add_common_event( $common ) {
		if ( 'none' === $common ) {
			return;
		}
		$this->add_event( $this->global_writer(), '8000', 'Common', '2027-01-05', array( 'lock' => 'unset' === $common ? '0' : $common ) );
		if ( 'unset' === $common ) {
			$cache = $this->global_store()->load();
			delete_post_meta( $cache['posts'][8000], $this->field( 'lock' ) );
		}
	}

	private function set_admin( $admin ) {
		$property = new ReflectionProperty( 'ReallySimpleCalendar', '_admin' );
		$property->setAccessible( true );
		$property->setValue( SMJP_RSC(), $admin );
	}

	private function become_settings_user() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->assertTrue( smjp_rsc_current_user_can( 'manage' ) );
		$this->assertFalse( smjp_rsc_current_user_can( 'full' ) );
	}

	private function create_calendar() {
		return self::factory()->post->create(
			array(
				'post_type'    => SMJP_RS_CALENDAR,
				'post_status'  => 'publish',
				'post_content' => '',
			)
		);
	}

	private function add_event( $writer, $key, $label, $date, $extra = array() ) {
		$fields = array_merge(
			array(
				'lock'       => '0',
				'visible'    => '1',
				'label'      => $label,
				'date'       => $date,
				'last'       => '',
				'class'      => '',
				'text_color' => '#ffffff',
				'bg_color'   => '#999999',
			),
			$extra
		);
		$writer->save_field( $this->field( 'number' ), array( $key => '1' ), false );
		foreach ( $fields as $name => $value ) {
			$writer->save_field( $this->field( $name ), array( $key => $value ), false );
		}
	}

	private function add_filter_rows( $writer ) {
		$this->add_event(
			$writer,
			'8001',
			'Hidden',
			'2026-11-02',
			array(
				'last'                  => '2026-11-30',
				'repeat'                => array( '1' ),
				'exclude'               => array( '2026-11-09' ),
				'custom_label_selected' => self::CL_ID,
			)
		);
		$this->add_event( $writer, '8002', 'Shown', '2027-01-10' );
	}

	private function add_locked_rows( $writer ) {
		$this->add_event( $writer, '8001', 'Locked', '2027-01-10', array( 'lock' => '1' ) );
		$this->add_event( $writer, '8002', 'Open', '2027-01-11' );
	}

	private function assert_hidden_row_kept( $calendar_id ) {
		$this->assertSame( array( 8001 => 'Hidden' ), $this->stored( 'label', $calendar_id ) );
		$this->assertSame( array( 8001 => self::CL_ID ), $this->stored( 'custom_label_selected', $calendar_id ) );
		$this->assertSame( array( 8001 => array( '1' ) ), $this->stored( 'repeat', $calendar_id ) );
		$this->assertSame( array( 8001 => array( '2026-11-09' ) ), $this->stored( 'exclude', $calendar_id ) );
	}

	private function stored( $name, $calendar_id = 0 ) {
		event_store::flush();
		$store = $calendar_id ? event_store::calendar_store( $calendar_id ) : event_store::global_store();
		return $store->get_field( $this->field( $name ) );
	}

	private function store_settings( $store ) {
		$cache = $store->load();
		return $cache['fields'];
	}

	private function marker() {
		return array(
			'name'  => SMJP_RS_CALENDAR . '_list_submitted',
			'value' => 'event',
		);
	}

	private function item( $name, $key, $value ) {
		return array(
			'name'  => $this->field( $name ) . '[' . $key . ']',
			'value' => $value,
		);
	}

	private function without_row( $form, $key ) {
		return array_values(
			array_filter(
				$form,
				static function ( $item ) use ( $key ) {
					return false === strpos( $item['name'], '[' . $key . ']' );
				}
			)
		);
	}

	private function january_view() {
		return array(
			SMJP_RS_CALENDAR . '_type'        => 'month',
			SMJP_RS_CALENDAR . '_from'        => 'date',
			SMJP_RS_CALENDAR . '_from_date'   => '2027-01-01',
			SMJP_RS_CALENDAR . '_period'      => 'date',
			SMJP_RS_CALENDAR . '_period_date' => '2027-01-31',
		);
	}

	private function save_events( $form ) {
		return $this->save_panel( 'event', array( 'smjp_rsc_event_payload' => wp_json_encode( $form ) ) );
	}

	/**
	 * Submit a settings panel and return the rsc_saved result of the redirect.
	 */
	private function save_panel( $panel, $post ) {
		event_store::flush();
		$_GET  = array(
			'page' => SMJP_RSC_GENERAL_SETTINGS_PAGE,
			'rsc'  => $panel,
		);
		$post[ SMJP_RSC_ . 'save_settings_nonce' ] = wp_create_nonce( SMJP_RSC_ . $panel );
		$_POST = wp_slash( $post );

		$stop = static function ( $location ) {
			throw new RuntimeException( $location );
		};
		add_filter( 'wp_redirect', $stop );
		$location = '';
		try {
			( new setting() )->init();
		} catch ( RuntimeException $e ) {
			$location = $e->getMessage();
		}
		remove_filter( 'wp_redirect', $stop );
		$_GET  = array();
		$_POST = array();

		parse_str( (string) wp_parse_url( $location, PHP_URL_QUERY ), $query );
		$this->assertArrayHasKey( 'rsc_saved', $query );
		return $query['rsc_saved'];
	}

	private function save_calendar( $calendar_id, $form ) {
		// Each save is its own request in the browser.
		$this->set_admin( new admin() );
		event_store::flush();
		$content = wp_json_encode(
			array(
				'update_time' => 1,
				'data'        => $form,
			)
		);
		wp_update_post(
			wp_slash(
				array(
					'ID'           => $calendar_id,
					'post_content' => $content,
				)
			)
		);
		$GLOBALS['post'] = null;
	}

	private function call_ajax( $callback, $post ) {
		event_store::flush();
		$_POST = wp_slash( $post );
		$die   = static function () {
			return static function () {
				throw new WPAjaxDieStopException( '' );
			};
		};
		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', $die );

		ob_start();
		try {
			call_user_func( $callback );
		} catch ( WPAjaxDieStopException $e ) {
			unset( $e );
		}
		$output = ob_get_clean();

		remove_filter( 'wp_doing_ajax', '__return_true' );
		remove_filter( 'wp_die_ajax_handler', $die );
		$_POST = array();

		$response = json_decode( $output, true );
		$this->assertIsArray( $response, $output );
		$this->assertTrue( $response['success'], $output );
		return $response['data'];
	}

	private function preview( $form ) {
		return $this->call_ajax(
			array( new ajax(), 'get_calendar' ),
			array(
				'_panel_name'       => 'event',
				'_nonce_name'       => wp_create_nonce( SMJP_RSC_ . 'event' ),
				SMJP_RSC_ . 'data' => wp_json_encode( $form ),
			)
		);
	}

	private function mc_preview( $calendar_id, $form ) {
		$form[] = array(
			'name'  => 'post_ID',
			'value' => (string) $calendar_id,
		);
		$html   = $this->call_ajax(
			array( $this->mc->ajax, 'get_calendar' ),
			array(
				'_panel_name'       => 'multi',
				'_nonce_name'       => wp_create_nonce( SMJP_RSC_ . 'multi' ),
				SMJP_RSC_ . 'data' => wp_json_encode( $form ),
			)
		);
		$this->mc->ajax->params = array();
		return $html;
	}

	/**
	 * Filter the list from January 2027 and serialize it as the browser would.
	 */
	private function filtered_form( $calendar_id ) {
		$data = $this->call_ajax(
			array( new ajax(), 'filter_events' ),
			array(
				'_nonce_val'  => wp_create_nonce( $calendar_id ? SMJP_RSC_MC : SMJP_RSC_ . 'event' ),
				'search_from' => '2027-01-01',
				'post_ID'     => $calendar_id ? (string) $calendar_id : '',
			)
		);

		$form = array();
		// Hidden rows keep inputs directly inside <tr>, which an HTML parser would move.
		preg_match_all( '/<input\b[^>]*>|<select\b[^>]*>.*?<\/select>/s', $data['html'], $matches );
		foreach ( $matches[0] as $control ) {
			$tag = new WP_HTML_Tag_Processor( $control );
			$tag->next_tag();
			$name = $tag->get_attribute( 'name' );
			if ( ! $name || null !== $tag->get_attribute( 'disabled' ) ) {
				continue;
			}
			if ( 'SELECT' === $tag->get_tag() ) {
				$value = null;
				while ( $tag->next_tag( 'OPTION' ) ) {
					if ( null !== $tag->get_attribute( 'selected' ) ) {
						$value = $tag->get_attribute( 'value' );
						break;
					}
					if ( null === $value ) {
						$value = $tag->get_attribute( 'value' );
					}
				}
			} else {
				if ( in_array( $tag->get_attribute( 'type' ), array( 'checkbox', 'radio' ), true ) && null === $tag->get_attribute( 'checked' ) ) {
					continue;
				}
				$value = (string) $tag->get_attribute( 'value' );
			}
			$form[] = array(
				'name'  => $name,
				'value' => $value,
			);
		}
		return $form;
	}
}
