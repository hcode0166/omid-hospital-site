<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Omid Hospital Admin Suite & Real-Time Booking Engine (v5.0)
 * - Real-time shift capacity & availability calculator
 * - Patient self-service cancel, reschedule & appointment history
 * - Structured notification hooks (no real SMS sent; logged to Audit Log)
 * - Interactive Executive Dashboard SVG Charts
 * - Hospital Roles & Permissions Manager
 * - Audit Log & In-Panel Backup / Health Snapshot
 */
class Omid_Admin_Suite {

	const CAPACITY_OPTION = 'omid_shift_capacities_v1';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_install_schema_and_roles' ), 12 );

		// Public AJAX: live capacity, patient history, self-service cancel & reschedule
		add_action( 'wp_ajax_omid_check_availability', array( __CLASS__, 'ajax_check_availability' ) );
		add_action( 'wp_ajax_nopriv_omid_check_availability', array( __CLASS__, 'ajax_check_availability' ) );

		add_action( 'wp_ajax_omid_patient_history', array( __CLASS__, 'ajax_patient_history' ) );
		add_action( 'wp_ajax_nopriv_omid_patient_history', array( __CLASS__, 'ajax_patient_history' ) );

		add_action( 'wp_ajax_omid_cancel_appointment', array( __CLASS__, 'ajax_cancel_appointment' ) );
		add_action( 'wp_ajax_nopriv_omid_cancel_appointment', array( __CLASS__, 'ajax_cancel_appointment' ) );

		add_action( 'wp_ajax_omid_reschedule_appointment', array( __CLASS__, 'ajax_reschedule_appointment' ) );
		add_action( 'wp_ajax_nopriv_omid_reschedule_appointment', array( __CLASS__, 'ajax_reschedule_appointment' ) );

		// Notification Hooks -> structured internal audit log (NO real SMS sent)
		add_action( 'omid_appointment_booked', array( __CLASS__, 'on_appointment_booked' ), 10, 2 );
		add_action( 'omid_appointment_status_changed', array( __CLASS__, 'on_appointment_status_changed' ), 10, 3 );
		add_action( 'omid_appointment_rescheduled', array( __CLASS__, 'on_appointment_rescheduled' ), 10, 3 );
		add_action( 'omid_appointment_cancelled', array( __CLASS__, 'on_appointment_cancelled' ), 10, 2 );

		// Admin POST handlers
		add_action( 'admin_post_omid_save_shift_capacities', array( __CLASS__, 'handle_save_capacities' ) );
		add_action( 'admin_post_omid_assign_hospital_role', array( __CLASS__, 'handle_assign_role' ) );
		add_action( 'admin_post_omid_download_json_backup', array( __CLASS__, 'handle_download_json_backup' ) );
		add_action( 'admin_post_omid_admin_create_appointment', array( __CLASS__, 'handle_admin_create_appointment' ) );
		add_action( 'admin_post_omid_admin_delete_appointment', array( __CLASS__, 'handle_admin_delete_appointment' ) );

		// Register additional admin submenus
		add_action( 'admin_menu', array( __CLASS__, 'register_submenus' ), 15 );
	}

	public static function maybe_install_schema_and_roles() {
		$ver = get_option( 'omid_admin_suite_schema_ver', '' );
		if ( '5.0.0' === $ver ) {
			return;
		}
		global $wpdb;
		$table   = $wpdb->prefix . 'omid_audit_log';
		$charset = $wpdb->get_charset_collate();
		$sql     = "CREATE TABLE IF NOT EXISTS {$table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			event_type VARCHAR(64) NOT NULL,
			actor VARCHAR(120) NOT NULL DEFAULT 'system',
			target_ref VARCHAR(80) NOT NULL DEFAULT '',
			details TEXT NULL,
			ip_address VARCHAR(64) NOT NULL DEFAULT '',
			created_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			KEY event_type (event_type),
			KEY target_ref (target_ref),
			KEY created_at (created_at)
		) {$charset};";
		$wpdb->query( $sql );

		// Register custom hospital roles with granular capabilities
		$admin = get_role( 'administrator' );
		$caps  = array( 'omid_manage_appointments', 'omid_manage_inquiries', 'omid_manage_content', 'omid_view_audit' );
		if ( $admin ) {
			foreach ( $caps as $c ) {
				$admin->add_cap( $c );
			}
		}

		if ( ! get_role( 'omid_receptionist' ) ) {
			add_role(
				'omid_receptionist',
				'مسئول پذیرش و نوبت‌دهی امید',
				array(
					'read'                     => true,
					'omid_manage_appointments' => true,
				)
			);
		}
		if ( ! get_role( 'omid_quality_officer' ) ) {
			add_role(
				'omid_quality_officer',
				'کارشناس اعتباربخشی و صدای بیمار',
				array(
					'read'                  => true,
					'omid_manage_inquiries' => true,
					'omid_view_audit'       => true,
				)
			);
		}
		if ( ! get_role( 'omid_content_editor' ) ) {
			add_role(
				'omid_content_editor',
				'ویراستار محتوا و پزشکان امید',
				array(
					'read'                => true,
					'edit_posts'          => true,
					'publish_posts'       => true,
					'upload_files'        => true,
					'omid_manage_content' => true,
				)
			);
		}

		update_option( 'omid_admin_suite_schema_ver', '5.0.0' );
	}

	public static function log_event( $event_type, $target_ref = '', $details = '', $actor = '' ) {
		global $wpdb;
		$table = $wpdb->prefix . 'omid_audit_log';
		if ( '' === $actor ) {
			$u     = wp_get_current_user();
			$actor = ( $u && $u->ID ) ? $u->user_login : 'patient/public';
		}
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$wpdb->insert(
			$table,
			array(
				'event_type' => sanitize_key( $event_type ),
				'actor'      => mb_substr( sanitize_text_field( $actor ), 0, 120 ),
				'target_ref' => mb_substr( sanitize_text_field( $target_ref ), 0, 80 ),
				'details'    => is_string( $details ) ? $details : wp_json_encode( $details, JSON_UNESCAPED_UNICODE ),
				'ip_address' => mb_substr( $ip, 0, 64 ),
				'created_at' => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s' )
		);
	}

	/* ---- Notification Hook Listeners (No Real SMS Sent) ---- */
	public static function on_appointment_booked( $appt_id, $payload ) {
		$code = (string) ( $payload['tracking_code'] ?? ( '#' . $appt_id ) );
		$msg  = sprintf(
			'هوک اعلان نوبت جدید (بدون ارسال پیامک واقعی): بیمار %s | موبایل %s | تاریخ %s | شیفت %s',
			$payload['patient_name'] ?? '',
			$payload['phone'] ?? '',
			$payload['preferred_date'] ?? '',
			$payload['time_slot'] ?? ''
		);
		self::log_event( 'notify_hook_booked', $code, $msg );
	}

	public static function on_appointment_status_changed( $appt_id, $new_status, $row ) {
		$code = is_object( $row ) && ! empty( $row->tracking_code ) ? $row->tracking_code : ( '#' . $appt_id );
		$msg  = sprintf(
			'هوک تغییر وضعیت نوبت (بدون پیامک واقعی): وضعیت جدید=%s | بیمار=%s | یادداشت=%s',
			$new_status,
			is_object( $row ) ? ( $row->patient_name ?? '' ) : '',
			is_object( $row ) ? ( $row->admin_note ?? '' ) : ''
		);
		self::log_event( 'notify_hook_status_' . $new_status, $code, $msg );
	}

	public static function on_appointment_rescheduled( $appt_id, $old_data, $new_data ) {
		$code = (string) ( $new_data['tracking_code'] ?? ( '#' . $appt_id ) );
		$msg  = sprintf(
			'هوک تغییر زمان نوبت (بدون پیامک واقعی): از (%s / %s) به (%s / %s)',
			$old_data['preferred_date'] ?? '',
			$old_data['time_slot'] ?? '',
			$new_data['preferred_date'] ?? '',
			$new_data['time_slot'] ?? ''
		);
		self::log_event( 'notify_hook_rescheduled', $code, $msg );
	}

	public static function on_appointment_cancelled( $appt_id, $row ) {
		$code = is_object( $row ) && ! empty( $row->tracking_code ) ? $row->tracking_code : ( '#' . $appt_id );
		$msg  = sprintf(
			'هوک لغو نوبت توسط بیمار (بدون پیامک واقعی): بیمار=%s | تاریخ=%s',
			is_object( $row ) ? ( $row->patient_name ?? '' ) : '',
			is_object( $row ) ? ( $row->preferred_date ?? '' ) : ''
		);
		self::log_event( 'notify_hook_cancelled', $code, $msg );
	}

	/* ---- Real-Time Shift Capacity Engine ---- */
	public static function get_capacity_config() {
		$defaults = array(
			'default_morning' => 12,
			'default_evening' => 12,
			'default_any'     => 18,
			'departments'     => array(),
		);
		$saved = get_option( self::CAPACITY_OPTION, array() );
		if ( ! is_array( $saved ) ) {
			return $defaults;
		}
		return array_merge( $defaults, $saved );
	}

	public static function get_slot_availability( $department_id, $doctor_id, $date, $time_slot ) {
		global $wpdb;
		$cfg = self::get_capacity_config();

		$slot_key = 'any';
		if ( false !== mb_strpos( (string) $time_slot, 'صبح' ) ) {
			$slot_key = 'morning';
		} elseif ( false !== mb_strpos( (string) $time_slot, 'عصر' ) ) {
			$slot_key = 'evening';
		}

		$capacity = (int) ( $cfg[ 'default_' . $slot_key ] ?? 12 );
		$dept_id  = absint( $department_id );
		if ( $dept_id > 0 && isset( $cfg['departments'][ $dept_id ][ $slot_key ] ) ) {
			$override = (int) $cfg['departments'][ $dept_id ][ $slot_key ];
			if ( $override >= 0 ) {
				$capacity = $override;
			}
		}

		$booked = 0;
		$table  = $wpdb->prefix . 'omid_appointments';
		if ( '' !== trim( (string) $date ) ) {
			$date_variants = array( trim( (string) $date ) );
			if ( class_exists( 'Omid_Jalali' ) ) {
				$parsed_d = Omid_Jalali::parse_date_input( $date, false );
				if ( ! empty( $parsed_d['ok'] ) ) {
					$date_variants = array_values( array_unique( array( $parsed_d['jalali'], $parsed_d['iso'] ) ) );
				}
			}
			$placeholders = implode( ',', array_fill( 0, count( $date_variants ), '%s' ) );
			$where        = array( "status IN ('pending','confirmed','completed')", "preferred_date IN ({$placeholders})" );
			$params       = $date_variants;
			if ( '' !== trim( (string) $time_slot ) ) {
				$where[]  = 'time_slot = %s';
				$params[] = $time_slot;
			}
			if ( absint( $doctor_id ) > 0 ) {
				$where[]  = 'doctor_id = %d';
				$params[] = absint( $doctor_id );
			} elseif ( $dept_id > 0 ) {
				$where[]  = 'department_id = %d';
				$params[] = $dept_id;
			}
			$sql    = "SELECT COUNT(*) FROM {$table} WHERE " . implode( ' AND ', $where );
			$booked = (int) $wpdb->get_var( $wpdb->prepare( $sql, $params ) );
		}

		$remaining = max( 0, $capacity - $booked );
		$available = ( $remaining > 0 );
		if ( ! $available ) {
			$status_text = 'ظرفیت این شیفت تکمیل است — لطفاً شیفت یا تاریخ دیگری انتخاب کنید';
		} elseif ( $remaining <= 3 ) {
			$status_text = sprintf( 'ظرفیت محدود: فقط %d نوبت خالی باقی مانده است', $remaining );
		} else {
			$status_text = sprintf( 'ظرفیت فعال: %d از %d نوبت خالی است', $remaining, $capacity );
		}

		return array(
			'capacity'    => $capacity,
			'booked'      => $booked,
			'remaining'   => $remaining,
			'available'   => $available,
			'status_text' => $status_text,
		);
	}

	private static function normalize_digits( $str ) {
		$fa = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
		$ar = array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' );
		$en = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
		return str_replace( $ar, $en, str_replace( $fa, $en, (string) $str ) );
	}

	/* ---- AJAX: Real-Time Availability Check ---- */
	public static function ajax_check_availability() {
		check_ajax_referer( 'omid_frontend_nonce', 'nonce' );
		$dept_id = absint( $_POST['department_id'] ?? 0 );
		$doc_id  = absint( $_POST['doctor_id'] ?? 0 );
		$date    = trim( self::normalize_digits( sanitize_text_field( wp_unslash( $_POST['preferred_date'] ?? '' ) ) ) );
		$slot    = trim( sanitize_text_field( wp_unslash( $_POST['time_slot'] ?? 'شیفت صبح (۹ تا ۱۳)' ) ) );

		if ( '' === $date ) {
			$date = wp_date( 'Y-m-d' );
		}
		$avail = self::get_slot_availability( $dept_id, $doc_id, $date, $slot );
		wp_send_json_success( $avail );
	}

	/* ---- AJAX: Patient Appointment History ---- */
	public static function ajax_patient_history() {
		check_ajax_referer( 'omid_frontend_nonce', 'nonce' );
		global $wpdb;

		$phone = preg_replace( '/[^0-9]/', '', self::normalize_digits( sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ) ) );
		$nid   = preg_replace( '/[^0-9]/', '', self::normalize_digits( sanitize_text_field( wp_unslash( $_POST['national_code'] ?? '' ) ) ) );

		if ( ! preg_match( '/^09[0-9]{9}$/', $phone ) || ! preg_match( '/^[0-9]{10}$/', $nid ) ) {
			wp_send_json_error( array( 'message' => 'برای حفظ محرمانگی و مشاهده سوابق نوبت، وارد کردن شماره موبایل ۱۱ رقمی و کد ملی ۱۰ رقمی الزامی است.' ) );
		}

		$table = $wpdb->prefix . 'omid_appointments';
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE phone = %s AND national_code = %s ORDER BY id DESC LIMIT 12",
				$phone,
				$nid
			)
		);

		if ( empty( $rows ) ) {
			wp_send_json_error( array( 'message' => 'سابقه نوبتی با تطابق این شماره موبایل و کد ملی ثبت نشده است.' ) );
		}

		$status_map = array(
			'pending'   => 'در انتظار تایید پذیرش',
			'confirmed' => 'تایید شده — آماده مراجعه',
			'completed' => 'ویزیت انجام شده',
			'cancelled' => 'لغو شده',
		);

		$items = array();
		foreach ( $rows as $r ) {
			$j_date   = class_exists( 'Omid_Jalali' ) ? Omid_Jalali::format_from_gregorian( $r->preferred_date, false, false ) : $r->preferred_date;
			$j_label  = class_exists( 'Omid_Jalali' ) ? Omid_Jalali::format_from_gregorian( $r->preferred_date, true, true ) : $r->preferred_date;
			$items[]  = array(
				'tracking_code'     => $r->tracking_code ?: ( '#' . $r->id ),
				'patient_name'      => $r->patient_name,
				'department'        => $r->department_id ? get_the_title( $r->department_id ) : 'پذیرش کلینیک عمومی',
				'doctor'            => $r->doctor_id ? get_the_title( $r->doctor_id ) : 'اولین متخصص در دسترس',
				'preferred_date'    => $j_date,
				'preferred_date_fa' => $j_label,
				'time_slot'         => $r->time_slot,
				'status'            => $r->status,
				'status_label'      => $status_map[ $r->status ] ?? $r->status,
				'can_modify'        => in_array( $r->status, array( 'pending', 'confirmed' ), true ),
				'created_at'        => $r->created_at,
			);
		}

		wp_send_json_success( array(
			'count' => count( $items ),
			'items' => $items,
		) );
	}

	/* ---- AJAX: Patient Self-Service Cancel ---- */
	public static function ajax_cancel_appointment() {
		check_ajax_referer( 'omid_frontend_nonce', 'nonce' );
		global $wpdb;

		$code  = strtoupper( trim( self::normalize_digits( sanitize_text_field( wp_unslash( $_POST['tracking_code'] ?? '' ) ) ) ) );
		$phone = preg_replace( '/[^0-9]/', '', self::normalize_digits( sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ) ) );

		if ( '' === $code || ! preg_match( '/^09[0-9]{9}$/', $phone ) ) {
			wp_send_json_error( array( 'message' => 'برای لغو نوبت، وارد کردن کد پیگیری و شماره موبایل ثبت‌شده الزامی است.' ) );
		}

		$table = $wpdb->prefix . 'omid_appointments';
		$row   = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE tracking_code = %s AND phone = %s LIMIT 1",
				$code,
				$phone
			)
		);

		if ( ! $row ) {
			wp_send_json_error( array( 'message' => 'نوبتی با تطابق این کد پیگیری و شماره موبایل یافت نشد.' ) );
		}
		if ( 'cancelled' === $row->status ) {
			wp_send_json_error( array( 'message' => 'این نوبت پیش‌تر لغو شده است.' ) );
		}
		if ( 'completed' === $row->status ) {
			wp_send_json_error( array( 'message' => 'نوبت انجام‌شده قابل لغو نیست.' ) );
		}

		$note = trim( (string) $row->admin_note );
		$note = ( '' !== $note ? $note . ' | ' : '' ) . 'لغو آنلاین توسط بیمار در ' . current_time( 'Y-m-d H:i' );

		$wpdb->update(
			$table,
			array(
				'status'     => 'cancelled',
				'admin_note' => $note,
			),
			array( 'id' => (int) $row->id ),
			array( '%s', '%s' ),
			array( '%d' )
		);

		do_action( 'omid_appointment_cancelled', (int) $row->id, $row );

		wp_send_json_success( array(
			'tracking_code' => $code,
			'status'        => 'cancelled',
			'status_label'  => 'لغو شده',
			'message'       => 'نوبت شما با کد پیگیری ' . $code . ' با موفقیت لغو شد.',
		) );
	}

	/* ---- AJAX: Patient Self-Service Reschedule ---- */
	public static function ajax_reschedule_appointment() {
		check_ajax_referer( 'omid_frontend_nonce', 'nonce' );
		global $wpdb;

		$code     = strtoupper( trim( self::normalize_digits( sanitize_text_field( wp_unslash( $_POST['tracking_code'] ?? '' ) ) ) ) );
		$phone    = preg_replace( '/[^0-9]/', '', self::normalize_digits( sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ) ) );
		$new_date = trim( self::normalize_digits( sanitize_text_field( wp_unslash( $_POST['new_date'] ?? '' ) ) ) );
		$new_slot = trim( sanitize_text_field( wp_unslash( $_POST['new_time_slot'] ?? '' ) ) );

		if ( '' === $code || ! preg_match( '/^09[0-9]{9}$/', $phone ) ) {
			wp_send_json_error( array( 'message' => 'برای جابه‌جایی زمان نوبت، کد پیگیری و شماره موبایل ثبت‌شده الزامی است.' ) );
		}
		$new_date_label = $new_date;
		if ( class_exists( 'Omid_Jalali' ) ) {
			$parsed_nd = Omid_Jalali::parse_date_input( $new_date, true, 120 );
			if ( ! $parsed_nd['ok'] ) {
				wp_send_json_error( array( 'message' => $parsed_nd['message'] ) );
			}
			$new_date       = $parsed_nd['jalali'];
			$new_date_label = $parsed_nd['label_fa'];
		} else {
			if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $new_date ) ) {
				wp_send_json_error( array( 'message' => 'لطفاً تاریخ جدید معتبر را از تقویم انتخاب کنید.' ) );
			}
			$today = class_exists( 'Omid_Jalali' ) ? Omid_Jalali::gregorian( 'Y-m-d' ) : gmdate( 'Y-m-d' );
			$max_d = class_exists( 'Omid_Jalali' ) ? Omid_Jalali::gregorian( 'Y-m-d', time() + 120 * DAY_IN_SECONDS ) : gmdate( 'Y-m-d', strtotime( '+120 days' ) );
			if ( $new_date < $today || $new_date > $max_d ) {
				wp_send_json_error( array( 'message' => 'تاریخ جدید باید بین امروز تا ۴ ماه آینده باشد.' ) );
			}
		}
		$allowed_slots = array( 'شیفت صبح (۹ تا ۱۳)', 'شیفت عصر (۱۵ تا ۲۰)', 'اولین وقت خالی' );
		if ( ! in_array( $new_slot, $allowed_slots, true ) ) {
			wp_send_json_error( array( 'message' => 'شیفت جدید انتخاب‌شده معتبر نیست.' ) );
		}

		$table = $wpdb->prefix . 'omid_appointments';
		$row   = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE tracking_code = %s AND phone = %s LIMIT 1",
				$code,
				$phone
			)
		);
		if ( ! $row ) {
			wp_send_json_error( array( 'message' => 'نوبتی با تطابق این کد پیگیری و شماره موبایل یافت نشد.' ) );
		}
		if ( in_array( $row->status, array( 'cancelled', 'completed' ), true ) ) {
			wp_send_json_error( array( 'message' => 'این نوبت در وضعیت فعلی قابل جابه‌جایی نیست.' ) );
		}

		$avail = self::get_slot_availability( (int) $row->department_id, (int) $row->doctor_id, $new_date, $new_slot );
		if ( ! $avail['available'] ) {
			wp_send_json_error( array( 'message' => 'ظرفیت شیفت و تاریخ جدید انتخاب‌شده تکمیل است. لطفاً زمان دیگری انتخاب کنید.' ) );
		}

		$old_data = array(
			'preferred_date' => $row->preferred_date,
			'time_slot'      => $row->time_slot,
		);
		$note = trim( (string) $row->admin_note );
		$note = ( '' !== $note ? $note . ' | ' : '' ) . 'تغییر زمان توسط بیمار به ' . $new_date . ' (' . $new_slot . ')';

		$wpdb->update(
			$table,
			array(
				'preferred_date' => $new_date,
				'time_slot'      => $new_slot,
				'status'         => 'pending',
				'admin_note'     => $note,
			),
			array( 'id' => (int) $row->id ),
			array( '%s', '%s', '%s', '%s' ),
			array( '%d' )
		);

		do_action(
			'omid_appointment_rescheduled',
			(int) $row->id,
			$old_data,
			array(
				'tracking_code'  => $code,
				'preferred_date' => $new_date,
				'time_slot'      => $new_slot,
			)
		);

		wp_send_json_success( array(
			'tracking_code'     => $code,
			'preferred_date'    => $new_date,
			'preferred_date_fa' => $new_date_label,
			'time_slot'         => $new_slot,
			'status'            => 'pending',
			'status_label'      => 'در انتظار تایید پذیرش (زمان‌بندی مجدد)',
			'message'           => 'زمان نوبت شما با کد ' . $code . ' با موفقیت به ' . $new_date_label . ' — ' . $new_slot . ' تغییر یافت.',
		) );
	}

	/* ---- Admin Submenus ---- */
	public static function register_submenus() {
		add_submenu_page(
			'omid-hospital-dashboard',
			'ظرفیت شیفت‌ها و زمان‌بندی کلینیک',
			'ظرفیت شیفت‌ها',
			'manage_options',
			'omid-shift-capacity',
			array( __CLASS__, 'render_capacity_page' )
		);
		add_submenu_page(
			'omid-hospital-dashboard',
			'کاربران و سطوح دسترسی بیمارستان',
			'کاربران و دسترسی‌ها',
			'manage_options',
			'omid-roles-permissions',
			array( __CLASS__, 'render_roles_page' )
		);
		add_submenu_page(
			'omid-hospital-dashboard',
			'گزارش ممیزی و هوک‌های اعلان (Audit Log)',
			'گزارش ممیزی و اعلان‌ها',
			'manage_options',
			'omid-audit-log',
			array( __CLASS__, 'render_audit_page' )
		);
		add_submenu_page(
			'omid-hospital-dashboard',
			'بکاپ و سلامت پایگاه داده امید',
			'بکاپ و سلامت سامانه',
			'manage_options',
			'omid-backup-health',
			array( __CLASS__, 'render_backup_health_page' )
		);
	}

	/* ---- Executive Dashboard Interactive SVG Charts ---- */
	public static function render_dashboard_charts_html() {
		global $wpdb;
		$appt_t = $wpdb->prefix . 'omid_appointments';
		$inq_t  = $wpdb->prefix . 'omid_inquiries';

		$st_rows = $wpdb->get_results( "SELECT status, COUNT(*) AS cnt FROM {$appt_t} GROUP BY status" );
		$st_map  = array( 'pending' => 0, 'confirmed' => 0, 'completed' => 0, 'cancelled' => 0 );
		foreach ( (array) $st_rows as $r ) {
			if ( isset( $st_map[ $r->status ] ) ) {
				$st_map[ $r->status ] = (int) $r->cnt;
			}
		}
		$st_total = max( 1, array_sum( $st_map ) );

		// 14-day trend
		$days = array();
		for ( $i = 13; $i >= 0; $i-- ) {
			$d          = class_exists( 'Omid_Jalali' ) ? Omid_Jalali::gregorian( 'Y-m-d', time() - $i * DAY_IN_SECONDS ) : gmdate( 'Y-m-d', strtotime( "-{$i} days" ) );
			$days[ $d ] = 0;
		}
		$trend_rows = $wpdb->get_results(
			"SELECT DATE(created_at) AS d, COUNT(*) AS cnt FROM {$appt_t} WHERE created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY) GROUP BY DATE(created_at)"
		);
		foreach ( (array) $trend_rows as $tr ) {
			if ( isset( $days[ $tr->d ] ) ) {
				$days[ $tr->d ] = (int) $tr->cnt;
			}
		}
		$max_day = max( 1, max( $days ) );

		// Inquiries by type
		$inq_rows = $wpdb->get_results( "SELECT inquiry_type, COUNT(*) AS cnt FROM {$inq_t} GROUP BY inquiry_type ORDER BY cnt DESC LIMIT 6" );

		$st_meta = array(
			'pending'   => array( 'در انتظار تایید', '#d97706' ),
			'confirmed' => array( 'تایید شده', '#0b4f8c' ),
			'completed' => array( 'انجام شده', '#0e7c7b' ),
			'cancelled' => array( 'لغو شده', '#dc2626' ),
		);

		ob_start();
		?>
		<div class="omid-grid-2" style="margin-bottom:22px;">
			<div class="omid-card" style="margin-bottom:0;">
				<h2>
					<span>نمودار وضعیت نوبت‌های آنلاین</span>
					<span class="omid-badge omid-badge-blue">کل: <?php echo esc_html( array_sum( $st_map ) ); ?></span>
				</h2>
				<div style="display:grid;gap:12px;">
					<?php foreach ( $st_meta as $k => $info ) :
						$cnt = $st_map[ $k ];
						$pct = round( ( $cnt / $st_total ) * 100 );
						?>
						<div>
							<div style="display:flex;justify-content:space-between;font-size:13px;font-weight:700;margin-bottom:5px;">
								<span><?php echo esc_html( $info[0] ); ?></span>
								<span style="color:<?php echo esc_attr( $info[1] ); ?>;"><?php echo esc_html( $cnt ); ?> (<?php echo esc_html( $pct ); ?>%)</span>
							</div>
							<div style="height:10px;border-radius:999px;background:#eef2f6;overflow:hidden;">
								<div style="height:100%;width:<?php echo esc_attr( max( $cnt > 0 ? 4 : 0, $pct ) ); ?>%;background:<?php echo esc_attr( $info[1] ); ?>;border-radius:999px;transition:width .4s ease;"></div>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="omid-card" style="margin-bottom:0;">
				<h2>
					<span>روند ۱۴ روزه ثبت نوبت آنلاین</span>
					<span class="omid-badge omid-badge-green">زنده</span>
				</h2>
				<svg viewBox="0 0 420 150" width="100%" height="150" role="img" aria-label="روند ۱۴ روزه ثبت نوبت" style="display:block;overflow:visible;">
					<?php
					$idx = 0;
					foreach ( $days as $day_str => $val ) :
						$x     = 10 + ( $idx * 29 );
						$bar_h = (int) round( ( $val / $max_day ) * 100 );
						$y     = 118 - $bar_h;
						$label = substr( $day_str, 5 );
						?>
						<g>
							<rect x="<?php echo esc_attr( $x ); ?>" y="<?php echo esc_attr( $y ); ?>" width="18" height="<?php echo esc_attr( max( 3, $bar_h ) ); ?>" rx="4" fill="<?php echo $val > 0 ? '#0b4f8c' : '#e2e8f0'; ?>">
								<title><?php echo esc_html( $day_str . ': ' . $val . ' نوبت' ); ?></title>
							</rect>
							<?php if ( $val > 0 ) : ?>
								<text x="<?php echo esc_attr( $x + 9 ); ?>" y="<?php echo esc_attr( max( 12, $y - 4 ) ); ?>" text-anchor="middle" font-size="9.5" fill="#0f172a" font-weight="700"><?php echo esc_html( $val ); ?></text>
							<?php endif; ?>
							<?php if ( 0 === $idx % 2 ) : ?>
								<text x="<?php echo esc_attr( $x + 9 ); ?>" y="138" text-anchor="middle" font-size="8.5" fill="#64748b"><?php echo esc_html( $label ); ?></text>
							<?php endif; ?>
						</g>
						<?php
						$idx++;
					endforeach;
					?>
				</svg>
				<?php if ( ! empty( $inq_rows ) ) : ?>
					<div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;padding-top:8px;border-top:1px solid #eef2f6;">
						<?php foreach ( $inq_rows as $ir ) : ?>
							<span class="omid-badge omid-badge-amber"><?php echo esc_html( ( $ir->inquiry_type ?: 'عمومی' ) . ': ' . (int) $ir->cnt ); ?></span>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/* ---- Admin CRUD Handlers ---- */
	public static function handle_admin_create_appointment() {
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'omid_manage_appointments' ) ) {
			wp_die( 'دسترسی غیرمجاز' );
		}
		check_admin_referer( 'omid_admin_create_appt' );
		global $wpdb;

		$patient_name   = sanitize_text_field( wp_unslash( $_POST['patient_name'] ?? '' ) );
		$phone          = preg_replace( '/[^0-9]/', '', self::normalize_digits( sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ) ) );
		$national_code  = preg_replace( '/[^0-9]/', '', self::normalize_digits( sanitize_text_field( wp_unslash( $_POST['national_code'] ?? '' ) ) ) );
		$department_id  = absint( $_POST['department_id'] ?? 0 );
		$doctor_id      = absint( $_POST['doctor_id'] ?? 0 );
		$preferred_date = sanitize_text_field( wp_unslash( $_POST['preferred_date'] ?? wp_date( 'Y-m-d' ) ) );
		$time_slot      = sanitize_text_field( wp_unslash( $_POST['time_slot'] ?? 'شیفت صبح (۹ تا ۱۳)' ) );
		$insurance      = sanitize_text_field( wp_unslash( $_POST['insurance'] ?? 'آزاد' ) );
		$status         = sanitize_text_field( wp_unslash( $_POST['status'] ?? 'confirmed' ) );

		if ( mb_strlen( $patient_name ) >= 2 && preg_match( '/^09[0-9]{9}$/', $phone ) ) {
			$code  = 'OMD-' . gmdate( 'ymd' ) . '-' . strtoupper( substr( md5( wp_rand() . microtime( true ) ), 0, 4 ) );
			$table = $wpdb->prefix . 'omid_appointments';
			$wpdb->insert(
				$table,
				array(
					'tracking_code'  => $code,
					'patient_name'   => $patient_name,
					'national_code'  => $national_code,
					'phone'          => $phone,
					'department_id'  => $department_id,
					'doctor_id'      => $doctor_id,
					'preferred_date' => $preferred_date,
					'time_slot'      => $time_slot,
					'insurance'      => $insurance,
					'notes'          => 'ثبت دستی از پنل مدیریت پذیرش',
					'status'         => in_array( $status, array( 'pending', 'confirmed', 'completed', 'cancelled' ), true ) ? $status : 'confirmed',
					'created_at'     => current_time( 'mysql' ),
				),
				array( '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s' )
			);
			self::log_event( 'admin_create_appointment', $code, 'ثبت نوبت دستی برای ' . $patient_name );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=omid-appointments&created=1' ) );
		exit;
	}

	public static function handle_admin_delete_appointment() {
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'omid_manage_appointments' ) ) {
			wp_die( 'دسترسی غیرمجاز' );
		}
		$id = absint( $_GET['appt_id'] ?? 0 );
		check_admin_referer( 'omid_delete_appt_' . $id );
		global $wpdb;
		if ( $id > 0 ) {
			$table = $wpdb->prefix . 'omid_appointments';
			$row   = $wpdb->get_row( $wpdb->prepare( "SELECT tracking_code, patient_name FROM {$table} WHERE id = %d", $id ) );
			$wpdb->delete( $table, array( 'id' => $id ), array( '%d' ) );
			self::log_event( 'admin_delete_appointment', $row ? ( $row->tracking_code ?: '#' . $id ) : '#' . $id, 'حذف نوبت از پنل مدیریت' );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=omid-appointments&deleted=1' ) );
		exit;
	}

	/* ---- Admin Page: Shift Capacity Manager ---- */
	public static function handle_save_capacities() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی غیرمجاز' );
		}
		check_admin_referer( 'omid_save_capacities_nonce' );
		$cfg = array(
			'default_morning' => max( 1, absint( $_POST['default_morning'] ?? 12 ) ),
			'default_evening' => max( 1, absint( $_POST['default_evening'] ?? 12 ) ),
			'default_any'     => max( 1, absint( $_POST['default_any'] ?? 18 ) ),
			'departments'     => array(),
		);
		if ( ! empty( $_POST['dept_cap'] ) && is_array( $_POST['dept_cap'] ) ) {
			foreach ( $_POST['dept_cap'] as $did => $slots ) {
				$did = absint( $did );
				if ( $did > 0 && is_array( $slots ) ) {
					$cfg['departments'][ $did ] = array(
						'morning' => max( 0, absint( $slots['morning'] ?? $cfg['default_morning'] ) ),
						'evening' => max( 0, absint( $slots['evening'] ?? $cfg['default_evening'] ) ),
						'any'     => max( 0, absint( $slots['any'] ?? $cfg['default_any'] ) ),
					);
				}
			}
		}
		update_option( self::CAPACITY_OPTION, $cfg );
		self::log_event( 'update_shift_capacities', 'capacity', 'به‌روزرسانی ظرفیت شیفت‌های نوبت‌دهی' );
		wp_safe_redirect( admin_url( 'admin.php?page=omid-shift-capacity&saved=1' ) );
		exit;
	}

	public static function render_capacity_page() {
		$cfg   = self::get_capacity_config();
		$depts = get_posts( array( 'post_type' => 'omid_department', 'posts_per_page' => 50, 'post_status' => 'publish', 'orderby' => 'title', 'order' => 'ASC' ) );
		?>
		<div class="omid-admin-wrap">
			<div class="omid-hero-banner">
				<div>
					<h1>مدیریت ظرفیت شیفت‌ها و زمان‌بندی نوبت‌دهی</h1>
					<p>تعیین ظرفیت پذیرش زنده برای شیفت صبح، عصر و اولین وقت خالی (به‌صورت سراسری و اختصاصی هر بخش)</p>
				</div>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-hospital-dashboard' ) ); ?>" class="omid-btn omid-btn-glass">بازگشت به داشبورد</a>
			</div>
			<?php if ( ! empty( $_GET['saved'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p>تنظیمات ظرفیت شیفت‌ها با موفقیت ذخیره شد.</p></div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'omid_save_capacities_nonce' ); ?>
				<input type="hidden" name="action" value="omid_save_shift_capacities" />
				<div class="omid-card">
					<h2>ظرفیت پیش‌فرض سراسری (در هر روز)</h2>
					<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;">
						<label><strong>شیفت صبح (۹ تا ۱۳):</strong><input type="number" min="1" max="200" name="default_morning" value="<?php echo esc_attr( $cfg['default_morning'] ); ?>" class="regular-text" style="width:100%;margin-top:6px;" /></label>
						<label><strong>شیفت عصر (۱۵ تا ۲۰):</strong><input type="number" min="1" max="200" name="default_evening" value="<?php echo esc_attr( $cfg['default_evening'] ); ?>" class="regular-text" style="width:100%;margin-top:6px;" /></label>
						<label><strong>اولین وقت خالی:</strong><input type="number" min="1" max="200" name="default_any" value="<?php echo esc_attr( $cfg['default_any'] ); ?>" class="regular-text" style="width:100%;margin-top:6px;" /></label>
					</div>
				</div>
				<div class="omid-card">
					<h2>ظرفیت اختصاصی به تفکیک بخش و کلینیک</h2>
					<table class="omid-table">
						<thead>
							<tr><th>نام بخش / کلینیک</th><th>شیفت صبح</th><th>شیفت عصر</th><th>اولین وقت خالی</th></tr>
						</thead>
						<tbody>
							<?php foreach ( $depts as $d ) :
								$dc = $cfg['departments'][ $d->ID ] ?? array();
								?>
								<tr>
									<td><strong><?php echo esc_html( $d->post_title ); ?></strong></td>
									<td><input type="number" min="0" max="200" name="dept_cap[<?php echo esc_attr( $d->ID ); ?>][morning]" value="<?php echo esc_attr( $dc['morning'] ?? $cfg['default_morning'] ); ?>" style="width:85px;" /></td>
									<td><input type="number" min="0" max="200" name="dept_cap[<?php echo esc_attr( $d->ID ); ?>][evening]" value="<?php echo esc_attr( $dc['evening'] ?? $cfg['default_evening'] ); ?>" style="width:85px;" /></td>
									<td><input type="number" min="0" max="200" name="dept_cap[<?php echo esc_attr( $d->ID ); ?>][any]" value="<?php echo esc_attr( $dc['any'] ?? $cfg['default_any'] ); ?>" style="width:85px;" /></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
					<p style="margin-top:16px;"><button type="submit" class="omid-btn omid-btn-primary">ذخیره تنظیمات ظرفیت شیفت‌ها</button></p>
				</div>
			</form>
		</div>
		<?php
	}

	/* ---- Admin Page: Users, Roles & Permissions ---- */
	public static function handle_assign_role() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی غیرمجاز' );
		}
		check_admin_referer( 'omid_assign_role_nonce' );
		$user_id = absint( $_POST['user_id'] ?? 0 );
		$role    = sanitize_key( $_POST['hospital_role'] ?? '' );
		$allowed = array( 'administrator', 'omid_receptionist', 'omid_quality_officer', 'omid_content_editor', 'editor' );
		if ( $user_id > 0 && $user_id !== get_current_user_id() && in_array( $role, $allowed, true ) ) {
			$u = new WP_User( $user_id );
			if ( $u->exists() ) {
				$u->set_role( $role );
				self::log_event( 'assign_hospital_role', 'user:' . $user_id, 'تغییر نقش کاربر ' . $u->user_login . ' به ' . $role );
			}
		}
		wp_safe_redirect( admin_url( 'admin.php?page=omid-roles-permissions&updated=1' ) );
		exit;
	}

	public static function render_roles_page() {
		$users = get_users( array( 'number' => 50 ) );
		$roles = array(
			'administrator'        => 'مدیر ارشد سیستم (دسترسی کامل)',
			'omid_receptionist'    => 'مسئول پذیرش و نوبت‌دهی امید',
			'omid_quality_officer' => 'کارشناس اعتباربخشی و صدای بیمار',
			'omid_content_editor'  => 'ویراستار محتوا و پزشکان امید',
			'editor'               => 'ویرایشگر استاندارد وردپرس',
		);
		?>
		<div class="omid-admin-wrap">
			<div class="omid-hero-banner">
				<div>
					<h1>کاربران، نقش‌ها و سطوح دسترسی بیمارستان امید</h1>
					<p>مدیریت نقش‌های تخصصی (پذیرش، اعتباربخشی و صدای بیمار، ویراستار محتوا) مبتنی بر احراز هویت امن وردپرس</p>
				</div>
				<a href="<?php echo esc_url( admin_url( 'user-new.php' ) ); ?>" class="omid-btn omid-btn-gold">افزودن کاربر جدید +</a>
			</div>
			<?php if ( ! empty( $_GET['updated'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p>نقش کاربر با موفقیت به‌روزرسانی شد.</p></div>
			<?php endif; ?>
			<div class="omid-card">
				<h2>کاربران ثبت‌شده در سامانه</h2>
				<table class="omid-table">
					<thead><tr><th>نام کاربری</th><th>نام نمایشی</th><th>ایمیل</th><th>نقش فعلی</th><th>تغییر نقش بیمارستانی</th></tr></thead>
					<tbody>
						<?php foreach ( $users as $u ) :
							$cur_role = ! empty( $u->roles ) ? $u->roles[0] : '';
							?>
							<tr>
								<td dir="ltr" style="text-align:right;"><code><?php echo esc_html( $u->user_login ); ?></code></td>
								<td><strong><?php echo esc_html( $u->display_name ); ?></strong></td>
								<td dir="ltr" style="text-align:right;"><?php echo esc_html( $u->user_email ); ?></td>
								<td><span class="omid-badge omid-badge-blue"><?php echo esc_html( $roles[ $cur_role ] ?? $cur_role ); ?></span></td>
								<td>
									<?php if ( (int) $u->ID === get_current_user_id() ) : ?>
										<small style="color:#64748b;">حساب فعال شما</small>
									<?php else : ?>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:6px;align-items:center;">
											<?php wp_nonce_field( 'omid_assign_role_nonce' ); ?>
											<input type="hidden" name="action" value="omid_assign_hospital_role" />
											<input type="hidden" name="user_id" value="<?php echo esc_attr( $u->ID ); ?>" />
											<select name="hospital_role">
												<?php foreach ( $roles as $rk => $rl ) : ?>
													<option value="<?php echo esc_attr( $rk ); ?>" <?php selected( $cur_role, $rk ); ?>><?php echo esc_html( $rl ); ?></option>
												<?php endforeach; ?>
											</select>
											<button type="submit" class="button button-small">ذخیره</button>
										</form>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php
	}

	/* ---- Admin Page: Audit Log & Notification Hooks ---- */
	public static function render_audit_page() {
		global $wpdb;
		$table = $wpdb->prefix . 'omid_audit_log';
		$rows  = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id DESC LIMIT 120" );
		?>
		<div class="omid-admin-wrap">
			<div class="omid-hero-banner">
				<div>
					<h1>گزارش ممیزی و هوک‌های اعلان (Audit Log)</h1>
					<p>ثبت تمام رویدادهای نوبت‌دهی، لغو، تغییر زمان، تغییر وضعیت، دسترسی‌ها و هوک‌های اعلان (بدون ارسال پیامک واقعی)</p>
				</div>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-hospital-dashboard' ) ); ?>" class="omid-btn omid-btn-glass">بازگشت به داشبورد</a>
			</div>
			<div class="omid-card">
				<?php if ( empty( $rows ) ) : ?>
					<p style="color:#64748b;">هنوز رویدادی در گزارش ممیزی ثبت نشده است.</p>
				<?php else : ?>
					<table class="omid-table">
						<thead><tr><th>#</th><th>نوع رویداد</th><th>شناسه هدف</th><th>عامل</th><th>جزئیات</th><th>زمان</th></tr></thead>
						<tbody>
							<?php foreach ( $rows as $r ) : ?>
								<tr>
									<td><?php echo esc_html( $r->id ); ?></td>
									<td><span class="omid-badge omid-badge-blue" dir="ltr"><?php echo esc_html( $r->event_type ); ?></span></td>
									<td dir="ltr" style="text-align:right;"><code><?php echo esc_html( $r->target_ref ); ?></code></td>
									<td><?php echo esc_html( $r->actor ); ?></td>
									<td style="font-size:12.6px;"><?php echo esc_html( $r->details ); ?></td>
									<td dir="ltr" style="text-align:right;font-size:12px;"><?php echo esc_html( $r->created_at ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/* ---- Admin Page: Backup & System Health ---- */
	public static function handle_download_json_backup() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی غیرمجاز' );
		}
		check_admin_referer( 'omid_json_backup_nonce' );
		global $wpdb;

		$payload = array(
			'generated_at' => current_time( 'mysql' ),
			'site_url'     => home_url( '/' ),
			'db_prefix'    => $wpdb->prefix,
			'settings'     => Omid_Hospital_CMS::get_hospital_settings(),
			'capacities'   => self::get_capacity_config(),
			'appointments' => $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}omid_appointments ORDER BY id DESC LIMIT 1000", ARRAY_A ),
			'inquiries'    => $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}omid_inquiries ORDER BY id DESC LIMIT 1000", ARRAY_A ),
			'audit_log'    => $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}omid_audit_log ORDER BY id DESC LIMIT 500", ARRAY_A ),
		);

		self::log_event( 'admin_download_json_backup', 'backup', 'دریافت نسخه پشتیبان JSON از داده‌های بیمارستان امید' );

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="omid-hospital-snapshot-' . gmdate( 'Y-m-d-His' ) . '.json"' );
		echo wp_json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT );
		exit;
	}

	public static function render_backup_health_page() {
		global $wpdb;
		$appts = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}omid_appointments" );
		$inqs  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}omid_inquiries" );
		$logs  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}omid_audit_log" );
		?>
		<div class="omid-admin-wrap">
			<div class="omid-hero-banner">
				<div>
					<h1>بکاپ و سلامت پایگاه داده مستقل بیمارستان امید</h1>
					<p>وضعیت دیتابیس مستقل با پیشوند <code><?php echo esc_html( $wpdb->prefix ); ?></code> و دریافت فوری نسخه پشتیبان JSON</p>
				</div>
				<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=omid_download_json_backup' ), 'omid_json_backup_nonce' ) ); ?>" class="omid-btn omid-btn-gold">دانلود بکاپ JSON نوبت‌ها و تنظیمات</a>
			</div>
			<div class="omid-stats-grid">
				<div class="omid-stat-card"><div class="omid-stat-label">پیشوند جداول مستقل</div><div class="omid-stat-val" dir="ltr"><?php echo esc_html( $wpdb->prefix ); ?></div></div>
				<div class="omid-stat-card"><div class="omid-stat-label">رکوردهای نوبت آنلاین</div><div class="omid-stat-val"><?php echo esc_html( $appts ); ?></div></div>
				<div class="omid-stat-card"><div class="omid-stat-label">پیام‌ها و صدای بیمار</div><div class="omid-stat-val"><?php echo esc_html( $inqs ); ?></div></div>
				<div class="omid-stat-card"><div class="omid-stat-label">رویدادهای Audit Log</div><div class="omid-stat-val"><?php echo esc_html( $logs ); ?></div></div>
			</div>
		</div>
		<?php
	}
}
