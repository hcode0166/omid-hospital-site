<?php
/**
 * Plugin Name: Omid Hospital CMS & Accreditation Platform
 * Description: سامانه جامع مدیریت بیمارستان تخصصی و فوق تخصصی امید، پلتفرم اعتباربخشی بیمارستانی، نوبت‌دهی و پیگیری آنلاین، میز مراجعین، صدای بیمار (IPD) و همگام‌سازی خودکار پرایوت با گیت‌هاب.
 * Version: 5.0.0
 * Author: Omid Hospital Dev Team
 * Text Domain: omid-hospital-cms
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'OMID_CMS_VERSION', '5.1.0' );
define( 'OMID_CMS_DIR', plugin_dir_path( __FILE__ ) );
define( 'OMID_CMS_URL', plugin_dir_url( __FILE__ ) );

require_once OMID_CMS_DIR . 'includes/class-omid-jalali.php';
require_once OMID_CMS_DIR . 'includes/class-omid-cpt.php';
require_once OMID_CMS_DIR . 'includes/class-omid-accreditation-admin.php';
require_once OMID_CMS_DIR . 'includes/class-omid-appointments.php';
require_once OMID_CMS_DIR . 'includes/class-omid-tariffs.php';
require_once OMID_CMS_DIR . 'includes/class-omid-settings.php';
require_once OMID_CMS_DIR . 'includes/class-omid-portal-manager.php';
require_once OMID_CMS_DIR . 'includes/class-omid-admin-suite.php';
require_once OMID_CMS_DIR . 'includes/class-omid-github-sync.php';
require_once OMID_CMS_DIR . 'includes/class-omid-github-media-scanner.php';
require_once OMID_CMS_DIR . 'includes/class-omid-site-importer.php';
require_once OMID_CMS_DIR . 'includes/class-omid-seed.php';

class Omid_Hospital_CMS {

	public static function init() {
		Omid_CPT::init();
		Omid_Accreditation_Admin::init();
		Omid_Appointments::init();
		Omid_Settings::init();
		Omid_Portal_Manager::init();
		Omid_Admin_Suite::init();
		Omid_GitHub_Sync::init();
		Omid_GitHub_Media_Scanner::init();
		Omid_Site_Importer::init();
		Omid_Seed::init();

		add_action( 'admin_menu', array( __CLASS__, 'register_admin_menus' ), 9 );
		add_action( 'admin_bar_menu', array( __CLASS__, 'add_admin_bar_shortcuts' ), 80 );
		add_action( 'admin_head', array( __CLASS__, 'admin_rtl_styles' ) );
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'register_wp_dashboard_widget' ) );
		add_action( 'init', array( __CLASS__, 'maybe_flush_rewrites' ), 99 );
	}

	public static function maybe_flush_rewrites() {
		if ( get_option( 'omid_cms_rewrites_flushed' ) !== OMID_CMS_VERSION ) {
			flush_rewrite_rules( false );
			update_option( 'omid_cms_rewrites_flushed', OMID_CMS_VERSION );
		}
	}

	public static function get_hospital_settings() {
		$defaults = array(
			'hospital_name'       => 'بیمارستان تخصصی و فوق تخصصی امید',
			'short_name'          => 'بیمارستان امید',
			'tagline'             => 'مرکز تخصصی، فوق‌تخصصی و گردشگری سلامت در غرب تهران',
			'hero_title'          => 'بیمارستان تخصصی امید',
			'hero_accent'         => 'درمان دقیق، آرامشِ واقعی',
			'hero_subtitle'       => 'با همکاری ۱۹۷ پزشک متخصص و فوق‌تخصص، ۲۵ بخش و کلینیک فعال، اورژانس شبانه‌روزی، بخش رویال (VIP) و واحد بیماران بین‌الملل در جنت‌آباد مرکزی تهران.',
			'emergency_phone'     => '021-44426690',
			'appointment_phone'   => '021-44480185',
			'clinic_phone'        => '021-44491904',
			'ipd_phone'           => '021-44426690',
			'whatsapp_phone'      => '989120000000',
			'fax_number'          => '021-44492187',
			'recruitment_phone'   => '021-45839710',
			'email'               => 'info@omid.hospital',
			'address'             => 'تهران، جنت‌آباد مرکزی، خیابان شاهین شمالی، خیابان کبیری طامه، خیابان بهار',
			'postal_code'         => '1476919451',
			'visiting_hours'      => 'همه‌روزه ساعت ۱۵:۰۰ تا ۱۷:۰۰',
			'clinic_hours'        => 'شنبه تا پنجشنبه، ۸:۰۰ الی ۲۰:۰۰',
			'beds_count'          => '115',
			'icu_beds_count'      => '24',
			'doctors_count'       => '197',
			'departments_count'   => '25',
			'annual_surgeries'    => '12,500',
			'satisfaction_rate'   => '96.4',
			'accreditation_grade' => 'درجه یک عالی',
			'accreditation_year'  => '۱۴۰۵',
			'lab_portal_url'      => '#patient-portal',
			'pacs_portal_url'     => '#patient-portal',
			'crm_feedback_api_url'=> '',
			'crm_sync_enabled'    => '0',
			'map_url'             => 'https://maps.app.goo.gl/CPXZLBDfWECzEXa69',
			'balad_url'           => 'https://balad.ir/p/2ZleUxrwWwggKY',
			'neshan_url'          => 'https://neshan.org/maps/@35.765315,51.316083,21z,0p/places/eba9d2f904d271bcbc164c128379ae38',
			'google_maps_url'     => 'https://maps.app.goo.gl/CPXZLBDfWECzEXa69',
			'custom_logo_url'     => content_url( '/uploads/omid-github/logo-no-bg@2x.png' ),
			'hero_image_url'      => content_url( '/uploads/omid-real/hospital-exterior.jpg' ),
			'showcase_lobby_url'  => content_url( '/uploads/omid-real/lobby-6.jpg' ),
			'showcase_royal_url'  => content_url( '/uploads/omid-real/royal-13.jpg' ),
			'showcase_nicu_url'   => content_url( '/uploads/omid-real/dept-nicu.jpg' ),
			'source_site_url'     => 'https://omid.hospital',
			'insurances'          => 'تامین اجتماعی، بیمه سلامت ایرانیان، نیروهای مسلح، بیمه ایران، بیمه آسیا، بیمه دانا، بیمه سامان، بیمه البرز، بیمه پاسارگاد، بیمه کوثر، بانک ملی، بانک ملت، شرکت نفت',
			'show_bento'          => '1',
			'show_patient_hub'    => '1',
			'show_accreditation'  => '1',
			'show_gallery'        => '1',
		);
		$raw = get_option( 'omid_hospital_settings_json', '' );
		$settings = $defaults;
		if ( is_string( $raw ) && $raw !== '' ) {
			$decoded = json_decode( $raw, true );
			if ( is_array( $decoded ) ) {
				$settings = array_merge( $defaults, $decoded );
			}
		}
		// Doctor count always reflects the live published roster (was stale 197 vs 203).
		$live_doctors = (int) ( wp_count_posts( 'omid_doctor' )->publish ?? 0 );
		if ( $live_doctors > 0 ) {
			$settings['doctors_count'] = (string) $live_doctors;
			if ( ! empty( $settings['hero_subtitle'] ) ) {
				$fa = strtr( (string) $live_doctors, array( '0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹' ) );
				$settings['hero_subtitle'] = str_replace( array( '۱۹۷', '197' ), array( $fa, (string) $live_doctors ), $settings['hero_subtitle'] );
			}
		}
		return $settings;
	}

	public static function register_admin_menus() {
		add_menu_page(
			'داشبورد بیمارستان امید',
			'بیمارستان امید',
			'manage_options',
			'omid-hospital-dashboard',
			array( __CLASS__, 'render_dashboard_page' ),
			'dashicons-heart',
			3
		);

		add_submenu_page(
			'omid-hospital-dashboard',
			'داشبورد اجرایی بیمارستان',
			'داشبورد اجرایی',
			'manage_options',
			'omid-hospital-dashboard',
			array( __CLASS__, 'render_dashboard_page' )
		);

		add_submenu_page(
			'omid-hospital-dashboard',
			'مدیریت میز مراجعین، کلینیک‌ها و گالری',
			'میز مراجعین و گالری',
			'manage_options',
			'omid-portal-manager',
			array( 'Omid_Portal_Manager', 'render_admin_page' )
		);

		add_submenu_page(
			'omid-hospital-dashboard',
			'نوبت‌های آنلاین بیماران',
			'نوبت‌دهی آنلاین',
			'manage_options',
			'omid-appointments',
			array( 'Omid_Appointments', 'render_admin_page' )
		);

		add_submenu_page(
			'omid-hospital-dashboard',
			'صدای بیمار، شکایات و IPD',
			'پیام‌ها و صدای بیمار',
			'manage_options',
			'omid-inquiries',
			array( 'Omid_Appointments', 'render_inquiries_page' )
		);

		add_submenu_page(
			'omid-hospital-dashboard',
			'داشبورد ممیزی و اعتباربخشی',
			'داشبورد اعتباربخشی',
			'manage_options',
			'omid-accreditation-hub',
			array( 'Omid_Accreditation_Admin', 'render_admin_page' )
		);

		add_submenu_page(
			'omid-hospital-dashboard',
			'تنظیمات بیمارستان امید',
			'تنظیمات و هویت بصری',
			'manage_options',
			'omid-hospital-settings',
			array( 'Omid_Settings', 'render_admin_page' )
		);

		add_submenu_page(
			'omid-hospital-dashboard',
			'همگام‌سازی و گیت‌هاب پرایوت',
			'گیت‌هاب و بکاپ کد',
			'manage_options',
			'omid-github-sync',
			array( 'Omid_GitHub_Sync', 'render_admin_page' )
		);

		add_submenu_page(
			'omid-hospital-dashboard',
			'مهاجرت و دریافت محتوا از omid.hospital',
			'مهاجرت از omid.hospital',
			'manage_options',
			'omid-site-importer',
			array( 'Omid_Site_Importer', 'render_admin_page' )
		);
	}

	public static function add_admin_bar_shortcuts( $wp_admin_bar ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$wp_admin_bar->add_node( array(
			'id'    => 'omid-cms-hub',
			'title' => 'پنل بیمارستان امید',
			'href'  => admin_url( 'admin.php?page=omid-hospital-dashboard' ),
		) );
		$wp_admin_bar->add_node( array(
			'id'     => 'omid-cms-portal',
			'parent' => 'omid-cms-hub',
			'title'  => 'میز مراجعین، برنامه کلینیک و گالری',
			'href'   => admin_url( 'admin.php?page=omid-portal-manager' ),
		) );
		$wp_admin_bar->add_node( array(
			'id'     => 'omid-cms-appts',
			'parent' => 'omid-cms-hub',
			'title'  => 'نوبت‌های آنلاین بیماران',
			'href'   => admin_url( 'admin.php?page=omid-appointments' ),
		) );
		$wp_admin_bar->add_node( array(
			'id'     => 'omid-cms-settings',
			'parent' => 'omid-cms-hub',
			'title'  => 'تنظیمات و هویت بصری',
			'href'   => admin_url( 'admin.php?page=omid-hospital-settings' ),
		) );
		$wp_admin_bar->add_node( array(
			'id'     => 'omid-cms-acc',
			'parent' => 'omid-cms-hub',
			'title'  => 'داشبورد اعتباربخشی',
			'href'   => admin_url( 'admin.php?page=omid-accreditation-hub' ),
		) );
		$wp_admin_bar->add_node( array(
			'id'     => 'omid-cms-github',
			'parent' => 'omid-cms-hub',
			'title'  => 'همگام‌سازی گیت‌هاب پرایوت',
			'href'   => admin_url( 'admin.php?page=omid-github-sync' ),
		) );
	}

	public static function register_wp_dashboard_widget() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		wp_add_dashboard_widget(
			'omid_hospital_exec_widget',
			'وضعیت زنده پورتال بیمارستان تخصصی امید',
			array( __CLASS__, 'render_wp_dashboard_widget' )
		);
	}

	public static function render_wp_dashboard_widget() {
		global $wpdb;
		$docs    = (int) ( wp_count_posts( 'omid_doctor' )->publish ?? 0 );
		$depts   = (int) ( wp_count_posts( 'omid_department' )->publish ?? 0 );
		$appt_t  = $wpdb->prefix . 'omid_appointments';
		$inq_t   = $wpdb->prefix . 'omid_inquiries';
		$has_a   = (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $appt_t ) );
		$has_i   = (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $inq_t ) );
		$pending = $has_a ? (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$appt_t} WHERE status = 'pending'" ) : 0;
		$new_inq = $has_i ? (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$inq_t} WHERE status = 'new'" ) : 0;
		?>
		<div style="direction:rtl;font-family:'OmidSans','Vazirmatn',Tahoma,sans-serif;">
			<div style="display:grid;grid-template-columns:repeat(2,1fr);gap:10px;margin-bottom:14px;">
				<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:10px 12px;">
					<div style="font-size:11.5px;color:#64748b;">پزشکان / بخش‌ها</div>
					<strong style="font-size:18px;color:#071726;"><?php echo esc_html( $docs ); ?> / <?php echo esc_html( $depts ); ?></strong>
				</div>
				<div style="background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:10px 12px;">
					<div style="font-size:11.5px;color:#92400e;">نوبت در انتظار / پیام جدید</div>
					<strong style="font-size:18px;color:#b45309;"><?php echo esc_html( $pending ); ?> / <?php echo esc_html( $new_inq ); ?></strong>
				</div>
			</div>
			<div style="display:flex;gap:8px;flex-wrap:wrap;">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-hospital-dashboard' ) ); ?>" class="button button-primary">داشبورد اجرایی امید</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-portal-manager' ) ); ?>" class="button">میز مراجعین و گالری</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-appointments' ) ); ?>" class="button">مدیریت نوبت‌ها</a>
			</div>
		</div>
		<?php
	}

	public static function admin_rtl_styles() {
		$theme_fonts = get_template_directory_uri() . '/assets/css/fonts.css';
		?>
		<link rel="stylesheet" href="<?php echo esc_url( $theme_fonts ); ?>" />
		<style>
			.omid-admin-wrap {
				direction: rtl;
				font-family: "OmidSans", "Vazirmatn", Tahoma, "Segoe UI", sans-serif;
				max-width: 1360px;
				margin: 20px 0 40px 20px;
				color: #0f172a;
				font-feature-settings: "ss01" 1, "tnum" 1;
			}
			.omid-admin-wrap * { box-sizing: border-box; }
			.omid-admin-wrap h1, .omid-admin-wrap h2, .omid-stat-val {
				font-family: "OmidDisplay", "OmidSans", "Vazirmatn", Tahoma, sans-serif;
			}
			.omid-hero-banner {
				background:
					radial-gradient(circle at 14% 20%, rgba(201, 151, 44, 0.14), transparent 44%),
					radial-gradient(circle at 86% 18%, rgba(11, 132, 158, 0.16), transparent 50%),
					linear-gradient(125deg, #ffffff 0%, #eef7fb 58%, #e4f3f8 100%);
				color: #0d253f;
				border-radius: 22px;
				padding: 28px 32px;
				margin-bottom: 22px;
				display: flex;
				align-items: center;
				justify-content: space-between;
				flex-wrap: wrap;
				gap: 18px;
				border: 1.5px solid rgba(11, 132, 158, 0.22);
				border-right: 5px solid #c9972c;
				box-shadow: 0 18px 40px -18px rgba(13, 37, 63, 0.14);
			}
			.omid-hero-banner h1 {
				color: #0d253f;
				margin: 0 0 6px;
				font-size: 23px;
				font-weight: 900;
			}
			.omid-hero-banner p {
				margin: 0;
				color: #4b6580;
				font-size: 13.6px;
			}
			.omid-tabs-bar {
				display: flex;
				flex-wrap: wrap;
				gap: 8px;
				margin-bottom: 20px;
				background: rgba(255, 255, 255, 0.85);
				backdrop-filter: blur(14px);
				border: 1px solid #e2e8f0;
				border-radius: 16px;
				padding: 7px;
				box-shadow: 0 6px 20px -10px rgba(7, 23, 38, 0.08);
			}
			.omid-tab-link {
				padding: 9px 16px;
				border-radius: 11px;
				font-size: 13.4px;
				font-weight: 700;
				color: #475569;
				text-decoration: none;
				transition: all 0.18s ease;
			}
			.omid-tab-link:hover {
				background: #f1f5f9;
				color: #071726;
			}
			.omid-tab-link.active {
				background: linear-gradient(135deg, #0b4f8c 0%, #083b6b 100%);
				color: #fff;
				box-shadow: 0 8px 18px -6px rgba(11, 79, 140, 0.45);
			}
			.omid-stats-grid {
				display: grid;
				grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
				gap: 16px;
				margin-bottom: 22px;
			}
			.omid-stat-card {
				background: rgba(255, 255, 255, 0.92);
				backdrop-filter: blur(16px);
				border: 1px solid #e2e8f0;
				border-radius: 18px;
				padding: 20px 22px;
				box-shadow: 0 10px 26px -14px rgba(7, 23, 38, 0.1);
				transition: transform 0.2s ease, box-shadow 0.2s ease;
			}
			.omid-stat-card:hover {
				transform: translateY(-2px);
				box-shadow: 0 16px 32px -14px rgba(7, 23, 38, 0.16);
			}
			.omid-stat-label {
				font-size: 12.6px;
				color: #64748b;
				margin-bottom: 6px;
				font-weight: 700;
			}
			.omid-stat-val {
				font-size: 30px;
				font-weight: 900;
				color: #071726;
				line-height: 1.25;
			}
			.omid-grid-2 {
				display: grid;
				grid-template-columns: 1.25fr 1fr;
				gap: 20px;
			}
			@media (max-width: 1024px) {
				.omid-grid-2 { grid-template-columns: 1fr; }
			}
			.omid-card {
				background: rgba(255, 255, 255, 0.94);
				backdrop-filter: blur(18px);
				border: 1px solid #e2e8f0;
				border-radius: 18px;
				padding: 22px 24px;
				margin-bottom: 20px;
				box-shadow: 0 12px 28px -16px rgba(7, 23, 38, 0.1);
			}
			.omid-card h2 {
				margin-top: 0;
				font-size: 16.5px;
				font-weight: 800;
				color: #071726;
				border-bottom: 1px solid #eef2f6;
				padding-bottom: 12px;
				margin-bottom: 16px;
				display: flex;
				align-items: center;
				justify-content: space-between;
				gap: 10px;
			}
			.omid-btn {
				display: inline-flex;
				align-items: center;
				gap: 6px;
				padding: 9px 16px;
				border-radius: 11px;
				border: 1px solid transparent;
				font-family: inherit;
				font-weight: 700;
				font-size: 13px;
				cursor: pointer;
				text-decoration: none;
				transition: all .18s ease;
			}
			.omid-btn-primary { background: linear-gradient(135deg, #0b4f8c 0%, #083b6b 100%); color: #fff; box-shadow: 0 6px 16px -6px rgba(11, 79, 140, 0.45); }
			.omid-btn-primary:hover { background: linear-gradient(135deg, #0f5fa6 0%, #0a4680 100%); color: #fff; transform: translateY(-1px); }
			.omid-btn-gold { background: linear-gradient(135deg, #d8a446 0%, #b57e22 100%); color: #061320; font-weight: 800; }
			.omid-btn-gold:hover { background: linear-gradient(135deg, #e5b55c 0%, #c68d2b 100%); color: #061320; transform: translateY(-1px); }
			.omid-btn-dark { background: #071726; color: #fff; }
			.omid-btn-dark:hover { background: #102a43; color: #fff; }
			.omid-btn-outline { background: #fff; border-color: #cbd5e1; color: #071726; }
			.omid-btn-outline:hover { background: #eef5fc; color: #0b4f8c; border-color: #0b4f8c; }
			.omid-btn-glass { background: rgba(255,255,255,0.12); border-color: rgba(255,255,255,0.28); color: #fff; backdrop-filter: blur(8px); }
			.omid-btn-glass:hover { background: rgba(255,255,255,0.22); color: #fff; }
			.omid-badge {
				display: inline-block;
				padding: 3px 10px;
				border-radius: 999px;
				font-size: 11.5px;
				font-weight: 700;
			}
			.omid-badge-green { background: #dcfce7; color: #166534; }
			.omid-badge-amber { background: #fef3c7; color: #92400e; }
			.omid-badge-red { background: #fee2e2; color: #991b1b; }
			.omid-badge-blue { background: #e0f2fe; color: #075985; }
			.omid-form-grid {
				display: grid;
				grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
				gap: 16px;
			}
			.omid-field label {
				display: block;
				font-weight: 700;
				font-size: 13px;
				color: #334155;
				margin-bottom: 6px;
			}
			.omid-field input[type="text"],
			.omid-field input[type="password"],
			.omid-field input[type="number"],
			.omid-field input[type="url"],
			.omid-field input[type="email"],
			.omid-field select,
			.omid-field textarea {
				width: 100%;
				padding: 9px 12px;
				border: 1px solid #cbd5e1;
				border-radius: 11px;
				font-family: inherit;
				font-size: 13.4px;
				background: #fafcff;
			}
			.omid-field input:focus, .omid-field select:focus, .omid-field textarea:focus {
				border-color: #0b4f8c;
				background: #fff;
				outline: none;
				box-shadow: 0 0 0 3px rgba(11, 79, 140, 0.12);
			}
			.omid-progress-bar {
				height: 9px;
				background: #e2e8f0;
				border-radius: 999px;
				overflow: hidden;
				margin-top: 8px;
			}
			.omid-progress-fill {
				height: 100%;
				background: linear-gradient(90deg, #0b4f8c, #0e7c7b);
				transition: width .3s ease;
			}
			.omid-table {
				width: 100%;
				border-collapse: collapse;
				font-size: 13px;
			}
			.omid-table th, .omid-table td {
				padding: 11px 12px;
				border-bottom: 1px solid #eef2f6;
				text-align: right;
				vertical-align: middle;
			}
			.omid-table th {
				background: #f8fafc;
				color: #475569;
				font-weight: 700;
			}
			@media (max-width: 900px) {
				.omid-admin-wrap { margin: 12px 0 24px 8px; }
				.omid-hero-banner { padding: 18px 18px; }
				.omid-hero-banner h1 { font-size: 18px; }
				.omid-card { padding: 16px; overflow-x: auto; }
				.omid-table { min-width: 680px; }
			}
		</style>
		<?php
	}

	public static function render_dashboard_page() {
		global $wpdb;
		$doctors_count = (int) ( wp_count_posts( 'omid_doctor' )->publish ?? 0 );
		$depts_count   = (int) ( wp_count_posts( 'omid_department' )->publish ?? 0 );
		$svc_count     = (int) ( wp_count_posts( 'omid_service' )->publish ?? 0 );
		$posts_count   = (int) ( wp_count_posts( 'post' )->publish ?? 0 );
		$appt_table    = $wpdb->prefix . 'omid_appointments';
		$inq_table     = $wpdb->prefix . 'omid_inquiries';

		$pending_appts = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$appt_table} WHERE status = 'pending'" );
		$total_appts   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$appt_table}" );
		$new_inquiries = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$inq_table} WHERE status = 'new'" );
		$recent_appts  = $wpdb->get_results( "SELECT * FROM {$appt_table} ORDER BY id DESC LIMIT 6" );

		$acc_summary = Omid_Accreditation_Admin::get_summary_stats();
		$gh          = Omid_GitHub_Sync::get_settings();
		$gal_count   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = '_omid_migrated_gallery' AND meta_value = '1'" );
		$sched_count = count( Omid_Portal_Manager::get_clinic_schedule() );
		?>
		<div class="omid-admin-wrap">
			<div class="omid-hero-banner">
				<div>
					<h1>داشبورد مدیریت اجرایی بیمارستان تخصصی امید (CMS v<?php echo esc_html( OMID_CMS_VERSION ); ?>)</h1>
					<p>کنترل یکپارچه پزشکان، بخش‌ها، برنامه هفتگی کلینیک‌ها، نقشه طبقات، گالری، نوبت‌دهی آنلاین، صدای بیمار (IPD) و گیت‌هاب پرایوت</p>
				</div>
				<div style="display:flex;gap:10px;flex-wrap:wrap;">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" class="omid-btn omid-btn-glass">مشاهده سایت زنده ↗</a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-portal-manager' ) ); ?>" class="omid-btn omid-btn-gold">مدیریت میز مراجعین و گالری</a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-hospital-settings' ) ); ?>" class="omid-btn omid-btn-glass">تنظیمات و هویت بصری</a>
				</div>
			</div>

			<div class="omid-stats-grid">
				<div class="omid-stat-card">
					<div class="omid-stat-label">پزشکان و بخش‌های فعال</div>
					<div class="omid-stat-val"><?php echo esc_html( $doctors_count ); ?> <span style="font-size:16px;color:#64748b;">/ <?php echo esc_html( $depts_count ); ?> بخش</span></div>
					<small style="color:#64748b;display:block;margin-top:8px;"><?php echo esc_html( $svc_count ); ?> خدمت پاراکلینیک · <?php echo esc_html( $posts_count ); ?> مقاله آموزشی</small>
				</div>
				<div class="omid-stat-card">
					<div class="omid-stat-label">نوبت‌های در انتظار تایید</div>
					<div class="omid-stat-val" style="color:#b45309;"><?php echo esc_html( $pending_appts ); ?></div>
					<small style="color:#64748b;display:block;margin-top:8px;">از مجموع <?php echo esc_html( $total_appts ); ?> نوبت ثبت‌شده آنلاین</small>
				</div>
				<div class="omid-stat-card">
					<div class="omid-stat-label">پیام‌های جدید صدای بیمار / IPD</div>
					<div class="omid-stat-val" style="color:#0b4f8c;"><?php echo esc_html( $new_inquiries ); ?></div>
					<small style="color:#64748b;display:block;margin-top:8px;">نیازمند بررسی و پاسخ مدیریت</small>
				</div>
				<div class="omid-stat-card">
					<div class="omid-stat-label">انطباق سنجه‌های اعتباربخشی</div>
					<div class="omid-stat-val" style="color:#0e7c7b;"><?php echo esc_html( $acc_summary['avg_score'] ); ?>%</div>
					<div class="omid-progress-bar"><div class="omid-progress-fill" style="width:<?php echo esc_attr( $acc_summary['avg_score'] ); ?>%;"></div></div>
					<small style="color:#64748b;display:block;margin-top:6px;"><?php echo esc_html( $acc_summary['total'] ); ?> سنجه | <?php echo esc_html( $acc_summary['completed'] ); ?> تکمیل‌شده</small>
				</div>
			</div>

			<?php
			if ( class_exists( 'Omid_Admin_Suite' ) ) {
				echo Omid_Admin_Suite::render_dashboard_charts_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			?>

			<div class="omid-grid-2">
				<div>
					<div class="omid-card">
						<h2>
							<span>آخرین درخواست‌های نوبت آنلاین</span>
							<div style="display:flex;gap:6px;">
								<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=omid_export_appointments_csv' ), 'omid_export_csv_nonce' ) ); ?>" class="omid-btn omid-btn-outline" style="padding:5px 11px;font-size:12px;">خروجی اکسل</a>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-appointments' ) ); ?>" class="omid-btn omid-btn-primary" style="padding:5px 11px;font-size:12px;">مشاهده همه</a>
							</div>
						</h2>
						<?php if ( empty( $recent_appts ) ) : ?>
							<p style="color:#64748b;margin:0;">هنوز نوبتی از طریق سایت ثبت نشده است.</p>
						<?php else : ?>
							<table class="omid-table">
								<thead>
									<tr>
										<th>کد پیگیری</th>
										<th>بیمار</th>
										<th>موبایل</th>
										<th>وضعیت</th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ( $recent_appts as $ra ) : ?>
										<tr>
											<td dir="ltr" style="text-align:right;"><code><?php echo esc_html( $ra->tracking_code ?: ( '#' . $ra->id ) ); ?></code></td>
											<td><strong><?php echo esc_html( $ra->patient_name ); ?></strong></td>
											<td dir="ltr" style="text-align:right;"><?php echo esc_html( $ra->phone ); ?></td>
											<td><span class="omid-badge omid-badge-blue"><?php echo esc_html( $ra->status ); ?></span></td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						<?php endif; ?>
					</div>

					<div class="omid-card">
						<h2>
							<span>عملکرد محورهای اعتباربخشی بیمارستان</span>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-accreditation-hub' ) ); ?>" class="omid-btn omid-btn-outline" style="padding:5px 12px;font-size:12px;">ورود به میز ممیزی</a>
						</h2>
						<?php if ( empty( $acc_summary['axes'] ) ) : ?>
							<p style="color:#64748b;">هنوز محور اعتباربخشی ثبت نشده است.</p>
						<?php else : ?>
							<?php foreach ( $acc_summary['axes'] as $ax ) : ?>
								<div style="margin-bottom:14px;">
									<div style="display:flex;justify-content:space-between;font-size:13px;font-weight:700;margin-bottom:4px;">
										<span><?php echo esc_html( $ax['name'] ); ?> <small style="color:#64748b;font-weight:500;">(<?php echo intval( $ax['count'] ); ?> سنجه)</small></span>
										<span style="color:#0b4f8c;"><?php echo intval( $ax['avg'] ); ?>%</span>
									</div>
									<div class="omid-progress-bar" style="margin-top:0;">
										<div class="omid-progress-fill" style="width:<?php echo esc_attr( $ax['avg'] ); ?>%;"></div>
									</div>
								</div>
							<?php endforeach; ?>
						<?php endif; ?>
					</div>
				</div>

				<div>
					<div class="omid-card">
						<h2>مدیریت سریع محتوا و ماژول‌های سایت</h2>
						<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
							<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=omid_doctor' ) ); ?>" class="omid-btn omid-btn-outline">پزشکان متخصص (<?php echo esc_html( $doctors_count ); ?>)</a>
							<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=omid_department' ) ); ?>" class="omid-btn omid-btn-outline">بخش‌ها و کلینیک‌ها (<?php echo esc_html( $depts_count ); ?>)</a>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-portal-manager&tab=schedule' ) ); ?>" class="omid-btn omid-btn-primary">برنامه کلینیک‌ها (<?php echo esc_html( $sched_count ); ?>)</a>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-portal-manager&tab=gallery' ) ); ?>" class="omid-btn omid-btn-outline">گالری صفحه اصلی (<?php echo esc_html( $gal_count ); ?>)</a>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-portal-manager&tab=floors' ) ); ?>" class="omid-btn omid-btn-outline">نقشه طبقات بیمارستان</a>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-portal-manager&tab=checklists' ) ); ?>" class="omid-btn omid-btn-outline">چک‌لیست آمادگی بیمار</a>
							<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=omid_service' ) ); ?>" class="omid-btn omid-btn-outline">خدمات پاراکلینیک</a>
							<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=omid_faq' ) ); ?>" class="omid-btn omid-btn-outline">سوالات متداول (FAQ)</a>
							<a href="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>" class="omid-btn omid-btn-outline">مقالات و اخبار بلاگ</a>
							<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=page' ) ); ?>" class="omid-btn omid-btn-outline">برگه‌های سایت</a>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-inquiries' ) ); ?>" class="omid-btn omid-btn-outline">صدای بیمار و IPD</a>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-shift-capacity' ) ); ?>" class="omid-btn omid-btn-outline">ظرفیت شیفت‌ها</a>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-roles-permissions' ) ); ?>" class="omid-btn omid-btn-outline">کاربران و دسترسی‌ها</a>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-audit-log' ) ); ?>" class="omid-btn omid-btn-outline">گزارش ممیزی و اعلان‌ها</a>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-backup-health' ) ); ?>" class="omid-btn omid-btn-outline">بکاپ و سلامت سامانه</a>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-hospital-settings' ) ); ?>" class="omid-btn omid-btn-gold">تنظیمات و هویت بصری</a>
						</div>
					</div>

					<div class="omid-card">
						<h2>وضعیت گیت‌هاب پرایوت و همگام‌سازی</h2>
						<p style="margin:0 0 10px;font-size:13.5px;color:#334155;">
							مخزن خصوصی: <strong dir="ltr"><?php echo esc_html( $gh['repo_owner'] . '/' . $gh['repo_name'] ); ?></strong>
							<span class="omid-badge omid-badge-green">Private</span>
						</p>
						<p style="margin:0 0 14px;font-size:13px;color:#64748b;">
							آخرین همگام‌سازی: <strong><?php echo $gh['last_push'] ? esc_html( $gh['last_push'] ) : 'آماده همگام‌سازی'; ?></strong>
							<br>نسخه قالب فعال: <strong dir="ltr">v<?php echo esc_html( defined( 'OMID_THEME_VERSION' ) ? OMID_THEME_VERSION : '6.1.0' ); ?></strong>
						</p>
						<div style="display:flex;gap:8px;flex-wrap:wrap;">
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-github-sync' ) ); ?>" class="omid-btn omid-btn-dark" style="flex:1;justify-content:center;">مدیریت گیت‌هاب پرایوت</a>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-portal-manager&tab=tools' ) ); ?>" class="omid-btn omid-btn-outline">ابزارهای سیستم</a>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}

Omid_Hospital_CMS::init();
