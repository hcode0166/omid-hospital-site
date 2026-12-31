<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'OMID_THEME_VERSION', '15.0.3' );

// Elementor frontend JS throws "elementorFrontendConfig is not defined" when it is
// enqueued on pages with no Elementor content (e.g. the custom front page), because
// Elementor only prints its config when builder content was rendered. Drop those
// scripts on such pages; Elementor-built pages are untouched.
add_action( 'wp_footer', function () {
	if ( is_admin() || ! class_exists( '\\Elementor\\Plugin' ) ) {
		return;
	}
	$frontend = \Elementor\Plugin::$instance->frontend ?? null;
	if ( $frontend && method_exists( $frontend, 'has_elementor_in_page' ) && ! $frontend->has_elementor_in_page() ) {
		wp_dequeue_script( 'elementor-frontend' );
		wp_dequeue_script( 'elementor-frontend-modules' );
		wp_dequeue_script( 'elementor-webpack-runtime' );
	}
}, 5 );

// Security, Head Hygiene & NPROC-Friendly PHP/WP Throttling
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'wp_shortlink_wp_head' );
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
add_filter( 'xmlrpc_enabled', '__return_false' );

// Throttle WordPress Heartbeat (60s in admin, disabled on public frontend) to reduce PHP worker churn
add_filter( 'heartbeat_settings', function ( $settings ) {
	$settings['interval'] = 60;
	return $settings;
} );
add_action( 'init', function () {
	if ( ! is_admin() ) {
		wp_deregister_script( 'heartbeat' );
	}
}, 1 );

// Lightweight browser/proxy caching for anonymous GET pages (never for logged-in users or POST/AJAX)
add_action( 'send_headers', function () {
	if ( ! is_admin() && ! is_user_logged_in() && 'GET' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && ! headers_sent() ) {
		header( 'Cache-Control: public, max-age=120, stale-while-revalidate=60' );
	}
} );

// Defer non-critical frontend theme scripts for better Core Web Vitals
function omid_defer_theme_scripts( $tag, $handle, $src ) {
	if ( is_admin() ) {
		return $tag;
	}
	$defer_handles = array(
		'omid-jalali-js',
		'omid-hospital-app',
		'omid-world-class-js',
		'omid-lovable-v8-js',
		'omid-nocturne-v9-js',
		'omid-site-i18n',
		'omid-ipd-app',
		'omid-virtual-experiences-js',
	);
	if ( in_array( $handle, $defer_handles, true ) && false === strpos( $tag, ' defer' ) ) {
		return str_replace( ' src=', ' defer src=', $tag );
	}
	return $tag;
}
add_filter( 'script_loader_tag', 'omid_defer_theme_scripts', 10, 3 );

require_once get_template_directory() . '/inc/icons.php';
require_once get_template_directory() . '/inc/organs.php';
require_once get_template_directory() . '/inc/visuals.php';
require_once get_template_directory() . '/inc/virtual-experiences.php';
require_once get_template_directory() . '/inc/dev-features.php';
// inc/spatial.php is the older duplicate of virtual-experiences.php (same
// shortcode functions); loading both fatals. Kept on disk for reference.

function omid_hospital_theme_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	register_nav_menus( array(
		'primary' => 'منوی اصلی بیمارستان امید',
		'footer'  => 'منوی فوتر بیمارستان امید',
	) );
}
add_action( 'after_setup_theme', 'omid_hospital_theme_setup' );

function omid_is_ipd_request() {
	if ( is_page( 'ipd' ) || is_page_template( 'page-ipd.php' ) ) {
		return true;
	}
	if ( get_query_var( 'omid_ipd' ) === '1' ) {
		return true;
	}
	return false;
}

function omid_register_ipd_route() {
	add_rewrite_rule( '^ipd/?$', 'index.php?omid_ipd=1', 'top' );
}
add_action( 'init', 'omid_register_ipd_route' );

function omid_register_ipd_query_vars( $vars ) {
	$vars[] = 'omid_ipd';
	return $vars;
}
add_filter( 'query_vars', 'omid_register_ipd_query_vars' );

function omid_ipd_template_include( $template ) {
	if ( omid_is_ipd_request() ) {
		$ipd_tpl = get_template_directory() . '/page-ipd.php';
		if ( file_exists( $ipd_tpl ) ) {
			status_header( 200 );
			return $ipd_tpl;
		}
	}
	return $template;
}
add_filter( 'template_include', 'omid_ipd_template_include', 99 );

function omid_hospital_enqueue_assets() {
	wp_enqueue_style(
		'omid-fonts-v6',
		get_template_directory_uri() . '/assets/css/fonts.css',
		array(),
		OMID_THEME_VERSION
	);

	wp_enqueue_style(
		'omid-hospital-style',
		get_stylesheet_uri(),
		array( 'omid-fonts-v6' ),
		OMID_THEME_VERSION
	);

	if ( omid_is_ipd_request() ) {
		wp_enqueue_style(
			'omid-ipd-style',
			get_template_directory_uri() . '/assets/css/ipd.css',
			array( 'omid-hospital-style' ),
			OMID_THEME_VERSION
		);

		wp_enqueue_style(
			'omid-flagship-v6-ipd',
			get_template_directory_uri() . '/assets/css/flagship-v6.css',
			array( 'omid-ipd-style' ),
			OMID_THEME_VERSION
		);

		wp_enqueue_style(
			'omid-lovable-v8-ipd',
			get_template_directory_uri() . '/assets/css/lovable-v8.css',
			array( 'omid-flagship-v6-ipd' ),
			OMID_THEME_VERSION
		);

		wp_enqueue_style(
			'omid-v13-clinical-ipd',
			get_template_directory_uri() . '/assets/css/omid-v13-clinical.css',
			array( 'omid-lovable-v8-ipd' ),
			OMID_THEME_VERSION
		);

		wp_enqueue_style(
			'omid-v13-anatomy-ipd',
			get_template_directory_uri() . '/assets/css/omid-v13-anatomy.css',
			array( 'omid-v13-clinical-ipd' ),
			OMID_THEME_VERSION
		);

		wp_enqueue_style(
			'omid-v14-flagship-ipd',
			get_template_directory_uri() . '/assets/css/omid-v14-flagship.css',
			array( 'omid-v13-anatomy-ipd' ),
			OMID_THEME_VERSION
		);

		wp_enqueue_script(
			'omid-ipd-app',
			get_template_directory_uri() . '/assets/js/ipd.js',
			array(),
			OMID_THEME_VERSION,
			true
		);

		wp_localize_script( 'omid-ipd-app', 'OMID_APP', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'omid_frontend_nonce' ),
			'homeUrl' => home_url( '/' ),
		) );
	} else {
		wp_enqueue_style(
			'omid-world-class-style',
			get_template_directory_uri() . '/assets/css/world-class.css',
			array( 'omid-hospital-style' ),
			OMID_THEME_VERSION
		);

		wp_enqueue_style(
			'omid-luxury-v5-style',
			get_template_directory_uri() . '/assets/css/luxury-v5.css',
			array( 'omid-world-class-style' ),
			OMID_THEME_VERSION
		);

		wp_enqueue_style(
			'omid-flagship-v6-style',
			get_template_directory_uri() . '/assets/css/flagship-v6.css',
			array( 'omid-luxury-v5-style' ),
			OMID_THEME_VERSION
		);

		wp_enqueue_style(
			'omid-lovable-v8-style',
			get_template_directory_uri() . '/assets/css/lovable-v8.css',
			array( 'omid-flagship-v6-style' ),
			OMID_THEME_VERSION
		);

		wp_enqueue_style(
			'omid-lovable-v10-style',
			get_template_directory_uri() . '/assets/css/lovable-v10.css',
			array( 'omid-lovable-v8-style' ),
			OMID_THEME_VERSION
		);

		wp_enqueue_style(
			'omid-v13-clinical-style',
			get_template_directory_uri() . '/assets/css/omid-v13-clinical.css',
			array( 'omid-lovable-v10-style' ),
			OMID_THEME_VERSION
		);

		wp_enqueue_style(
			'omid-v13-anatomy-style',
			get_template_directory_uri() . '/assets/css/omid-v13-anatomy.css',
			array( 'omid-v13-clinical-style' ),
			OMID_THEME_VERSION
		);

		wp_enqueue_style(
			'omid-v14-flagship-style',
			get_template_directory_uri() . '/assets/css/omid-v14-flagship.css',
			array( 'omid-v13-anatomy-style' ),
			OMID_THEME_VERSION
		);

		wp_enqueue_script(
			'omid-jalali-js',
			get_template_directory_uri() . '/assets/js/omid-jalali.js',
			array(),
			OMID_THEME_VERSION,
			true
		);

		wp_enqueue_script(
			'omid-hospital-app',
			get_template_directory_uri() . '/assets/js/omid-app.js',
			array( 'omid-jalali-js' ),
			OMID_THEME_VERSION,
			true
		);

		wp_enqueue_script(
			'omid-world-class-js',
			get_template_directory_uri() . '/assets/js/world-class.js',
			array( 'omid-hospital-app' ),
			OMID_THEME_VERSION,
			true
		);

		wp_enqueue_script(
			'omid-lovable-v8-js',
			get_template_directory_uri() . '/assets/js/lovable-v8.js',
			array( 'omid-world-class-js' ),
			OMID_THEME_VERSION,
			true
		);

		wp_enqueue_script(
			'omid-nocturne-v9-js',
			get_template_directory_uri() . '/assets/js/nocturne-v9.js',
			array( 'omid-lovable-v8-js' ),
			OMID_THEME_VERSION,
			true
		);

		wp_enqueue_script(
			'omid-flagship-v14-js',
			get_template_directory_uri() . '/assets/js/omid-flagship-v14.js',
			array(),
			OMID_THEME_VERSION,
			true
		);

		$h_settings = omid_get_settings();
		wp_localize_script( 'omid-hospital-app', 'OMID_APP', array(
			'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
			'nonce'        => wp_create_nonce( 'omid_frontend_nonce' ),
			'homeUrl'      => home_url( '/' ),
			'hospitalName' => $h_settings['hospital_name'],
			'address'      => $h_settings['address'],
			'phone'        => $h_settings['appointment_phone'],
			'emergency'    => $h_settings['emergency_phone'],
			'tariffs'      => class_exists( 'Omid_Tariffs' ) ? Omid_Tariffs::get_tariffs() : array(),
		) );
	}
}
add_action( 'wp_enqueue_scripts', 'omid_hospital_enqueue_assets' );

function omid_get_settings() {
	if ( class_exists( 'Omid_Hospital_CMS' ) ) {
		return Omid_Hospital_CMS::get_hospital_settings();
	}
	return array(
		'hospital_name'       => 'بیمارستان تخصصی و فوق تخصصی امید',
		'short_name'          => 'بیمارستان امید',
		'tagline'             => 'مرکز تخصصی و فوق‌تخصصی درمان، جراحی و مراقبت‌های ویژه',
		'emergency_phone'     => '021-88001155',
		'appointment_phone'   => '021-88002200',
		'ipd_phone'           => '+98-21-88003300',
		'whatsapp_phone'      => '989120000000',
		'email'               => 'info@omidhospital.ir',
		'address'             => 'تهران، بلوار سلامت، میدان امید، پلاک ۱',
		'visiting_hours'      => 'همه‌روزه ساعت ۱۵:۰۰ تا ۱۷:۰۰',
		'clinic_hours'        => 'شنبه تا پنجشنبه، ۸:۰۰ الی ۲۰:۰۰',
		'beds_count'          => '240',
		'icu_beds_count'      => '42',
		'doctors_count'       => '85',
		'departments_count'   => '18',
		'annual_surgeries'    => '12,500',
		'satisfaction_rate'   => '96.4',
		'accreditation_grade' => 'درجه یک عالی',
		'accreditation_year'  => '۱۴۰۵',
		'lab_portal_url'      => '#patient-portal',
		'pacs_portal_url'     => '#patient-portal',
		'map_url'             => 'https://maps.google.com/?q=Tehran',
		'custom_logo_url'     => '',
		'hero_image_url'      => '',
		'insurances'          => 'تامین اجتماعی، بیمه سلامت، نیروهای مسلح، بیمه ایران، بیمه آسیا، بیمه دانا، بیمه سامان',
	);
}

function omid_clean_archive_title( $title ) {
	if ( is_post_type_archive() ) {
		return post_type_archive_title( '', false );
	}
	if ( is_tax() || is_category() || is_tag() ) {
		return single_term_title( '', false );
	}
	return $title;
}
add_filter( 'get_the_archive_title', 'omid_clean_archive_title' );

function omid_normalize_doctor_specialty( $dept_name, $degree = '' ) {
	$raw = trim( (string) $dept_name );
	if ( '' === $raw ) {
		$raw = trim( (string) $degree );
	}
	$norm = str_replace( array( 'ي', 'ك', '‌' ), array( 'ی', 'ک', ' ' ), $raw );
	$norm = preg_replace( '/\s+/u', ' ', trim( $norm ) );

	if ( '' === $norm ) {
		return 'پزشک متخصص';
	}

	$map = array(
		'زنان'            => 'زنان و زایمان',
		'اطفال'           => 'اطفال و NICU',
		'nicu'            => 'اطفال و NICU',
		'نوزاد'           => 'اطفال و NICU',
		'بیهوشی'          => 'بیهوشی و مراقبت‌های ویژه',
		'icu'             => 'بیهوشی و مراقبت‌های ویژه',
		'مراقبت'          => 'بیهوشی و مراقبت‌های ویژه',
		'قلب'             => 'قلب و عروق',
		'جراحی عمومی'     => 'جراحی عمومی',
		'لاپاراسکوپی'     => 'جراحی عمومی',
		'کولورکتال'       => 'جراحی عمومی',
		'رئیس بخش ipd'    => 'جراحی عمومی',
		'ارتوپد'          => 'ارتوپدی',
		'مغز و اعصاب'     => 'مغز و اعصاب',
		'نورولوژی'        => 'مغز و اعصاب',
		'ستون فقرات'      => 'مغز و اعصاب',
		'پستان'           => 'جراحی پستان',
		'توراکس'          => 'جراحی قفسه سینه',
		'قفسه سینه'       => 'جراحی قفسه سینه',
		'گوش'             => 'گوش، حلق و بینی (ENT)',
		'ent'             => 'گوش، حلق و بینی (ENT)',
		'ارولوژی'         => 'ارولوژی و کلیه',
		'اورولوژی'        => 'ارولوژی و کلیه',
		'کلیه'            => 'ارولوژی و کلیه',
		'نفرولوژی'        => 'ارولوژی و کلیه',
		'چشم'             => 'چشم‌پزشکی',
		'غدد'             => 'غدد و متابولیسم',
		'ریه'             => 'ریه و تنفس',
		'گوارش'           => 'داخلی و گوارش',
		'داخلی'           => 'داخلی و گوارش',
		'رادیولوژی'       => 'رادیولوژی و تصویربرداری',
		'تصویربرداری'     => 'رادیولوژی و تصویربرداری',
		'فیزیوتراپی'      => 'فیزیوتراپی و توانبخشی',
		'طب فیزیکی'       => 'فیزیوتراپی و توانبخشی',
		'پاتولوژی'        => 'پاتولوژی و آزمایشگاه',
		'آزمایشگاه'       => 'پاتولوژی و آزمایشگاه',
		'عفونی'           => 'عفونی',
		'اورژانس'         => 'طب اورژانس',
		'داروخانه'        => 'داروخانه و داروسازی',
		'داروساز'         => 'داروخانه و داروسازی',
		'روان'            => 'روان‌پزشکی و روان‌شناسی',
		'تغذیه'           => 'تغذیه',
		'شنوایی'          => 'شنوایی‌سنجی',
		'ادیومتری'        => 'شنوایی‌سنجی',
		'آنکولوژی'        => 'آنکولوژی',
		'ژنتیک'           => 'ژنتیک',
		'دندان'           => 'دندانپزشکی',
		'عمومی'           => 'پزشک عمومی',
	);

	$low = mb_strtolower( $norm, 'UTF-8' );
	foreach ( $map as $needle => $label ) {
		if ( false !== mb_strpos( $low, $needle, 0, 'UTF-8' ) ) {
			return $label;
		}
	}

	return $raw;
}

function omid_parse_doctor_weekly_schedule( $schedule_str ) {
	$s = trim( (string) $schedule_str );
	$week_order = array(
		'sat' => 'شنبه',
		'sun' => 'یکشنبه',
		'mon' => 'دوشنبه',
		'tue' => 'سه‌شنبه',
		'wed' => 'چهارشنبه',
		'thu' => 'پنج‌شنبه',
	);
	$keys = array_keys( $week_order );
	$active_days = array();

	if ( '' === $s || false !== mb_strpos( $s, 'شبانه‌روزی' ) || false !== mb_strpos( $s, 'همه‌روزه' ) || false !== mb_strpos( $s, 'شنبه تا پنج' ) ) {
		$active_days = $keys;
	} elseif ( false !== mb_strpos( $s, 'شنبه تا چهارشنبه' ) ) {
		$active_days = array( 'sat', 'sun', 'mon', 'tue', 'wed' );
	} elseif ( false !== mb_strpos( $s, 'شنبه تا سه‌شنبه' ) || false !== mb_strpos( $s, 'شنبه تا سه شنبه' ) ) {
		$active_days = array( 'sat', 'sun', 'mon', 'tue' );
	} else {
		if ( preg_match( '/(^|[\s،,ـ\-])شنبه/u', $s ) ) $active_days[] = 'sat';
		if ( false !== mb_strpos( $s, 'یکشنبه' ) || false !== mb_strpos( $s, 'یک‌شنبه' ) ) $active_days[] = 'sun';
		if ( false !== mb_strpos( $s, 'دوشنبه' ) ) $active_days[] = 'mon';
		if ( false !== mb_strpos( $s, 'سه‌شنبه' ) || false !== mb_strpos( $s, 'سه شنبه' ) ) $active_days[] = 'tue';
		if ( false !== mb_strpos( $s, 'چهارشنبه' ) ) $active_days[] = 'wed';
		if ( false !== mb_strpos( $s, 'پنج‌شنبه' ) || false !== mb_strpos( $s, 'پنجشنبه' ) ) $active_days[] = 'thu';
		if ( empty( $active_days ) ) {
			$active_days = $keys;
		}
	}

	$shift_key = 'morning evening';
	$shift_lbl = 'صبح و عصر';
	if ( false !== mb_strpos( $s, 'شبانه‌روزی' ) ) {
		$shift_lbl = 'شبانه‌روزی (۲۴/۷)';
	} elseif ( false !== mb_strpos( $s, 'صبح' ) && false === mb_strpos( $s, 'عصر' ) ) {
		$shift_key = 'morning';
		$shift_lbl = 'شیفت صبح';
	} elseif ( false !== mb_strpos( $s, 'عصر' ) && false === mb_strpos( $s, 'صبح' ) ) {
		$shift_key = 'evening';
		$shift_lbl = 'شیفت عصر';
	}

	$hours_lbl = '';
	if ( preg_match( '/\(([^)]+)\)/u', $s, $m ) ) {
		$hours_lbl = trim( $m[1] );
	}

	$rows = array();
	foreach ( $week_order as $dk => $dlabel ) {
		$is_on = in_array( $dk, $active_days, true );
		$rows[] = array(
			'key'    => $dk,
			'label'  => $dlabel,
			'active' => $is_on,
			'shift'  => $is_on ? $shift_lbl : 'عدم حضور کلینیک',
			'hours'  => $is_on ? $hours_lbl : '—',
		);
	}

	return array(
		'days'       => $active_days,
		'shift_key'  => $shift_key,
		'shift_lbl'  => $shift_lbl,
		'hours_lbl'  => $hours_lbl,
		'rows'       => $rows,
	);
}

function omid_get_doctors_by_specialty_label( $target_label, $limit = 12, $exclude_id = 0 ) {
	$target_norm = omid_normalize_doctor_specialty( $target_label );
	$all_docs    = get_posts( array(
		'post_type'      => 'omid_doctor',
		'posts_per_page' => -1,
		'post_status'    => 'publish',
		'orderby'        => 'menu_order date',
		'order'          => 'ASC',
	) );
	$matched = array();
	foreach ( $all_docs as $d ) {
		if ( $exclude_id > 0 && (int) $d->ID === (int) $exclude_id ) {
			continue;
		}
		if ( 'no' === get_post_meta( $d->ID, '_omid_accepting', true ) ) {
			continue;
		}
		$d_dept = get_post_meta( $d->ID, '_omid_dept_name', true );
		$d_deg  = get_post_meta( $d->ID, '_omid_degree', true );
		$d_norm = omid_normalize_doctor_specialty( $d_dept, $d_deg );
		if ( $d_norm === $target_norm ) {
			$matched[] = $d;
			if ( count( $matched ) >= $limit ) {
				break;
			}
		}
	}
	return array(
		'specialty' => $target_norm,
		'doctors'   => $matched,
	);
}

function omid_archive_posts_per_page( $query ) {
	if ( ! is_admin() && $query->is_main_query() ) {
		if ( is_post_type_archive( 'omid_doctor' ) || is_tax( 'omid_specialty' ) ) {
			$query->set( 'posts_per_page', -1 );
			$query->set( 'orderby', 'menu_order date' );
			$query->set( 'order', 'ASC' );
		} elseif ( is_post_type_archive( array( 'omid_department', 'omid_accreditation', 'omid_service' ) ) ) {
			$query->set( 'posts_per_page', 36 );
			$query->set( 'orderby', 'menu_order date' );
			$query->set( 'order', 'ASC' );
		}
	}
}
add_action( 'pre_get_posts', 'omid_archive_posts_per_page' );

function omid_output_seo_meta_tags() {
	if ( is_admin() ) {
		return;
	}
	$s         = omid_get_settings();
	$site_name = $s['hospital_name'] ?? 'بیمارستان تخصصی و فوق تخصصی امید';
	$docs_fa = strtr( (string) ( $s['doctors_count'] ?? '۲۰۳' ), array( '0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹' ) );
	$default_desc = 'بیمارستان تخصصی و فوق تخصصی امید در غرب تهران (جنت‌آباد مرکزی)؛ با ' . $docs_fa . ' پزشک متخصص، ۲۵ بخش و کلینیک فعال، اورژانس ۲۴ ساعته، نوبت‌دهی آنلاین، جواب‌دهی آزمایشگاه و PACS، بخش رویال VIP و بیماران بین‌الملل (IPD).';
	$og_image  = content_url( '/uploads/omid-real/hospital-exterior.jpg' );
	$canonical = home_url( '/' );
	$og_type   = 'website';
	$title     = wp_get_document_title();
	$desc      = $default_desc;

	if ( is_singular() ) {
		$post_id   = get_queried_object_id();
		$canonical = get_permalink( $post_id );
		$og_type   = is_singular( 'post' ) ? 'article' : 'website';
		$excerpt   = wp_strip_all_tags( get_the_excerpt( $post_id ) );
		if ( '' !== trim( $excerpt ) ) {
			$desc = mb_substr( preg_replace( '/\s+/u', ' ', trim( $excerpt ) ), 0, 165, 'UTF-8' );
		}
		if ( function_exists( 'omid_get_real_post_photo' ) ) {
			$p_img = omid_get_real_post_photo( $post_id, 'large' );
			if ( '' !== $p_img ) {
				$og_image = $p_img;
			}
		}
	} elseif ( is_post_type_archive() ) {
		$pt = get_query_var( 'post_type' );
		if ( is_array( $pt ) ) {
			$pt = reset( $pt );
		}
		$link = get_post_type_archive_link( (string) $pt );
		if ( $link ) {
			$canonical = $link;
		}
		$desc = sprintf( '%s — %s', wp_strip_all_tags( post_type_archive_title( '', false ) ), $site_name );
	}

	echo "\n<!-- Omid Hospital Technical SEO & Social Meta -->\n";
	echo '<meta name="description" content="' . esc_attr( $desc ) . '" />' . "\n";
	echo '<link rel="canonical" href="' . esc_url( $canonical ) . '" />' . "\n";
	echo '<meta property="og:locale" content="fa_IR" />' . "\n";
	echo '<meta property="og:type" content="' . esc_attr( $og_type ) . '" />' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '" />' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $desc ) . '" />' . "\n";
	echo '<meta property="og:url" content="' . esc_url( $canonical ) . '" />' . "\n";
	echo '<meta property="og:site_name" content="' . esc_attr( $site_name ) . '" />' . "\n";
	echo '<meta property="og:image" content="' . esc_url( $og_image ) . '" />' . "\n";
	echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '" />' . "\n";
	echo '<meta name="twitter:description" content="' . esc_attr( $desc ) . '" />' . "\n";
	echo '<meta name="twitter:image" content="' . esc_url( $og_image ) . '" />' . "\n";
}
add_action( 'wp_head', 'omid_output_seo_meta_tags', 5 );

function omid_output_hospital_schema_jsonld() {
	if ( is_admin() ) {
		return;
	}
	$s        = omid_get_settings();
	$logo_url = function_exists( 'omid_get_logo_url' ) ? omid_get_logo_url() : content_url( '/uploads/omid-github/logo-no-bg@2x.png' );
	$hero_img = content_url( '/uploads/omid-real/hospital-exterior.jpg' );
	$graph    = array();

	$graph[] = array(
		'@type'            => 'Hospital',
		'@id'              => home_url( '/#hospital' ),
		'name'             => $s['hospital_name'] ?? 'بیمارستان تخصصی و فوق تخصصی امید',
		'alternateName'    => 'Omid Specialized and Sub-Specialized Hospital',
		'url'              => home_url( '/' ),
		'logo'             => $logo_url,
		'image'            => $hero_img,
		'telephone'        => $s['emergency_phone'] ?? '021-44426690',
		'email'            => $s['email'] ?? 'info@omid.hospital',
		'address'          => array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => $s['address'] ?? 'تهران، جنت‌آباد مرکزی، خیابان شاهین شمالی، خیابان بهار',
			'addressLocality' => 'تهران',
			'addressCountry'  => 'IR',
			'postalCode'      => '1476919451',
		),
		'geo'              => array(
			'@type'     => 'GeoCoordinates',
			'latitude'  => 35.765315,
			'longitude' => 51.316083,
		),
		'openingHours'     => 'Mo-Su 00:00-23:59',
		'isAcceptingNewPatients' => true,
		'medicalSpecialty' => array(
			'Emergency',
			'Cardiovascular',
			'Obstetrics',
			'Gynecologic',
			'Pediatric',
			'Orthopedic',
			'Neurologic',
			'Oncologic',
			'Urologic',
			'Ophthalmologic',
			'Otolaryngologic',
			'Surgical',
		),
	);

	if ( is_front_page() ) {
		$faqs = get_posts( array(
			'post_type'      => 'omid_faq',
			'posts_per_page' => 12,
			'post_status'    => 'publish',
			'orderby'        => 'menu_order date',
			'order'          => 'ASC',
		) );
		if ( ! empty( $faqs ) ) {
			$faq_entities = array();
			foreach ( $faqs as $fq ) {
				$faq_entities[] = array(
					'@type'          => 'Question',
					'name'           => wp_strip_all_tags( $fq->post_title ),
					'acceptedAnswer' => array(
						'@type' => 'Answer',
						'text'  => trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $fq->post_content ) ) ),
					),
				);
			}
			$graph[] = array(
				'@type'      => 'FAQPage',
				'@id'        => home_url( '/#faq' ),
				'mainEntity' => $faq_entities,
			);
		}
	} elseif ( is_singular( 'omid_doctor' ) ) {
		$doc_id   = get_queried_object_id();
		$doc_spec = omid_normalize_doctor_specialty(
			get_post_meta( $doc_id, '_omid_dept_name', true ),
			get_post_meta( $doc_id, '_omid_degree', true )
		);
		$graph[]  = array(
			'@type'            => 'Physician',
			'name'             => get_the_title( $doc_id ),
			'url'              => get_permalink( $doc_id ),
			'medicalSpecialty' => $doc_spec,
			'worksFor'         => array( '@id' => home_url( '/#hospital' ) ),
		);
	}

	if ( ! is_front_page() ) {
		$crumbs = array(
			array(
				'@type'    => 'ListItem',
				'position' => 1,
				'name'     => 'خانه',
				'item'     => home_url( '/' ),
			),
			array(
				'@type'    => 'ListItem',
				'position' => 2,
				'name'     => wp_strip_all_tags( is_singular() ? get_the_title() : wp_get_document_title() ),
				'item'     => is_singular() ? get_permalink() : home_url( add_query_arg( array() ) ),
			),
		);
		$graph[] = array(
			'@type'           => 'BreadcrumbList',
			'itemListElement' => $crumbs,
		);
	}

	$payload = array(
		'@context' => 'https://schema.org',
		'@graph'   => $graph,
	);
	echo "\n" . '<script type="application/ld+json">' . wp_json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
}
add_action( 'wp_head', 'omid_output_hospital_schema_jsonld', 20 );

// Scope C7: Add loading="lazy" and decoding="async" to content images (prevents gallery burst throttling)
function omid_optimize_content_images( $content ) {
	if ( is_admin() || empty( $content ) || false === stripos( $content, '<img' ) ) {
		return $content;
	}
	return preg_replace_callback(
		'/<img\b[^>]*>/i',
		function ( $m ) {
			$tag = $m[0];
			if ( false === stripos( $tag, 'loading=' ) ) {
				$tag = preg_replace( '/<img\b/i', '<img loading="lazy"', $tag, 1 );
			}
			if ( false === stripos( $tag, 'decoding=' ) ) {
				$tag = preg_replace( '/<img\b/i', '<img decoding="async"', $tag, 1 );
			}
			return $tag;
		},
		$content
	);
}
add_filter( 'the_content', 'omid_optimize_content_images', 20 );

/**
 * Format a WordPress post date in Jalali (Shamsi) calendar everywhere in the theme.
 */
function omid_jalali_post_date( $post_id = null ) {
	// get_the_date() is filtered to Jalali by the Persian plugin; use raw post_date.
	$post = get_post( $post_id );
	$ymd  = $post ? substr( (string) $post->post_date, 0, 10 ) : '';
	if ( ! $ymd ) {
		return '';
	}
	if ( class_exists( 'Omid_Clinic' ) ) {
		return Omid_Clinic::jdate( $ymd );
	}
	if ( class_exists( 'Omid_Jalali' ) ) {
		return Omid_Jalali::format_from_gregorian( $ymd, false, true );
	}
	return $ymd;
}
