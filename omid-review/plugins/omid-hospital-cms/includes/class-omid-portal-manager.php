<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Omid_Portal_Manager {

	const OPT_SCHEDULE   = 'omid_clinic_schedule_v1';
	const OPT_FLOORS     = 'omid_floor_guide_v1';
	const OPT_CHECKLISTS = 'omid_prep_checklists_v1';

	public static function init() {
		add_action( 'admin_post_omid_save_clinic_schedule', array( __CLASS__, 'handle_save_schedule' ) );
		add_action( 'admin_post_omid_save_floor_guide', array( __CLASS__, 'handle_save_floors' ) );
		add_action( 'admin_post_omid_save_checklists', array( __CLASS__, 'handle_save_checklists' ) );
		add_action( 'admin_post_omid_toggle_gallery_img', array( __CLASS__, 'handle_toggle_gallery' ) );
		add_action( 'admin_post_omid_add_gallery_img', array( __CLASS__, 'handle_add_gallery' ) );
		add_action( 'admin_post_omid_flush_permalinks', array( __CLASS__, 'handle_flush_permalinks' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_media' ) );
	}

	public static function enqueue_admin_media( $hook ) {
		if ( false !== strpos( (string) $hook, 'omid-portal-manager' ) || false !== strpos( (string) $hook, 'omid-hospital-settings' ) ) {
			wp_enqueue_media();
		}
	}

	public static function get_default_schedule() {
		return array(
			array( 'title' => 'کلینیک تخصصی زنان و زایمان', 'days_label' => 'شنبه تا پنج‌شنبه', 'shift' => 'صبح و عصر (۹ تا ۱۹)', 'shift_type' => 'both', 'floor' => 'طبقه کلینیک تخصصی', 'days' => 'sat sun mon tue wed thu', 'spec' => 'زنان و زایمان' ),
			array( 'title' => 'کلینیک تخصصی قلب و عروق', 'days_label' => 'شنبه تا پنج‌شنبه', 'shift' => 'صبح و عصر (۹ تا ۱۹)', 'shift_type' => 'both', 'floor' => 'طبقه اول کلینیک', 'days' => 'sat sun mon tue wed thu', 'spec' => 'قلب و عروق' ),
			array( 'title' => 'کلینیک تخصصی اطفال و نوزادان', 'days_label' => 'شنبه تا پنج‌شنبه', 'shift' => 'صبح و عصر (۹ تا ۲۰)', 'shift_type' => 'both', 'floor' => 'طبقه همکف (کلینیک جنرال)', 'days' => 'sat sun mon tue wed thu', 'spec' => 'اطفال و NICU' ),
			array( 'title' => 'کلینیک تخصصی ارتوپدی و ستون فقرات', 'days_label' => 'شنبه، دوشنبه، چهارشنبه، پنج‌شنبه', 'shift' => 'صبح و عصر (۹ تا ۱۸)', 'shift_type' => 'both', 'floor' => 'طبقه اول کلینیک', 'days' => 'sat mon wed thu', 'spec' => 'ارتوپدی' ),
			array( 'title' => 'کلینیک تخصصی جراحی عمومی و پستان', 'days_label' => 'شنبه تا چهارشنبه', 'shift' => 'عصر (۱۴ تا ۱۹)', 'shift_type' => 'single', 'floor' => 'طبقه اول کلینیک', 'days' => 'sat sun mon tue wed', 'spec' => 'جراحی عمومی' ),
			array( 'title' => 'کلینیک تخصصی داخلی، گوارش و غدد', 'days_label' => 'شنبه تا پنج‌شنبه', 'shift' => 'صبح و عصر (۹ تا ۱۸)', 'shift_type' => 'both', 'floor' => 'طبقه اول کلینیک', 'days' => 'sat sun mon tue wed thu', 'spec' => 'داخلی و گوارش' ),
			array( 'title' => 'کلینیک تخصصی چشم‌پزشکی و ENT', 'days_label' => 'یکشنبه، سه‌شنبه، پنج‌شنبه', 'shift' => 'صبح و عصر (۱۰ تا ۱۸)', 'shift_type' => 'single', 'floor' => 'طبقه اول کلینیک', 'days' => 'sun tue thu', 'spec' => 'چشم‌پزشکی' ),
			array( 'title' => 'کلینیک تخصصی ارولوژی و کلیه', 'days_label' => 'شنبه، دوشنبه، چهارشنبه', 'shift' => 'عصر (۱۵ تا ۱۹)', 'shift_type' => 'single', 'floor' => 'طبقه اول کلینیک', 'days' => 'sat mon wed', 'spec' => 'ارولوژی و کلیه' ),
			array( 'title' => 'کلینیک تخصصی مغز و اعصاب (نورولوژی)', 'days_label' => 'یکشنبه، سه‌شنبه، چهارشنبه', 'shift' => 'عصر (۱۵ تا ۱۹)', 'shift_type' => 'single', 'floor' => 'طبقه اول کلینیک', 'days' => 'sun tue wed', 'spec' => 'مغز و اعصاب' ),
			array( 'title' => 'فیزیوتراپی، شنوایی‌سنجی و تصویربرداری', 'days_label' => 'شنبه تا پنج‌شنبه', 'shift' => '۸:۰۰ تا ۲۰:۰۰ (اورژانس ۲۴/۷)', 'shift_type' => 'both', 'floor' => 'طبقه همکف پاراکلینیک', 'days' => 'sat sun mon tue wed thu', 'spec' => 'فیزیوتراپی و توانبخشی' ),
		);
	}

	public static function get_clinic_schedule() {
		$saved = get_option( self::OPT_SCHEDULE, null );
		if ( is_array( $saved ) && ! empty( $saved ) ) {
			return $saved;
		}
		return self::get_default_schedule();
	}

	public static function get_default_floors() {
		return array(
			'fl-0' => array(
				'label' => 'همکف',
				'units' => array(
					array( 'title' => 'اورژانس شبانه‌روزی و تریاژ', 'desc' => 'ورودی اختصاصی اورژانس — ۲۴ ساعته', 'badge' => '021-44426690', 'style' => 'red' ),
					array( 'title' => 'پذیرش، صندوق و کلینیک جنرال (اطفال)', 'desc' => 'لابی اصلی بیمارستان', 'badge' => '021-44480185', 'style' => 'default' ),
					array( 'title' => 'تصویربرداری پزشکی (MRI / CT) و فیزیوتراپی', 'desc' => 'واحد پاراکلینیک همکف', 'badge' => 'پاراکلینیک', 'style' => 'blue' ),
				),
			),
			'fl-1' => array(
				'label' => 'طبقه اول',
				'units' => array(
					array( 'title' => 'کلینیک‌های تخصصی و فوق‌تخصصی', 'desc' => '۱۷ کلینیک فعال (قلب، ارتوپدی، زنان، غدد، ENT...)', 'badge' => '021-44491904', 'style' => 'blue' ),
					array( 'title' => 'آزمایشگاه پاتوبیولوژی و نمونه‌گیری', 'desc' => 'جواب‌دهی آنلاین LIS', 'badge' => 'پاراکلینیک', 'style' => 'default' ),
				),
			),
			'fl-2' => array(
				'label' => 'طبقه دوم',
				'units' => array(
					array( 'title' => 'بخش مراقبت‌های ویژه نوزادان (NICU)', 'desc' => 'تحت مدیریت دکتر اسدالله فغانی', 'badge' => 'ویژه نوزادان', 'style' => 'blue' ),
					array( 'title' => 'بخش قلب و عروق، CCU و بلوک زایمان', 'desc' => 'پایش ۲۴ ساعته قلبی و زایمان ایمن', 'badge' => 'بستری ویژه', 'style' => 'default' ),
				),
			),
			'fl-3' => array(
				'label' => 'طبقه سوم',
				'units' => array(
					array( 'title' => 'بلوک اتاق‌های عمل و لاپاراسکوپی', 'desc' => 'جراحی‌های تخصصی، ارتوپدی، پستان و ستون فقرات', 'badge' => 'جراحی', 'style' => 'blue' ),
					array( 'title' => 'بخش مراقبت‌های ویژه بزرگسالان (ICU)', 'desc' => 'مانیتورینگ دائم و ونتیلاتور پیشرفته', 'badge' => 'ویژه بزرگسالان', 'style' => 'default' ),
				),
			),
			'fl-4' => array(
				'label' => 'طبقه چهارم (VIP)',
				'units' => array(
					array( 'title' => 'بخش رویال (VIP) بیمارستان امید', 'desc' => '۵ اتاق اختصاصی با امکانات هتلینگ ممتاز', 'badge' => 'VIP', 'style' => 'blue' ),
					array( 'title' => 'بخش بیماران بین‌الملل (IPD)', 'desc' => 'رئیس بخش: دکتر مصطفی حسینی · مترجم انگلیسی و عربی', 'badge' => 'IPD', 'style' => 'blue' ),
				),
			),
		);
	}

	public static function get_floor_guide() {
		$saved = get_option( self::OPT_FLOORS, null );
		if ( is_array( $saved ) && ! empty( $saved ) ) {
			return $saved;
		}
		return self::get_default_floors();
	}

	public static function get_default_checklists() {
		return array(
			'admit' => array(
				'کارت ملی بیمار، شناسنامه و کد بیمه پایه یا معرفی‌نامه بیمه تکمیلی',
				'برگه دستور بستری پزشک معالج، جواب آزمایش‌ها، نوار قلب و کلیشه‌های قبلی',
				'ناشتایی کامل حداقل ۸ ساعت پیش از جراحی (مطابق دستور متخصص بیهوشی)',
				'همراه داشتن فهرست داروهای مصرفی روزانه و اطلاع درباره حساسیت‌های دارویی',
				'عدم همراه داشتن زیورآلات، لاک ناخن و اشیای قیمتی هنگام مراجعه به اتاق عمل',
			),
			'lab'   => array(
				'ناشتایی ۸ تا ۱۲ ساعته برای آزمایش قند خون (FBS) و پروفایل چربی',
				'نوشیدن آب ساده در زمان ناشتایی مجاز و برای خون‌گیری بهتر توصیه می‌شود',
				'همراه داشتن کد رهگیری نسخه الکترونیک و کارت ملی',
				'پرهیز از ورزش سنگین و مصرف دخانیات حداقل ۲۴ ساعت قبل از نمونه‌گیری',
			),
			'mri'   => array(
				'اطلاع‌رسانی به کارشناس در صورت وجود پیس‌میکر قلبی، پلاتین یا ایمپلنت فلزی',
				'همراه داشتن نسخه پزشک، گزارش تصویربرداری‌های قبلی و آزمایش کراتینین',
				'جدا کردن ساعت، تلفن همراه، کلید و کارت‌های بانکی پیش از ورود به اتاق MRI',
				'اطلاع‌رسانی در صورت احتمال بارداری به پذیرش تصویربرداری',
			),
		);
	}

	public static function get_checklists() {
		$saved = get_option( self::OPT_CHECKLISTS, null );
		if ( is_array( $saved ) && ! empty( $saved ) ) {
			return $saved;
		}
		return self::get_default_checklists();
	}

	public static function handle_save_schedule() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی غیرمجاز' );
		}
		check_admin_referer( 'omid_portal_schedule_nonce' );

		$titles = (array) ( $_POST['sched_title'] ?? array() );
		$days_l = (array) ( $_POST['sched_days_label'] ?? array() );
		$shifts = (array) ( $_POST['sched_shift'] ?? array() );
		$types  = (array) ( $_POST['sched_shift_type'] ?? array() );
		$floors = (array) ( $_POST['sched_floor'] ?? array() );
		$days   = (array) ( $_POST['sched_days'] ?? array() );
		$specs  = (array) ( $_POST['sched_spec'] ?? array() );

		$clean = array();
		foreach ( $titles as $idx => $t ) {
			$title = sanitize_text_field( wp_unslash( $t ) );
			if ( '' === $title ) {
				continue;
			}
			$clean[] = array(
				'title'      => $title,
				'days_label' => sanitize_text_field( wp_unslash( $days_l[ $idx ] ?? '' ) ),
				'shift'      => sanitize_text_field( wp_unslash( $shifts[ $idx ] ?? '' ) ),
				'shift_type' => ( ( $types[ $idx ] ?? 'single' ) === 'both' ) ? 'both' : 'single',
				'floor'      => sanitize_text_field( wp_unslash( $floors[ $idx ] ?? '' ) ),
				'days'       => sanitize_text_field( wp_unslash( $days[ $idx ] ?? 'sat sun mon tue wed thu' ) ),
				'spec'       => sanitize_text_field( wp_unslash( $specs[ $idx ] ?? '' ) ),
			);
		}

		update_option( self::OPT_SCHEDULE, $clean );
		wp_safe_redirect( admin_url( 'admin.php?page=omid-portal-manager&tab=schedule&saved=1' ) );
		exit;
	}

	public static function handle_save_floors() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی غیرمجاز' );
		}
		check_admin_referer( 'omid_portal_floors_nonce' );

		$defaults = self::get_default_floors();
		$out      = array();

		foreach ( array_keys( $defaults ) as $fkey ) {
			$label     = sanitize_text_field( wp_unslash( $_POST[ 'floor_label_' . $fkey ] ?? $defaults[ $fkey ]['label'] ) );
			$raw_lines = sanitize_textarea_field( wp_unslash( $_POST[ 'floor_units_' . $fkey ] ?? '' ) );
			$lines     = array_filter( array_map( 'trim', explode( "\n", $raw_lines ) ) );
			$units     = array();
			foreach ( $lines as $line ) {
				$parts   = array_map( 'trim', explode( '|', $line ) );
				$u_title = $parts[0] ?? '';
				if ( '' === $u_title ) {
					continue;
				}
				$units[] = array(
					'title' => $u_title,
					'desc'  => $parts[1] ?? '',
					'badge' => $parts[2] ?? '',
					'style' => ( false !== strpos( $u_title, 'اورژانس' ) ) ? 'red' : 'blue',
				);
			}
			$out[ $fkey ] = array(
				'label' => $label,
				'units' => $units,
			);
		}

		update_option( self::OPT_FLOORS, $out );
		wp_safe_redirect( admin_url( 'admin.php?page=omid-portal-manager&tab=floors&saved=1' ) );
		exit;
	}

	public static function handle_save_checklists() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی غیرمجاز' );
		}
		check_admin_referer( 'omid_portal_checklists_nonce' );

		$out = array();
		foreach ( array( 'admit', 'lab', 'mri' ) as $k ) {
			$raw       = sanitize_textarea_field( wp_unslash( $_POST[ 'checklist_' . $k ] ?? '' ) );
			$out[ $k ] = array_values( array_filter( array_map( 'trim', explode( "\n", $raw ) ) ) );
		}

		update_option( self::OPT_CHECKLISTS, $out );
		wp_safe_redirect( admin_url( 'admin.php?page=omid-portal-manager&tab=checklists&saved=1' ) );
		exit;
	}

	public static function handle_toggle_gallery() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی غیرمجاز' );
		}
		check_admin_referer( 'omid_gallery_action' );
		$att_id = absint( $_POST['attachment_id'] ?? 0 );
		$state  = sanitize_text_field( wp_unslash( $_POST['gallery_state'] ?? '0' ) );
		if ( $att_id > 0 ) {
			if ( '1' === $state ) {
				update_post_meta( $att_id, '_omid_migrated_gallery', '1' );
			} else {
				delete_post_meta( $att_id, '_omid_migrated_gallery' );
			}
		}
		wp_safe_redirect( admin_url( 'admin.php?page=omid-portal-manager&tab=gallery&saved=1' ) );
		exit;
	}

	public static function handle_add_gallery() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی غیرمجاز' );
		}
		check_admin_referer( 'omid_gallery_add_nonce' );
		$att_id = absint( $_POST['new_attachment_id'] ?? 0 );
		$cap    = sanitize_text_field( wp_unslash( $_POST['new_caption'] ?? '' ) );
		if ( $att_id > 0 ) {
			update_post_meta( $att_id, '_omid_migrated_gallery', '1' );
			if ( '' !== $cap ) {
				wp_update_post( array( 'ID' => $att_id, 'post_title' => $cap ) );
			}
		}
		wp_safe_redirect( admin_url( 'admin.php?page=omid-portal-manager&tab=gallery&saved=1' ) );
		exit;
	}

	public static function handle_flush_permalinks() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی غیرمجاز' );
		}
		check_admin_referer( 'omid_flush_permalinks_nonce' );
		flush_rewrite_rules( false );
		wp_safe_redirect( admin_url( 'admin.php?page=omid-portal-manager&tab=tools&flushed=1' ) );
		exit;
	}

	public static function render_admin_page() {
		$tab = sanitize_key( wp_unslash( $_GET['tab'] ?? 'schedule' ) );
		if ( ! in_array( $tab, array( 'schedule', 'floors', 'checklists', 'gallery', 'tools' ), true ) ) {
			$tab = 'schedule';
		}
		?>
		<div class="omid-admin-wrap">
			<div class="omid-hero-banner">
				<div>
					<h1>مدیریت میز مراجعین، برنامه کلینیک‌ها و گالری بیمارستان امید</h1>
					<p>ویرایش مستقیم برنامه هفتگی کلینیک‌ها، نقشه طبقات، چک‌لیست‌های آمادگی بیمار، گالری صفحه اصلی و ابزارهای نگهداری سایت بدون نیاز به کدنویسی</p>
				</div>
				<div style="display:flex;gap:8px;flex-wrap:wrap;">
					<a href="<?php echo esc_url( home_url( '/#patient-hub' ) ); ?>" target="_blank" class="omid-btn omid-btn-glass">مشاهده میز مراجعین در سایت ↗</a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-hospital-settings' ) ); ?>" class="omid-btn omid-btn-gold">تنظیمات کلیدی و تصاویر</a>
				</div>
			</div>

			<?php if ( ! empty( $_GET['saved'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><strong>تغییرات با موفقیت ذخیره و در وب‌سایت زنده اعمال شد.</strong></p></div>
			<?php endif; ?>
			<?php if ( ! empty( $_GET['flushed'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><strong>پیوندهای یکتا (Permalinks) با موفقیت بازسازی شد.</strong></p></div>
			<?php endif; ?>

			<div class="omid-tabs-bar">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-portal-manager&tab=schedule' ) ); ?>" class="omid-tab-link <?php echo 'schedule' === $tab ? 'active' : ''; ?>">برنامه هفتگی کلینیک‌ها</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-portal-manager&tab=floors' ) ); ?>" class="omid-tab-link <?php echo 'floors' === $tab ? 'active' : ''; ?>">نقشه طبقات بیمارستان</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-portal-manager&tab=checklists' ) ); ?>" class="omid-tab-link <?php echo 'checklists' === $tab ? 'active' : ''; ?>">چک‌لیست آمادگی بیمار</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-portal-manager&tab=gallery' ) ); ?>" class="omid-tab-link <?php echo 'gallery' === $tab ? 'active' : ''; ?>">گالری صفحه اصلی</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=omid-portal-manager&tab=tools' ) ); ?>" class="omid-tab-link <?php echo 'tools' === $tab ? 'active' : ''; ?>">سلامت محتوا و ابزارها</a>
			</div>

			<?php if ( 'schedule' === $tab ) :
				$rows = self::get_clinic_schedule();
				?>
				<div class="omid-card">
					<h2>
						<span>جدول برنامه هفتگی کلینیک‌های تخصصی (<?php echo count( $rows ); ?> ردیف)</span>
						<button type="button" id="omid-add-sched-row" class="omid-btn omid-btn-primary">+ افزودن کلینیک جدید</button>
					</h2>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'omid_portal_schedule_nonce' ); ?>
						<input type="hidden" name="action" value="omid_save_clinic_schedule" />

						<div style="overflow-x:auto;">
							<table class="omid-table" id="omid-sched-table">
								<thead>
									<tr>
										<th>نام کلینیک تخصصی</th>
										<th>روزهای فعالیت</th>
										<th>ساعت و شیفت</th>
										<th>نوع شیفت</th>
										<th>موقعیت طبقه</th>
										<th>تخصص مرتبط (لینک پزشکان)</th>
										<th>کد روزها (فیلتر)</th>
										<th>حذف</th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ( $rows as $r ) : ?>
										<tr>
											<td><input type="text" name="sched_title[]" value="<?php echo esc_attr( $r['title'] ); ?>" style="min-width:190px;" /></td>
											<td><input type="text" name="sched_days_label[]" value="<?php echo esc_attr( $r['days_label'] ); ?>" style="min-width:140px;" /></td>
											<td><input type="text" name="sched_shift[]" value="<?php echo esc_attr( $r['shift'] ); ?>" style="min-width:140px;" /></td>
											<td>
												<select name="sched_shift_type[]">
													<option value="both" <?php selected( $r['shift_type'], 'both' ); ?>>دو شیفت (سبز)</option>
													<option value="single" <?php selected( $r['shift_type'], 'single' ); ?>>تک شیفت (آبی)</option>
												</select>
											</td>
											<td><input type="text" name="sched_floor[]" value="<?php echo esc_attr( $r['floor'] ); ?>" style="min-width:130px;" /></td>
											<td><input type="text" name="sched_spec[]" value="<?php echo esc_attr( $r['spec'] ); ?>" style="min-width:120px;" /></td>
											<td><input type="text" dir="ltr" name="sched_days[]" value="<?php echo esc_attr( $r['days'] ); ?>" style="min-width:145px;" /></td>
											<td><button type="button" class="omid-btn omid-btn-outline" onclick="this.closest('tr').remove();" style="padding:5px 10px;color:#b91c1c;">حذف</button></td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
						<p style="font-size:12px;color:#64748b;margin:10px 0 18px;">کد روزها برای فیلتر روز هفته در سایت: <code>sat sun mon tue wed thu</code> (شنبه تا پنج‌شنبه)</p>
						<button type="submit" class="omid-btn omid-btn-primary">ذخیره برنامه هفتگی کلینیک‌ها</button>
					</form>
				</div>
				<script>
				document.getElementById('omid-add-sched-row').addEventListener('click', function(){
					var tbody = document.querySelector('#omid-sched-table tbody');
					var tr = document.createElement('tr');
					tr.innerHTML = '<td><input type="text" name="sched_title[]" placeholder="کلینیک تخصصی..." style="min-width:190px;" /></td>' +
						'<td><input type="text" name="sched_days_label[]" value="شنبه تا پنج‌شنبه" style="min-width:140px;" /></td>' +
						'<td><input type="text" name="sched_shift[]" value="صبح و عصر (۹ تا ۱۹)" style="min-width:140px;" /></td>' +
						'<td><select name="sched_shift_type[]"><option value="both">دو شیفت (سبز)</option><option value="single">تک شیفت (آبی)</option></select></td>' +
						'<td><input type="text" name="sched_floor[]" value="طبقه اول کلینیک" style="min-width:130px;" /></td>' +
						'<td><input type="text" name="sched_spec[]" placeholder="نام تخصص" style="min-width:120px;" /></td>' +
						'<td><input type="text" dir="ltr" name="sched_days[]" value="sat sun mon tue wed thu" style="min-width:145px;" /></td>' +
						'<td><button type="button" class="omid-btn omid-btn-outline" onclick="this.closest(\'tr\').remove();" style="padding:5px 10px;color:#b91c1c;">حذف</button></td>';
					tbody.appendChild(tr);
				});
				</script>

			<?php elseif ( 'floors' === $tab ) :
				$floors = self::get_floor_guide();
				?>
				<div class="omid-card">
					<h2>ویرایش نقشه طبقات بیمارستان امید</h2>
					<p style="font-size:13px;color:#64748b;margin-top:0;">هر خط یک واحد درمانی است با قالب: <code>عنوان واحد | توضیحات کوتاه | شماره تماس یا برچسب</code></p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'omid_portal_floors_nonce' ); ?>
						<input type="hidden" name="action" value="omid_save_floor_guide" />

						<div class="omid-form-grid">
							<?php foreach ( $floors as $fkey => $fdata ) :
								$lines = array();
								foreach ( (array) ( $fdata['units'] ?? array() ) as $u ) {
									$lines[] = ( $u['title'] ?? '' ) . ' | ' . ( $u['desc'] ?? '' ) . ' | ' . ( $u['badge'] ?? '' );
								}
								?>
								<div class="omid-field" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:14px;padding:16px;">
									<label>عنوان تب طبقه (<?php echo esc_html( $fkey ); ?>)</label>
									<input type="text" name="floor_label_<?php echo esc_attr( $fkey ); ?>" value="<?php echo esc_attr( $fdata['label'] ?? '' ); ?>" style="margin-bottom:10px;" />
									<label>واحدهای این طبقه (هر خط یک واحد)</label>
									<textarea name="floor_units_<?php echo esc_attr( $fkey ); ?>" rows="5"><?php echo esc_textarea( implode( "\n", $lines ) ); ?></textarea>
								</div>
							<?php endforeach; ?>
						</div>
						<div style="margin-top:20px;">
							<button type="submit" class="omid-btn omid-btn-primary">ذخیره نقشه طبقات</button>
						</div>
					</form>
				</div>

			<?php elseif ( 'checklists' === $tab ) :
				$cl = self::get_checklists();
				?>
				<div class="omid-card">
					<h2>مدیریت چک‌لیست‌های تعاملی آمادگی پیش از مراجعه</h2>
					<p style="font-size:13px;color:#64748b;margin-top:0;">هر مورد را در یک خط جداگانه بنویسید. بیماران می‌توانند موارد را در سایت تیک بزنند.</p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'omid_portal_checklists_nonce' ); ?>
						<input type="hidden" name="action" value="omid_save_checklists" />

						<div class="omid-form-grid">
							<div class="omid-field">
								<label>چک‌لیست بستری و جراحی</label>
								<textarea name="checklist_admit" rows="7"><?php echo esc_textarea( implode( "\n", (array) ( $cl['admit'] ?? array() ) ) ); ?></textarea>
							</div>
							<div class="omid-field">
								<label>چک‌لیست آزمایش خون و ناشتایی</label>
								<textarea name="checklist_lab" rows="7"><?php echo esc_textarea( implode( "\n", (array) ( $cl['lab'] ?? array() ) ) ); ?></textarea>
							</div>
							<div class="omid-field">
								<label>چک‌لیست تصویربرداری و MRI</label>
								<textarea name="checklist_mri" rows="7"><?php echo esc_textarea( implode( "\n", (array) ( $cl['mri'] ?? array() ) ) ); ?></textarea>
							</div>
						</div>
						<div style="margin-top:20px;">
							<button type="submit" class="omid-btn omid-btn-primary">ذخیره چک‌لیست‌های آمادگی</button>
						</div>
					</form>
				</div>

			<?php elseif ( 'gallery' === $tab ) :
				$active_gallery = get_posts( array(
					'post_type'      => 'attachment',
					'post_mime_type' => 'image',
					'post_status'    => 'inherit',
					'posts_per_page' => 40,
					'meta_key'       => '_omid_migrated_gallery',
					'meta_value'     => '1',
				) );
				?>
				<div class="omid-card">
					<h2>افزودن تصویر جدید به گالری صفحه اصلی</h2>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
						<?php wp_nonce_field( 'omid_gallery_add_nonce' ); ?>
						<input type="hidden" name="action" value="omid_add_gallery_img" />
						<input type="hidden" name="new_attachment_id" id="omid-new-gal-id" value="" />
						<div class="omid-field" style="flex:1 1 240px;">
							<label>عنوان / زیرنویس تصویر (اختیاری)</label>
							<input type="text" name="new_caption" id="omid-new-gal-cap" placeholder="مثلاً نمای لابی اصلی بیمارستان امید" />
						</div>
						<button type="button" id="omid-pick-gal-btn" class="omid-btn omid-btn-outline">انتخاب عکس از کتابخانه رسانه</button>
						<button type="submit" class="omid-btn omid-btn-primary">افزودن به گالری صفحه اصلی</button>
					</form>
					<div id="omid-new-gal-preview" style="margin-top:12px;"></div>
				</div>

				<div class="omid-card">
					<h2>تصاویر فعال در گالری صفحه اصلی (<?php echo count( $active_gallery ); ?> تصویر)</h2>
					<?php if ( empty( $active_gallery ) ) : ?>
						<p style="color:#64748b;">هیچ تصویری برای گالری صفحه اصلی فعال نشده است.</p>
					<?php else : ?>
						<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:16px;">
							<?php foreach ( $active_gallery as $g ) :
								$url = wp_get_attachment_image_url( $g->ID, 'medium' ) ?: wp_get_attachment_url( $g->ID );
								?>
								<div style="border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;background:#f8fafc;">
									<img src="<?php echo esc_url( $url ); ?>" alt="" style="width:100%;height:140px;object-fit:cover;display:block;" />
									<div style="padding:10px 12px;">
										<div style="font-size:12.5px;font-weight:700;color:#071726;margin-bottom:8px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?php echo esc_html( $g->post_title ); ?></div>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
											<?php wp_nonce_field( 'omid_gallery_action' ); ?>
											<input type="hidden" name="action" value="omid_toggle_gallery_img" />
											<input type="hidden" name="attachment_id" value="<?php echo esc_attr( $g->ID ); ?>" />
											<input type="hidden" name="gallery_state" value="0" />
											<button type="submit" class="omid-btn omid-btn-outline" style="width:100%;justify-content:center;padding:6px 10px;font-size:12px;color:#b91c1c;">حذف از گالری</button>
										</form>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>

				<script>
				jQuery(function($){
					$('#omid-pick-gal-btn').on('click', function(e){
						e.preventDefault();
						var frame = wp.media({ title: 'انتخاب تصویر برای گالری بیمارستان امید', button: { text: 'انتخاب تصویر' }, multiple: false });
						frame.on('select', function(){
							var att = frame.state().get('selection').first().toJSON();
							$('#omid-new-gal-id').val(att.id);
							if (!$('#omid-new-gal-cap').val() && att.title) $('#omid-new-gal-cap').val(att.title);
							$('#omid-new-gal-preview').html('<img src="' + att.url + '" style="height:90px;border-radius:10px;border:1px solid #cbd5e1;" />');
						});
						frame.open();
					});
				});
				</script>

			<?php elseif ( 'tools' === $tab ) :
				global $wpdb;
				$doc_total   = (int) ( wp_count_posts( 'omid_doctor' )->publish ?? 0 );
				$doc_photo   = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_thumbnail_id' WHERE p.post_type='omid_doctor' AND p.post_status='publish'" );
				$dept_total  = (int) ( wp_count_posts( 'omid_department' )->publish ?? 0 );
				$media_total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='attachment'" );
				$pages_total = (int) ( wp_count_posts( 'page' )->publish ?? 0 );
				$posts_total = (int) ( wp_count_posts( 'post' )->publish ?? 0 );
				?>
				<div class="omid-grid-2">
					<div class="omid-card">
						<h2>گزارش سلامت محتوای سایت</h2>
						<table class="omid-table">
							<tbody>
								<tr><td>پزشکان منتشرشده</td><td><strong><?php echo esc_html( $doc_total ); ?> پزشک</strong> (<?php echo esc_html( $doc_photo ); ?> نفر دارای پرتره)</td></tr>
								<tr><td>بخش‌ها و کلینیک‌های تخصصی</td><td><strong><?php echo esc_html( $dept_total ); ?> بخش</strong></td></tr>
								<tr><td>برگه‌ها و مقالات آموزشی</td><td><strong><?php echo esc_html( $pages_total ); ?> برگه · <?php echo esc_html( $posts_total ); ?> مقاله</strong></td></tr>
								<tr><td>کل فایل‌های کتابخانه رسانه</td><td><strong><?php echo esc_html( $media_total ); ?> فایل</strong></td></tr>
								<tr><td>نسخه قالب فعال / پلاگین CMS</td><td><strong dir="ltr"><?php echo esc_html( defined( 'OMID_THEME_VERSION' ) ? OMID_THEME_VERSION : '6.1.0' ); ?> / <?php echo esc_html( OMID_CMS_VERSION ); ?></strong></td></tr>
							</tbody>
						</table>
					</div>

					<div class="omid-card">
						<h2>ابزارهای نگهداری و پیوندهای یکتا</h2>
						<p style="font-size:13.4px;color:#64748b;margin-top:0;">در صورت افزودن برگه جدید یا تغییر مسیرهای CPT، با یک کلیک پیوندهای یکتای وردپرس را بازسازی کنید.</p>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-bottom:16px;">
							<?php wp_nonce_field( 'omid_flush_permalinks_nonce' ); ?>
							<input type="hidden" name="action" value="omid_flush_permalinks" />
							<button type="submit" class="omid-btn omid-btn-primary">بازسازی پیوندهای یکتا (Flush Permalinks)</button>
						</form>
						<div style="display:flex;gap:8px;flex-wrap:wrap;">
							<a href="<?php echo esc_url( admin_url( 'upload.php' ) ); ?>" class="omid-btn omid-btn-outline">کتابخانه رسانه وردپرس</a>
							<a href="<?php echo esc_url( admin_url( 'users.php' ) ); ?>" class="omid-btn omid-btn-outline">مدیریت کاربران و دسترسی‌ها</a>
						</div>
					</div>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
}
