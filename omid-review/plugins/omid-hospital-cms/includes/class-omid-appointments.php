<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Omid_Appointments {

	public static function init() {
		add_action( 'wp_ajax_omid_book_appointment', array( __CLASS__, 'handle_ajax_booking' ) );
		add_action( 'wp_ajax_nopriv_omid_book_appointment', array( __CLASS__, 'handle_ajax_booking' ) );

		add_action( 'wp_ajax_omid_track_appointment', array( __CLASS__, 'handle_ajax_tracking' ) );
		add_action( 'wp_ajax_nopriv_omid_track_appointment', array( __CLASS__, 'handle_ajax_tracking' ) );

		add_action( 'wp_ajax_omid_submit_inquiry', array( __CLASS__, 'handle_ajax_inquiry' ) );
		add_action( 'wp_ajax_nopriv_omid_submit_inquiry', array( __CLASS__, 'handle_ajax_inquiry' ) );

		add_action( 'wp_ajax_omid_track_inquiry', array( __CLASS__, 'handle_ajax_track_inquiry' ) );
		add_action( 'wp_ajax_nopriv_omid_track_inquiry', array( __CLASS__, 'handle_ajax_track_inquiry' ) );

		add_action( 'wp_ajax_omid_lookup_lab_pacs', array( __CLASS__, 'handle_ajax_lab_pacs' ) );
		add_action( 'wp_ajax_nopriv_omid_lookup_lab_pacs', array( __CLASS__, 'handle_ajax_lab_pacs' ) );

		add_action( 'wp_ajax_omid_subscribe_newsletter', array( __CLASS__, 'handle_ajax_newsletter' ) );
		add_action( 'wp_ajax_nopriv_omid_subscribe_newsletter', array( __CLASS__, 'handle_ajax_newsletter' ) );

		add_action( 'admin_post_omid_update_appointment', array( __CLASS__, 'handle_admin_update' ) );
		add_action( 'admin_post_omid_update_inquiry', array( __CLASS__, 'handle_admin_inquiry_update' ) );
		add_action( 'admin_post_omid_export_appointments_csv', array( __CLASS__, 'handle_export_appointments_csv' ) );
		add_action( 'admin_post_omid_export_inquiries_csv', array( __CLASS__, 'handle_export_inquiries_csv' ) );
	}

	private static function csv_cell( $v ) {
		$s = (string) $v;
		if ( '' !== $s && in_array( $s[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			$s = "'" . $s;
		}
		return $s;
	}

	public static function handle_export_appointments_csv() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی غیرمجاز' );
		}
		check_admin_referer( 'omid_export_csv_nonce' );
		global $wpdb;
		$table = $wpdb->prefix . 'omid_appointments';
		$rows  = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id DESC LIMIT 1000" );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="omid-appointments-' . wp_date( 'Y-m-d' ) . '.csv"' );
		echo "\xEF\xBB\xBF";
		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, array( 'کد پیگیری', 'نام بیمار', 'کد ملی', 'موبایل', 'بخش', 'پزشک', 'تاریخ پیشنهادی', 'شیفت', 'بیمه', 'وضعیت', 'توضیحات', 'یادداشت پذیرش', 'تاریخ ثبت (شمسی)' ) );
		foreach ( $rows as $r ) {
			$created_j = ( ! empty( $r->created_at ) && class_exists( 'Omid_Jalali' ) ) ? Omid_Jalali::format_from_gregorian( $r->created_at, false, true ) : (string) $r->created_at;
			fputcsv( $out, array_map( array( __CLASS__, 'csv_cell' ), array(
				$r->tracking_code ?: ( '#' . $r->id ),
				$r->patient_name,
				$r->national_code,
				$r->phone,
				$r->department_id ? get_the_title( $r->department_id ) : '',
				$r->doctor_id ? get_the_title( $r->doctor_id ) : '',
				$r->preferred_date,
				$r->time_slot,
				$r->insurance,
				$r->status,
				$r->notes,
				$r->admin_note,
				$created_j,
			) ) );
		}
		fclose( $out );
		exit;
	}

	public static function handle_export_inquiries_csv() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی غیرمجاز' );
		}
		check_admin_referer( 'omid_export_csv_nonce' );
		global $wpdb;
		$table = $wpdb->prefix . 'omid_inquiries';
		$rows  = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id DESC LIMIT 1000" );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="omid-inquiries-' . wp_date( 'Y-m-d' ) . '.csv"' );
		echo "\xEF\xBB\xBF";
		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, array( 'کد رهگیری', 'نوع پیام', 'بخش مرتبط', 'نام', 'تماس', 'موضوع', 'شرح پیام', 'وضعیت', 'پاسخ مدیریت', 'تاریخ ثبت (شمسی)' ) );
		foreach ( $rows as $r ) {
			$created_j = ( ! empty( $r->created_at ) && class_exists( 'Omid_Jalali' ) ) ? Omid_Jalali::format_from_gregorian( $r->created_at, false, true ) : (string) ( $r->created_at ?? '' );
			fputcsv( $out, array_map( array( __CLASS__, 'csv_cell' ), array(
				$r->tracking_code ?? ( '#' . $r->id ),
				$r->inquiry_type ?? '',
				$r->department_name ?? '',
				$r->full_name ?? '',
				$r->phone ?? '',
				$r->subject ?? '',
				$r->message ?? '',
				$r->status ?? '',
				$r->admin_reply ?? '',
				$created_j,
			) ) );
		}
		fclose( $out );
		exit;
	}

	private static function generate_code( $prefix = 'OMD' ) {
		return $prefix . '-' . gmdate( 'ymd' ) . '-' . strtoupper( substr( md5( wp_rand() . microtime( true ) ), 0, 4 ) );
	}

	private static function normalize_digits( $str ) {
		$fa = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
		$ar = array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' );
		$en = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
		return str_replace( $ar, $en, str_replace( $fa, $en, (string) $str ) );
	}

	private static function normalize_iran_mobile( $raw ) {
		$d = preg_replace( '/[^0-9]/', '', self::normalize_digits( $raw ) );
		if ( preg_match( '/^98(9[0-9]{9})$/', $d, $m ) ) {
			return '0' . $m[1];
		}
		if ( preg_match( '/^(9[0-9]{9})$/', $d, $m ) ) {
			return '0' . $m[1];
		}
		if ( preg_match( '/^09[0-9]{9}$/', $d ) ) {
			return $d;
		}
		return '';
	}

	private static function is_valid_iran_national_id( $raw ) {
		$code = preg_replace( '/[^0-9]/', '', self::normalize_digits( $raw ) );
		if ( ! preg_match( '/^[0-9]{10}$/', $code ) ) {
			return false;
		}
		if ( preg_match( '/^(\d)\1{9}$/', $code ) ) {
			return false;
		}
		$sum = 0;
		for ( $i = 0; $i < 9; $i++ ) {
			$sum += (int) $code[ $i ] * ( 10 - $i );
		}
		$rem   = $sum % 11;
		$check = (int) $code[9];
		return ( $rem < 2 ) ? ( $check === $rem ) : ( $check === 11 - $rem );
	}

	private static function sync_inquiry_to_crm( $data ) {
		$settings = class_exists( 'Omid_Hospital_CMS' ) ? Omid_Hospital_CMS::get_hospital_settings() : array();
		if ( '1' !== (string) ( $settings['crm_sync_enabled'] ?? '0' ) ) {
			return array( 'synced' => false, 'reason' => 'disabled' );
		}
		$url = trim( (string) ( $settings['crm_feedback_api_url'] ?? '' ) );
		if ( '' === $url || ! preg_match( '#^https?://#i', $url ) ) {
			return array( 'synced' => false, 'reason' => 'no_url' );
		}
		$mobile = self::normalize_iran_mobile( $data['phone'] ?? '' );
		if ( '' === $mobile ) {
			return array( 'synced' => false, 'reason' => 'invalid_mobile' );
		}
		$nid = preg_replace( '/[^0-9]/', '', self::normalize_digits( $data['national_code'] ?? '' ) );
		if ( '' !== $nid && ! self::is_valid_iran_national_id( $nid ) ) {
			$nid = '';
		}
		$type_fa = ( ( $data['inquiry_type'] ?? '' ) === 'complaint' ) ? 'شکایت بیمار (وب‌سایت امید)' : 'صدای بیمار / نظرسنجی (وب‌سایت امید)';
		$payload = array(
			'source'       => 'public',
			'ward'         => ! empty( $data['department_name'] ) ? $data['department_name'] : 'امور مراجعین و صدای بیمار',
			'patientInfo'  => array(
				'name'       => $data['full_name'],
				'mobile'     => $mobile,
				'nationalId' => $nid,
				'gender'     => 'Male',
			),
			'clinicalInfo' => array(
				'reason'     => ! empty( $data['subject'] ) ? $data['subject'] : $type_fa,
				'doctor'     => 'واحد رسیدگی به شکایات (وب‌سایت امید)',
				'hasSurgery' => false,
			),
			'answers'      => array(
				'omid_web_tracking' => (string) ( $data['tracking_code'] ?? '' ),
				'omid_web_type'     => (string) ( $data['inquiry_type'] ?? 'feedback' ),
				'omid_web_message'  => (string) ( $data['message'] ?? '' ),
			),
		);
		$resp = wp_remote_post(
			$url,
			array(
				'timeout' => 6,
				'headers' => array( 'Content-Type' => 'application/json; charset=utf-8' ),
				'body'    => wp_json_encode( $payload, JSON_UNESCAPED_UNICODE ),
			)
		);
		if ( is_wp_error( $resp ) ) {
			return array( 'synced' => false, 'reason' => $resp->get_error_message() );
		}
		$code = (int) wp_remote_retrieve_response_code( $resp );
		$body = json_decode( (string) wp_remote_retrieve_body( $resp ), true );
		if ( $code >= 200 && $code < 300 && is_array( $body ) && ! empty( $body['trackingId'] ) ) {
			return array(
				'synced'          => true,
				'crm_tracking_id' => (string) $body['trackingId'],
				'crm_id'          => (string) ( $body['id'] ?? '' ),
			);
		}
		return array(
			'synced' => false,
			'reason' => is_array( $body ) && ! empty( $body['error'] ) ? (string) $body['error'] : ( 'HTTP ' . $code ),
		);
	}

	private static function is_valid_booking_date( $raw ) {
		if ( class_exists( 'Omid_Jalali' ) ) {
			$parsed = Omid_Jalali::parse_date_input( $raw, true, 120 );
			if ( ! $parsed['ok'] ) {
				return array( 'ok' => false, 'message' => $parsed['message'] );
			}
			return array(
				'ok'         => true,
				'normalized' => $parsed['jalali'],
				'label_fa'   => $parsed['label_fa'],
				'iso'        => $parsed['iso'],
			);
		}
		$d = trim( self::normalize_digits( $raw ) );
		if ( '' === $d ) {
			return array( 'ok' => false, 'message' => 'انتخاب تاریخ مراجعه الزامی است.' );
		}
		return array( 'ok' => true, 'normalized' => $d, 'label_fa' => $d, 'iso' => $d );
	}

	private static function get_allowed_insurances() {
		return array(
			'تامین اجتماعی',
			'تأمین اجتماعی',
			'بیمه سلامت',
			'بیمه سلامت ایرانیان',
			'نیروهای مسلح',
			'بیمه ایران',
			'بیمه آسیا',
			'بیمه دانا',
			'بیمه البرز',
			'بیمه سامان',
			'بیمه دی',
			'بیمه معلم',
			'بیمه رازی',
			'بیمه سینا',
			'بیمه پاسارگاد',
			'بیمه کوثر',
			'بانک‌ها و شرکت نفت',
			'بیمه تکمیلی (سایر)',
			'بیمه تکمیلی',
			'آزاد',
		);
	}

	private static function get_allowed_time_slots() {
		return array(
			'شیفت صبح (۹ تا ۱۳)',
			'شیفت عصر (۱۵ تا ۲۰)',
			'اولین وقت خالی',
		);
	}

	public static function handle_ajax_booking() {
		check_ajax_referer( 'omid_frontend_nonce', 'nonce' );
		global $wpdb;

		$patient_name   = trim( sanitize_text_field( wp_unslash( $_POST['patient_name'] ?? '' ) ) );
		$national_code  = preg_replace( '/[^0-9]/', '', self::normalize_digits( sanitize_text_field( wp_unslash( $_POST['national_code'] ?? '' ) ) ) );
		$phone_raw      = trim( self::normalize_digits( sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ) ) );
		$department_id  = absint( $_POST['department_id'] ?? 0 );
		$doctor_id      = absint( $_POST['doctor_id'] ?? 0 );
		$preferred_date = trim( sanitize_text_field( wp_unslash( $_POST['preferred_date'] ?? '' ) ) );
		$time_slot      = trim( sanitize_text_field( wp_unslash( $_POST['time_slot'] ?? '' ) ) );
		$insurance      = trim( sanitize_text_field( wp_unslash( $_POST['insurance'] ?? '' ) ) );
		$notes          = sanitize_textarea_field( wp_unslash( $_POST['notes'] ?? '' ) );

		$field_errors = array();

		if ( mb_strlen( $patient_name ) < 2 ) {
			$field_errors['patient_name'] = 'وارد کردن نام و نام خانوادگی بیمار (حداقل ۲ حرف) الزامی است.';
		}

		// Strict 11-digit Iranian mobile starting with 09
		$phone_digits = preg_replace( '/[^0-9]/', '', $phone_raw );
		if ( ! preg_match( '/^09[0-9]{9}$/', $phone_digits ) ) {
			$field_errors['phone'] = 'شماره موبایل معتبر نیست. لطفاً شماره ۱۱ رقمی با شروع 09 (مانند 09121234567) وارد کنید.';
		}

		// National ID: required 10 digits with valid Iranian checksum
		if ( '' === $national_code || ! self::is_valid_iran_national_id( $national_code ) ) {
			$field_errors['national_code'] = 'کد ملی واردشده معتبر نیست (باید ۱۰ رقم و دارای رقم کنترلی صحیح باشد).';
		}

		// Department & Doctor existence & compatibility
		if ( 0 === $department_id && 0 === $doctor_id ) {
			$field_errors['department_id'] = 'لطفاً بخش یا پزشک مورد نظر خود را انتخاب کنید.';
		}
		if ( $department_id > 0 ) {
			$dept_post = get_post( $department_id );
			if ( ! $dept_post || 'omid_department' !== $dept_post->post_type || 'publish' !== $dept_post->post_status ) {
				$field_errors['department_id'] = 'بخش انتخاب‌شده در سامانه معتبر نیست.';
			}
		}
		if ( $doctor_id > 0 ) {
			$doc_post = get_post( $doctor_id );
			if ( ! $doc_post || 'omid_doctor' !== $doc_post->post_type || 'publish' !== $doc_post->post_status ) {
				$field_errors['doctor_id'] = 'پزشک انتخاب‌شده در سامانه معتبر نیست.';
			} elseif ( 'no' === get_post_meta( $doctor_id, '_omid_accepting', true ) ) {
				$field_errors['doctor_id'] = 'در حال حاضر نوبت‌دهی آنلاین برای این پزشک غیرفعال است.';
			} else {
				// Validate shift compatibility with doctor schedule if doctor strictly works only morning or only evening
				$doc_sched = (string) get_post_meta( $doctor_id, '_omid_schedule', true );
				$only_morn = ( false !== mb_strpos( $doc_sched, 'صبح' ) && false === mb_strpos( $doc_sched, 'عصر' ) );
				$only_eve  = ( false !== mb_strpos( $doc_sched, 'عصر' ) && false === mb_strpos( $doc_sched, 'صبح' ) );
				if ( $only_morn && false !== mb_strpos( $time_slot, 'عصر' ) ) {
					$field_errors['time_slot'] = 'این پزشک فقط در شیفت صبح حضور دارد؛ لطفاً شیفت صبح یا اولین وقت خالی را انتخاب کنید.';
				} elseif ( $only_eve && false !== mb_strpos( $time_slot, 'صبح' ) ) {
					$field_errors['time_slot'] = 'این پزشک فقط در شیفت عصر حضور دارد؛ لطفاً شیفت عصر یا اولین وقت خالی را انتخاب کنید.';
				}
			}
		}

		// Date validation (Jalali Shamsi or Gregorian via Omid_Jalali)
		$date_check    = self::is_valid_booking_date( $preferred_date );
		$date_label_fa = $preferred_date;
		if ( ! $date_check['ok'] ) {
			$field_errors['preferred_date'] = $date_check['message'];
		} else {
			$preferred_date = $date_check['normalized'];
			$date_label_fa  = ! empty( $date_check['label_fa'] ) ? $date_check['label_fa'] : $preferred_date;
		}

		// Shift validation
		if ( '' === $time_slot ) {
			$time_slot = 'اولین وقت خالی';
		} elseif ( ! in_array( $time_slot, self::get_allowed_time_slots(), true ) ) {
			$field_errors['time_slot'] = 'شیفت انتخاب‌شده معتبر نیست.';
		}

		// Insurance validation (empty defaults cleanly to آزاد since the field is optional)
		if ( '' === $insurance ) {
			$insurance = 'آزاد';
		} elseif ( ! in_array( $insurance, self::get_allowed_insurances(), true ) ) {
			$field_errors['insurance'] = 'بیمه انتخاب‌شده در فهرست بیمه‌های طرف قرارداد بیمارستان امید نیست.';
		}

		if ( ! empty( $field_errors ) ) {
			$first_err = reset( $field_errors );
			wp_send_json_error( array(
				'message'      => $first_err,
				'field_errors' => $field_errors,
			) );
		}

		// Real-time shift capacity check
		if ( class_exists( 'Omid_Admin_Suite' ) ) {
			$avail = Omid_Admin_Suite::get_slot_availability( $department_id, $doctor_id, $preferred_date, $time_slot );
			if ( ! $avail['available'] ) {
				wp_send_json_error( array(
					'message'      => 'ظرفیت این شیفت در تاریخ انتخاب‌شده تکمیل است. لطفاً شیفت یا تاریخ دیگری انتخاب کنید.',
					'field_errors' => array( 'time_slot' => 'ظرفیت این شیفت تکمیل است.' ),
					'availability' => $avail,
				) );
			}
		}

		$phone         = $phone_digits;
		$tracking_code = self::generate_code( 'OMD' );
		$table         = $wpdb->prefix . 'omid_appointments';

		$inserted = $wpdb->insert(
			$table,
			array(
				'tracking_code'  => $tracking_code,
				'patient_name'   => $patient_name,
				'national_code'  => $national_code,
				'phone'          => $phone,
				'department_id'  => $department_id,
				'doctor_id'      => $doctor_id,
				'preferred_date' => $preferred_date,
				'time_slot'      => $time_slot,
				'insurance'      => $insurance,
				'notes'          => $notes,
				'status'         => 'pending',
				'created_at'     => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		if ( ! $inserted ) {
			wp_send_json_error( array( 'message' => 'خطا در ثبت نوبت در پایگاه داده. لطفاً دوباره تلاش کنید.' ) );
		}

		$new_id = (int) $wpdb->insert_id;
		do_action(
			'omid_appointment_booked',
			$new_id,
			array(
				'tracking_code'  => $tracking_code,
				'patient_name'   => $patient_name,
				'phone'          => $phone,
				'department_id'  => $department_id,
				'doctor_id'      => $doctor_id,
				'preferred_date' => $preferred_date,
				'time_slot'      => $time_slot,
				'insurance'      => $insurance,
			)
		);

		$updated_avail = class_exists( 'Omid_Admin_Suite' )
			? Omid_Admin_Suite::get_slot_availability( $department_id, $doctor_id, $preferred_date, $time_slot )
			: null;

		wp_send_json_success( array(
			'tracking_code'     => $tracking_code,
			'id'                => $new_id,
			'patient_name'      => $patient_name,
			'phone'             => $phone,
			'department'        => $department_id ? get_the_title( $department_id ) : 'پذیرش کلینیک عمومی',
			'doctor'            => $doctor_id ? get_the_title( $doctor_id ) : 'اولین متخصص در دسترس',
			'preferred_date'    => $preferred_date,
			'preferred_date_fa' => $date_label_fa,
			'time_slot'         => $time_slot,
			'insurance'         => $insurance,
			'status_label'      => 'ثبت اولیه — در انتظار تایید پذیرش',
			'availability'      => $updated_avail,
			'created_at'        => current_time( 'Y-m-d H:i' ),
			'created_at_jalali' => class_exists( 'Omid_Jalali' ) ? Omid_Jalali::today_jalali( true ) : current_time( 'Y-m-d' ),
			'message'           => 'درخواست نوبت شما برای تاریخ ' . $date_label_fa . ' با موفقیت ثبت شد. کد پیگیری شما: ' . $tracking_code . ' — واحد پذیرش بیمارستان امید جهت تایید نهایی با شما تماس می‌گیرد.',
		) );
	}

	public static function handle_ajax_tracking() {
		check_ajax_referer( 'omid_frontend_nonce', 'nonce' );
		global $wpdb;

		$code  = strtoupper( trim( self::normalize_digits( sanitize_text_field( wp_unslash( $_POST['tracking_code'] ?? '' ) ) ) ) );
		$phone = trim( self::normalize_digits( sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ) ) );

		if ( '' === $code ) {
			wp_send_json_error( array( 'message' => 'برای حفظ محرمانگی بیمار، وارد کردن کد پیگیری الزامی است.' ) );
		}

		$table = $wpdb->prefix . 'omid_appointments';
		if ( '' !== $phone ) {
			$phone_digits = self::normalize_iran_mobile( $phone ) ?: preg_replace( '/[^0-9]/', '', $phone );
			$row          = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE tracking_code = %s AND phone = %s ORDER BY id DESC LIMIT 1", $code, $phone_digits ) );
		} else {
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE tracking_code = %s ORDER BY id DESC LIMIT 1", $code ) );
		}

		if ( ! $row ) {
			wp_send_json_error( array( 'message' => 'نوبتی با این مشخصات یافت نشد. لطفاً کد پیگیری یا شماره موبایل را بررسی کنید.' ) );
		}

		$status_map = array(
			'pending'   => 'در انتظار تایید پذیرش',
			'confirmed' => 'تایید شده — آماده مراجعه',
			'completed' => 'ویزیت انجام شده',
			'cancelled' => 'لغو شده',
		);

		$pref_j  = ( $row->preferred_date && class_exists( 'Omid_Jalali' ) ) ? Omid_Jalali::format_from_gregorian( $row->preferred_date, false, false ) : ( $row->preferred_date ?: 'هماهنگی تلفنی' );
		$pref_fa = ( $row->preferred_date && class_exists( 'Omid_Jalali' ) ) ? Omid_Jalali::format_from_gregorian( $row->preferred_date, true, true ) : ( $row->preferred_date ?: 'هماهنگی تلفنی' );

		wp_send_json_success( array(
			'tracking_code'     => $row->tracking_code ?: ( '#' . $row->id ),
			'patient_name'      => $row->patient_name,
			'department'        => $row->department_id ? get_the_title( $row->department_id ) : 'پذیرش کلینیک عمومی',
			'doctor'            => $row->doctor_id ? get_the_title( $row->doctor_id ) : 'اولین متخصص در دسترس',
			'preferred_date'    => $pref_j,
			'preferred_date_fa' => $pref_fa,
			'time_slot'         => $row->time_slot ?: 'نوبت عادی',
			'insurance'         => $row->insurance ?: 'آزاد',
			'status'            => $row->status,
			'status_label'      => $status_map[ $row->status ] ?? $row->status,
			'admin_note'        => $row->admin_note ?: '',
			'created_at'        => $row->created_at,
		) );
	}

	public static function handle_ajax_inquiry() {
		check_ajax_referer( 'omid_frontend_nonce', 'nonce' );
		global $wpdb;

		$type          = sanitize_text_field( wp_unslash( $_POST['inquiry_type'] ?? 'feedback' ) );
		$full_name     = sanitize_text_field( wp_unslash( $_POST['full_name'] ?? '' ) );
		$phone         = self::normalize_digits( sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ) );
		$national_code = self::normalize_digits( sanitize_text_field( wp_unslash( $_POST['national_code'] ?? '' ) ) );
		$dept          = sanitize_text_field( wp_unslash( $_POST['department_name'] ?? '' ) );
		$subject       = sanitize_text_field( wp_unslash( $_POST['subject'] ?? '' ) );
		$message       = sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) );
		$ui_lang       = strtolower( sanitize_text_field( wp_unslash( $_POST['ui_lang'] ?? 'fa' ) ) );

		// Optional IPD enrichment fields
		$country      = sanitize_text_field( wp_unslash( $_POST['country'] ?? '' ) );
		$pref_lang    = sanitize_text_field( wp_unslash( $_POST['preferred_lang'] ?? '' ) );
		$travel_date  = sanitize_text_field( wp_unslash( $_POST['travel_date'] ?? '' ) );
		$ipd_services = ( isset( $_POST['ipd_services'] ) && is_array( $_POST['ipd_services'] ) )
			? array_map( 'sanitize_text_field', wp_unslash( $_POST['ipd_services'] ) )
			: array();

		if ( ! in_array( $type, array( 'feedback', 'complaint', 'ipd', 'cooperation', 'contact', 'newsletter' ), true ) ) {
			$type = 'feedback';
		}

		if ( mb_strlen( $full_name ) < 2 || '' === $phone || mb_strlen( $message ) < 3 ) {
			$err_msg = 'وارد کردن نام و نام خانوادگی، شماره تماس و متن پیام (حداقل ۳ کاراکتر) الزامی است.';
			if ( 'en' === $ui_lang ) {
				$err_msg = 'Please enter your full name, phone/WhatsApp number, and medical inquiry details.';
			} elseif ( 'ar' === $ui_lang ) {
				$err_msg = 'يرجى إدخال الاسم الكامل ورقم واتساب وتفاصيل الحالة الطبية.';
			}
			wp_send_json_error( array( 'message' => $err_msg ) );
		}

		// Server-side enforcement for online satisfaction survey (Scope C3: no empty / auto-5-star submissions)
		if ( 'feedback' === $type && 'نظرسنجی آنلاین' === $phone ) {
			$r_keys = array( 'rating_reception', 'rating_doctor', 'rating_nursing', 'rating_facility' );
			$has_explicit_ratings = false;
			foreach ( $r_keys as $rk ) {
				if ( isset( $_POST[ $rk ] ) ) {
					$has_explicit_ratings = true;
					$rv = absint( wp_unslash( $_POST[ $rk ] ) );
					if ( $rv < 1 || $rv > 5 ) {
						wp_send_json_error( array( 'message' => 'لطفاً به تمام ۴ معیار نظرسنجی از ۱ تا ۵ ستاره امتیاز دهید.' ) );
					}
				}
			}
			if ( ! $has_explicit_ratings && false === mb_strpos( $message, 'امتیاز' ) ) {
				wp_send_json_error( array( 'message' => 'ثبت نظرسنجی بدون انتخاب امتیاز ستاره‌ای امکان‌پذیر نیست.' ) );
			}
		}

		// Validate phone for non-survey submissions
		if ( 'نظرسنجی آنلاین' !== $phone ) {
			$norm_mob = self::normalize_iran_mobile( $phone );
			$clean_ph = preg_replace( '/[^0-9+]/', '', $phone );
			if ( '' === $norm_mob && ! preg_match( '/^\+?[0-9]{8,15}$/', $clean_ph ) ) {
				$ph_err = 'شماره تماس واردشده معتبر نیست. لطفاً شماره موبایل ۱۱ رقمی (مانند 09121234567) یا شماره بین‌المللی معتبر وارد کنید.';
				if ( 'en' === $ui_lang ) {
					$ph_err = 'Please enter a valid phone or WhatsApp number (including country code).';
				} elseif ( 'ar' === $ui_lang ) {
					$ph_err = 'يرجى إدخال رقم هاتف أو واتساب صحيح مع رمز الدولة.';
				}
				wp_send_json_error( array(
					'message'      => $ph_err,
					'field_errors' => array( 'phone' => $ph_err ),
				) );
			}
			$phone = $norm_mob ?: $clean_ph;
		}
		if ( '' !== trim( $national_code ) && ! self::is_valid_iran_national_id( $national_code ) ) {
			$nid_err = 'کد ملی واردشده معتبر نیست (باید ۱۰ رقم معتبر باشد).';
			wp_send_json_error( array(
				'message'      => $nid_err,
				'field_errors' => array( 'national_code' => $nid_err ),
			) );
		}

		if ( '' !== $country || '' !== $pref_lang || '' !== $travel_date || ! empty( $ipd_services ) ) {
			$meta_parts = array();
			if ( '' !== $country ) {
				$meta_parts[] = 'Country: ' . $country;
				if ( '' === $dept ) {
					$dept = 'IPD — ' . $country;
				}
			}
			if ( '' !== $pref_lang ) {
				$meta_parts[] = 'Preferred Language: ' . $pref_lang;
			}
			if ( '' !== $travel_date ) {
				$meta_parts[] = 'Travel Date: ' . $travel_date;
			}
			if ( ! empty( $ipd_services ) ) {
				$meta_parts[] = 'Requested Support: ' . implode( ', ', $ipd_services );
			}
			$message = '[' . implode( ' | ', $meta_parts ) . "]\n" . $message;
		}

		$code  = self::generate_code( 'MSG' );
		$table = $wpdb->prefix . 'omid_inquiries';
		$ok    = $wpdb->insert(
			$table,
			array(
				'tracking_code'   => $code,
				'inquiry_type'    => $type,
				'full_name'       => $full_name,
				'phone'           => $phone,
				'department_name' => $dept,
				'subject'         => $subject,
				'message'         => $message,
				'status'          => 'new',
				'created_at'      => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		if ( ! $ok ) {
			$db_err = 'خطا در ثبت پیام. لطفاً مجدداً تلاش کنید.';
			if ( 'en' === $ui_lang ) {
				$db_err = 'Could not save your inquiry. Please try again.';
			} elseif ( 'ar' === $ui_lang ) {
				$db_err = 'تعذر حفظ الطلب. يرجى المحاولة مرة أخرى.';
			}
			wp_send_json_error( array( 'message' => $db_err ) );
		}

		$insert_id = (int) $wpdb->insert_id;
		$crm_res   = array( 'synced' => false );
		if ( in_array( $type, array( 'complaint', 'feedback' ), true ) && 'نظرسنجی آنلاین' !== $phone ) {
			$crm_res = self::sync_inquiry_to_crm(
				array(
					'tracking_code'   => $code,
					'inquiry_type'    => $type,
					'full_name'       => $full_name,
					'phone'           => $phone,
					'national_code'   => $national_code,
					'department_name' => $dept,
					'subject'         => $subject,
					'message'         => $message,
				)
			);
			if ( ! empty( $crm_res['synced'] ) && ! empty( $crm_res['crm_tracking_id'] ) ) {
				$wpdb->update(
					$table,
					array( 'admin_reply' => 'ثبت‌شده در سامانه CRM بیمارستان — شماره پیگیری CRM: #' . $crm_res['crm_tracking_id'] ),
					array( 'id' => $insert_id ),
					array( '%s' ),
					array( '%d' )
				);
			}
		}

		$ok_msg = 'پیام شما با کد رهگیری ' . $code . ' در واحد رسیدگی به امور مراجعین / IPD ثبت شد.';
		if ( ! empty( $crm_res['synced'] ) && ! empty( $crm_res['crm_tracking_id'] ) ) {
			$ok_msg .= ' (همگام‌سازی خودکار با CRM انجام شد — کد CRM: #' . $crm_res['crm_tracking_id'] . ')';
		}
		if ( 'en' === $ui_lang ) {
			$ok_msg = 'Your International Patient request has been registered! Reference Code: ' . $code . ' — Our IPD coordinator will contact you via WhatsApp within 24 hours.';
		} elseif ( 'ar' === $ui_lang ) {
			$ok_msg = 'تم تسجيل طلبكم بنجاح في قسم المرضى الدوليين! رمز المتابعة: ' . $code . ' — سيتواصل معكم منسق IPD عبر واتساب خلال 24 ساعة.';
		}

		wp_send_json_success( array(
			'id'              => $insert_id,
			'tracking_code'   => $code,
			'crm_synced'      => ! empty( $crm_res['synced'] ),
			'crm_tracking_id' => $crm_res['crm_tracking_id'] ?? '',
			'crm_id'          => $crm_res['crm_id'] ?? '',
			'message'         => $ok_msg,
		) );
	}

	public static function handle_ajax_track_inquiry() {
		check_ajax_referer( 'omid_frontend_nonce', 'nonce' );
		global $wpdb;

		$code  = strtoupper( trim( sanitize_text_field( wp_unslash( $_POST['tracking_code'] ?? '' ) ) ) );
		$phone = self::normalize_digits( trim( sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ) ) );

		if ( '' === $code || '' === $phone ) {
			wp_send_json_error( array( 'message' => 'برای حفظ محرمانگی، وارد کردن هم‌زمان کد رهگیری (مانند MSG-...) و شماره تماس ثبت‌شده الزامی است.' ) );
		}

		$norm_mob = self::normalize_iran_mobile( $phone );
		$clean_ph = preg_replace( '/[^0-9+]/', '', $phone );
		$table    = $wpdb->prefix . 'omid_inquiries';
		$row      = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE tracking_code = %s AND (phone = %s OR phone = %s OR phone = %s) ORDER BY id DESC LIMIT 1",
				$code,
				$phone,
				$norm_mob ?: $phone,
				$clean_ph ?: $phone
			)
		);

		if ( ! $row ) {
			wp_send_json_error( array( 'message' => 'پرونده‌ای با این کد رهگیری و شماره تماس یافت نشد. لطفاً اطلاعات را بررسی کنید.' ) );
		}

		$status_map = array(
			'new'      => 'ثبت‌شده — در صف بررسی واحد امور مراجعین',
			'reviewed' => 'در حال پیگیری تخصصی',
			'resolved' => 'رسیدگی و پاسخ‌دهی شده',
		);
		$type_map   = array(
			'feedback'    => 'پیشنهاد / صدای بیمار',
			'complaint'   => 'شکایت و رسیدگی',
			'ipd'         => 'بیماران بین‌الملل (IPD)',
			'cooperation' => 'همکاری سازمانی',
			'contact'     => 'تماس با بیمارستان',
			'newsletter'  => 'خبرنامه سلامت',
		);

		wp_send_json_success( array(
			'tracking_code'   => $row->tracking_code,
			'type_label'      => $type_map[ $row->inquiry_type ] ?? $row->inquiry_type,
			'full_name'       => $row->full_name,
			'department_name' => $row->department_name ?: 'امور مراجعین',
			'subject'         => $row->subject ?: '—',
			'status'          => $row->status,
			'status_label'    => $status_map[ $row->status ] ?? $row->status,
			'admin_reply'     => $row->admin_reply ?: '',
			'created_at'      => $row->created_at,
		) );
	}

	public static function handle_ajax_lab_pacs() {
		check_ajax_referer( 'omid_frontend_nonce', 'nonce' );

		$portal_type   = sanitize_key( wp_unslash( $_POST['portal_type'] ?? 'lab' ) );
		$receipt_code  = strtoupper( trim( self::normalize_digits( sanitize_text_field( wp_unslash( $_POST['receipt_code'] ?? '' ) ) ) ) );
		$national_code = preg_replace( '/[^0-9]/', '', self::normalize_digits( sanitize_text_field( wp_unslash( $_POST['national_code'] ?? '' ) ) ) );

		if ( ! in_array( $portal_type, array( 'lab', 'pacs' ), true ) ) {
			$portal_type = 'lab';
		}
		if ( strlen( $receipt_code ) < 4 ) {
			wp_send_json_error( array( 'message' => 'لطفاً شماره قبض پذیرش یا کد رهگیری معتبر (حداقل ۴ کاراکتر) را وارد کنید.' ) );
		}
		if ( ! self::is_valid_iran_national_id( $national_code ) ) {
			wp_send_json_error( array( 'message' => 'کد ملی واردشده معتبر نیست. برای حفظ محرمانگی جواب آزمایش و تصاویر PACS، کد ملی ۱۰ رقمی صحیح الزامی است.' ) );
		}

		$settings   = class_exists( 'Omid_Hospital_CMS' ) ? Omid_Hospital_CMS::get_hospital_settings() : array();
		$target_url = ( 'pacs' === $portal_type ) ? trim( (string) ( $settings['pacs_portal_url'] ?? '' ) ) : trim( (string) ( $settings['lab_portal_url'] ?? '' ) );
		$has_portal = ( '' !== $target_url && '#' !== $target_url[0] && preg_match( '#^https?://#i', $target_url ) );
		$label      = ( 'pacs' === $portal_type ) ? 'تصویربرداری پزشکی (PACS)' : 'آزمایشگاه پاتوبیولوژی (LIS)';
		$ext        = ( 'pacs' === $portal_type ) ? '۱۵۰' : '۱۲۵';
		$masked_nid = substr( $national_code, 0, 3 ) . '****' . substr( $national_code, -3 );

		if ( $has_portal ) {
			wp_send_json_success( array(
				'portal_type'  => $portal_type,
				'has_external' => true,
				'redirect_url' => esc_url_raw( $target_url ),
				'message'      => 'احراز هویت اولیه انجام شد (کد ملی ' . $masked_nid . ' · قبض ' . $receipt_code . '). برای مشاهده امن نتایج ' . $label . ' از دکمه ورود به سامانه استفاده کنید.',
			) );
		}

		wp_send_json_success( array(
			'portal_type'  => $portal_type,
			'has_external' => false,
			'redirect_url' => '',
			'message'      => 'اطلاعات هویتی معتبر است (کد ملی ' . $masked_nid . ' · قبض ' . $receipt_code . '). نتایج ' . $label . ' به‌صورت عمومی نمایش داده نمی‌شود؛ اتصال درگاه مستقیم LIS/PACS از پنل مدیریت آماده فعال‌سازی است و هم‌اکنون می‌توانید از طریق پذیرش (' . ( $settings['appointment_phone'] ?? '021-44480185' ) . ' داخلی ' . $ext . ') کد دسترسی مستقیم خود را دریافت کنید.',
		) );
	}

	public static function handle_ajax_newsletter() {
		check_ajax_referer( 'omid_frontend_nonce', 'nonce' );
		global $wpdb;

		$contact = trim( self::normalize_digits( sanitize_text_field( wp_unslash( $_POST['contact'] ?? '' ) ) ) );
		if ( '' === $contact ) {
			wp_send_json_error( array( 'message' => 'لطفاً آدرس ایمیل یا شماره موبایل معتبر خود را وارد کنید.' ) );
		}

		$is_email = (bool) is_email( $contact );
		$mob      = self::normalize_iran_mobile( $contact );
		if ( ! $is_email && '' === $mob ) {
			wp_send_json_error( array( 'message' => 'فرمت ایمیل یا شماره موبایل (۱۱ رقم با شروع 09) صحیح نیست.' ) );
		}
		$clean_contact = $is_email ? strtolower( sanitize_email( $contact ) ) : $mob;

		$table  = $wpdb->prefix . 'omid_inquiries';
		$exists = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT tracking_code FROM {$table} WHERE inquiry_type = 'newsletter' AND phone = %s LIMIT 1",
				$clean_contact
			)
		);
		if ( $exists ) {
			wp_send_json_error( array( 'message' => 'این ایمیل یا شماره موبایل پیش‌تر در خبرنامه سلامت بیمارستان امید ثبت شده است.' ) );
		}

		$code = self::generate_code( 'NWS' );
		$ok   = $wpdb->insert(
			$table,
			array(
				'tracking_code'   => $code,
				'inquiry_type'    => 'newsletter',
				'full_name'       => 'عضو خبرنامه سلامت',
				'phone'           => $clean_contact,
				'department_name' => 'روابط عمومی و آموزش سلامت',
				'subject'         => 'عضویت در خبرنامه سلامت امید',
				'message'         => 'درخواست عضویت در خبرنامه و اطلاعیه‌های سلامت بیمارستان امید: ' . $clean_contact,
				'status'          => 'resolved',
				'created_at'      => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		if ( ! $ok ) {
			wp_send_json_error( array( 'message' => 'خطا در ثبت عضویت خبرنامه. لطفاً مجدداً تلاش کنید.' ) );
		}

		wp_send_json_success( array(
			'id'            => (int) $wpdb->insert_id,
			'tracking_code' => $code,
			'message'       => 'عضویت شما در خبرنامه سلامت بیمارستان امید با موفقیت ثبت شد. کد اشتراک: ' . $code,
		) );
	}

	public static function handle_admin_update() {
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'omid_manage_appointments' ) ) {
			wp_die( 'دسترسی غیرمجاز' );
		}
		check_admin_referer( 'omid_appt_action' );
		global $wpdb;

		$table      = $wpdb->prefix . 'omid_appointments';
		$id         = absint( $_POST['appt_id'] ?? 0 );
		$status     = sanitize_text_field( wp_unslash( $_POST['status'] ?? 'pending' ) );
		$admin_note = sanitize_text_field( wp_unslash( $_POST['admin_note'] ?? '' ) );

		if ( $id > 0 && in_array( $status, array( 'pending', 'confirmed', 'completed', 'cancelled' ), true ) ) {
			$wpdb->update(
				$table,
				array(
					'status'     => $status,
					'admin_note' => $admin_note,
				),
				array( 'id' => $id ),
				array( '%s', '%s' ),
				array( '%d' )
			);
			$updated_row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
			do_action( 'omid_appointment_status_changed', $id, $status, $updated_row );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=omid-appointments&updated=1' ) );
		exit;
	}

	public static function handle_admin_inquiry_update() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی غیرمجاز' );
		}
		check_admin_referer( 'omid_inquiry_action' );
		global $wpdb;

		$table  = $wpdb->prefix . 'omid_inquiries';
		$id     = absint( $_POST['inquiry_id'] ?? 0 );
		$status = sanitize_text_field( wp_unslash( $_POST['status'] ?? 'reviewed' ) );
		$reply  = sanitize_textarea_field( wp_unslash( $_POST['admin_reply'] ?? '' ) );

		if ( $id > 0 && in_array( $status, array( 'new', 'reviewed', 'resolved' ), true ) ) {
			$wpdb->update(
				$table,
				array(
					'status'      => $status,
					'admin_reply' => $reply,
				),
				array( 'id' => $id ),
				array( '%s', '%s' ),
				array( '%d' )
			);
		}
		wp_safe_redirect( admin_url( 'admin.php?page=omid-inquiries&updated=1' ) );
		exit;
	}

	public static function render_admin_page() {
		global $wpdb;
		$table         = $wpdb->prefix . 'omid_appointments';
		$filter_status = sanitize_text_field( wp_unslash( $_GET['status'] ?? '' ) );

		if ( in_array( $filter_status, array( 'pending', 'confirmed', 'completed', 'cancelled' ), true ) ) {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE status = %s ORDER BY id DESC LIMIT 150", $filter_status ) );
		} else {
			$rows = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id DESC LIMIT 150" );
		}

		$status_labels = array(
			'pending'   => array( 'در انتظار تایید', 'omid-badge-amber' ),
			'confirmed' => array( 'تایید شده', 'omid-badge-blue' ),
			'completed' => array( 'انجام شده', 'omid-badge-green' ),
			'cancelled' => array( 'لغو شده', 'omid-badge-red' ),
		);
		?>
		<div class="omid-admin-wrap">
			<div class="omid-hero-banner">
				<div>
					<h1>📅 مدیریت نوبت‌های آنلاین بیماران</h1>
					<p>تایید نوبت، ثبت یادداشت پذیرش (قابل مشاهده توسط بیمار با کد پیگیری) و فیلتر وضعیت‌ها</p>
				</div>
				<div style="display:flex;gap:8px;flex-wrap:wrap;">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-appointments' ) ); ?>" class="omid-btn omid-btn-glass">همه</a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-appointments&status=pending' ) ); ?>" class="omid-btn omid-btn-glass">در انتظار</a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-appointments&status=confirmed' ) ); ?>" class="omid-btn omid-btn-glass">تایید شده</a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-appointments&status=completed' ) ); ?>" class="omid-btn omid-btn-glass">انجام شده</a>
					<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=omid_export_appointments_csv' ), 'omid_export_csv_nonce' ) ); ?>" class="omid-btn omid-btn-gold">خروجی اکسل (CSV)</a>
				</div>
			</div>

			<?php if ( ! empty( $_GET['updated'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p>وضعیت نوبت و یادداشت پذیرش ذخیره شد.</p></div>
			<?php endif; ?>

			<div class="omid-card">
				<?php if ( empty( $rows ) ) : ?>
					<p style="color:#64748b;margin:0;">درخواستی در این وضعیت ثبت نشده است.</p>
				<?php else : ?>
					<table class="omid-table">
						<thead>
							<tr>
								<th>کد پیگیری</th>
								<th>بیمار / کدملی</th>
								<th>تماس</th>
								<th>بخش و پزشک</th>
								<th>زمان درخواستی</th>
								<th>بیمه</th>
								<th>وضعیت و یادداشت پذیرش</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $rows as $r ) :
								$dept_title = $r->department_id ? get_the_title( $r->department_id ) : '—';
								$doc_title  = $r->doctor_id ? get_the_title( $r->doctor_id ) : 'اولین پزشک';
								$st         = $status_labels[ $r->status ] ?? array( $r->status, 'omid-badge-amber' );
								?>
								<tr>
									<td dir="ltr" style="text-align:right;"><code><?php echo esc_html( $r->tracking_code ?: ( '#' . $r->id ) ); ?></code></td>
									<td><strong><?php echo esc_html( $r->patient_name ); ?></strong><br><small style="color:#64748b;"><?php echo esc_html( $r->national_code ?: '—' ); ?></small></td>
									<td dir="ltr" style="text-align:right;"><?php echo esc_html( $r->phone ); ?></td>
									<td><?php echo esc_html( $dept_title ); ?><br><small style="color:#0b6e75;"><?php echo esc_html( $doc_title ); ?></small></td>
									<td><?php echo esc_html( $r->preferred_date ?: '—' ); ?><br><small style="color:#64748b;"><?php echo esc_html( $r->time_slot ?: '' ); ?></small></td>
									<td><?php echo esc_html( $r->insurance ?: 'آزاد' ); ?></td>
									<td>
										<div style="margin-bottom:6px;"><span class="omid-badge <?php echo esc_attr( $st[1] ); ?>"><?php echo esc_html( $st[0] ); ?></span></div>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
											<?php wp_nonce_field( 'omid_appt_action' ); ?>
											<input type="hidden" name="action" value="omid_update_appointment" />
											<input type="hidden" name="appt_id" value="<?php echo esc_attr( $r->id ); ?>" />
											<select name="status" style="padding:5px 8px;border:1px solid #cbd5e1;border-radius:8px;">
												<option value="pending" <?php selected( $r->status, 'pending' ); ?>>در انتظار</option>
												<option value="confirmed" <?php selected( $r->status, 'confirmed' ); ?>>تایید</option>
												<option value="completed" <?php selected( $r->status, 'completed' ); ?>>انجام شده</option>
												<option value="cancelled" <?php selected( $r->status, 'cancelled' ); ?>>لغو</option>
											</select>
											<input type="text" name="admin_note" value="<?php echo esc_attr( $r->admin_note ); ?>" placeholder="یادداشت برای بیمار (ساعت دقیق...)" style="min-width:160px;padding:5px 8px;border:1px solid #cbd5e1;border-radius:8px;" />
											<button type="submit" class="omid-btn omid-btn-primary" style="padding:5px 10px;font-size:12px;">ذخیره</button>
										</form>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	public static function render_inquiries_page() {
		global $wpdb;
		$table = $wpdb->prefix . 'omid_inquiries';
		$rows  = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id DESC LIMIT 100" );

		$type_labels = array(
			'feedback'    => array( 'پیشنهاد / قدردانی', 'omid-badge-green' ),
			'complaint'   => array( 'شکایت / حقوق بیمار', 'omid-badge-red' ),
			'ipd'         => array( 'بیماران بین‌الملل (IPD)', 'omid-badge-blue' ),
			'cooperation' => array( 'همکاری / سایر', 'omid-badge-amber' ),
			'contact'     => array( 'فرم تماس با بیمارستان', 'omid-badge-blue' ),
			'newsletter'  => array( 'عضویت خبرنامه سلامت', 'omid-badge-green' ),
		);
		?>
		<div class="omid-admin-wrap">
			<div class="omid-hero-banner">
				<div>
					<h1>💬 صندوق صدای بیمار، رسیدگی به شکایات و پذیرش بین‌الملل (IPD)</h1>
					<p>مدیریت پیام‌های ارسالی مراجعین و هماهنگی واحد حقوق گیرنده خدمت (سنجه PR اعتباربخشی)</p>
				</div>
				<div style="display:flex;gap:8px;flex-wrap:wrap;">
					<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=omid_export_inquiries_csv' ), 'omid_export_csv_nonce' ) ); ?>" class="omid-btn omid-btn-gold">خروجی اکسل (CSV)</a>
				</div>
			</div>

			<?php if ( ! empty( $_GET['updated'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p>وضعیت پیام به‌روزرسانی شد.</p></div>
			<?php endif; ?>

			<div class="omid-card">
				<?php if ( empty( $rows ) ) : ?>
					<p style="color:#64748b;margin:0;">هنوز پیامی از بخش صدای بیمار یا IPD ثبت نشده است.</p>
				<?php else : ?>
					<table class="omid-table">
						<thead>
							<tr>
								<th>کد رهگیری</th>
								<th>نوع پیام</th>
								<th>فرستنده و تماس</th>
								<th>موضوع و متن پیام</th>
								<th>رسیدگی و وضعیت</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $rows as $r ) :
								$tl = $type_labels[ $r->inquiry_type ] ?? array( $r->inquiry_type, 'omid-badge-blue' );
								?>
								<tr>
									<td dir="ltr" style="text-align:right;"><code><?php echo esc_html( $r->tracking_code ); ?></code><br><small style="color:#64748b;"><?php echo esc_html( $r->created_at ); ?></small></td>
									<td><span class="omid-badge <?php echo esc_attr( $tl[1] ); ?>"><?php echo esc_html( $tl[0] ); ?></span></td>
									<td><strong><?php echo esc_html( $r->full_name ); ?></strong><br><span dir="ltr"><?php echo esc_html( $r->phone ); ?></span></td>
									<td style="max-width:340px;">
										<?php if ( $r->subject ) : ?><strong><?php echo esc_html( $r->subject ); ?></strong><br><?php endif; ?>
										<div style="font-size:12.5px;color:#334155;margin-top:4px;"><?php echo esc_html( $r->message ); ?></div>
									</td>
									<td>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;flex-direction:column;gap:6px;">
											<?php wp_nonce_field( 'omid_inquiry_action' ); ?>
											<input type="hidden" name="action" value="omid_update_inquiry" />
											<input type="hidden" name="inquiry_id" value="<?php echo esc_attr( $r->id ); ?>" />
											<select name="status" style="padding:5px 8px;border:1px solid #cbd5e1;border-radius:8px;">
												<option value="new" <?php selected( $r->status, 'new' ); ?>>جدید</option>
												<option value="reviewed" <?php selected( $r->status, 'reviewed' ); ?>>در حال پیگیری</option>
												<option value="resolved" <?php selected( $r->status, 'resolved' ); ?>>پاسخ داده شده / مختومه</option>
											</select>
											<input type="text" name="admin_reply" value="<?php echo esc_attr( $r->admin_reply ); ?>" placeholder="خلاصه اقدام انجام‌شده..." style="padding:5px 8px;border:1px solid #cbd5e1;border-radius:8px;" />
											<button type="submit" class="omid-btn omid-btn-primary" style="padding:5px 10px;font-size:12px;">ثبت وضعیت</button>
										</form>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}
